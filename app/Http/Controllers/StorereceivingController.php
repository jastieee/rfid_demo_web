<?php

namespace App\Http\Controllers;

use App\Models\Bin;
use App\Models\BinTag;
use App\Models\RetailTag;
use App\Models\RetailTagLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * StoreReceivingController
 *
 * Handles the full store-receiving flow:
 *   Step 1 — Staff scans bin barcode → POST /api/retail/receiving/bin
 *             Returns bin info + list of expected EPCs from WMS manifest.
 *
 *   Step 2 — Android app does RFID bulk read, then sends results →
 *             POST /api/retail/receiving/confirm
 *             Server reconciles expected vs actual, updates tag locations
 *             to 'stockroom', marks bin as received.
 */
class StoreReceivingController extends Controller
{
    // ─────────────────────────────────────────────────────────────
    // Step 1: Lookup bin by barcode
    // POST /api/retail/receiving/bin
    //
    // Request body:
    //   { "bin_code": "BIN-00123" }
    //
    // Response (success):
    //   {
    //     "bin_id":    12,
    //     "bin_code":  "BIN-00123",
    //     "status":    "in_transit",
    //     "expected_count": 24,
    //     "expected_epcs": ["epc001", "epc002", ...],
    //     "expected_items": [
    //       { "epc_tag": "epc001", "sku": "SKU-A", "item_name": "Blue Shirt M" },
    //       ...
    //     ]
    //   }
    // ─────────────────────────────────────────────────────────────
    public function lookupBin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'bin_code' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => 'bin_code is required',
                'details' => $validator->errors(),
            ], 422);
        }

        $bin = Bin::where('bin_code', $request->bin_code)->first();

        if (! $bin) {
            return response()->json([
                'error' => 'Bin not found: ' . $request->bin_code,
            ], 404);
        }

        if ($bin->status === 'received') {
            return response()->json([
                'error'       => 'Bin already received',
                'bin_id'      => $bin->id,
                'received_at' => $bin->received_at,
            ], 409);
        }

        // Load expected tags with item details joined
        $binTags = BinTag::where('bin_id', $bin->id)
            ->where('status', 'expected')
            ->leftJoin('retail_tags', 'bin_tags.epc_tag', '=', 'retail_tags.epc_tag')
            ->leftJoin('retail_items', 'retail_tags.retail_item_id', '=', 'retail_items.id')
            ->select(
                'bin_tags.epc_tag',
                'bin_tags.sku',
                'retail_items.item_name'
            )
            ->get();

        return response()->json([
            'bin_id'          => $bin->id,
            'bin_code'        => $bin->bin_code,
            'status'          => $bin->status,
            'expected_count'  => $binTags->count(),
            'expected_epcs'   => $binTags->pluck('epc_tag')->values(),
            'expected_items'  => $binTags->map(fn($t) => [
                'epc_tag'   => $t->epc_tag,
                'sku'       => $t->sku,
                'item_name' => $t->item_name ?? '—',
            ])->values(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // Step 2: Confirm received EPCs after RFID scan
    // POST /api/retail/receiving/confirm
    //
    // Request body:
    //   {
    //     "bin_id":        12,
    //     "scanned_epcs":  ["epc001", "epc002", "epc003", ...]
    //   }
    //
    // What this does:
    //   - Marks matched bin_tags as 'received'
    //   - Marks missing expected EPCs as 'missing'
    //   - Marks unexpected EPCs as 'unexpected'
    //   - Creates/updates retail_tag_locations → zone = 'stockroom'
    //   - Marks bin status = 'received'
    //
    // Response:
    //   {
    //     "received":    22,
    //     "missing":     2,
    //     "unexpected":  1,
    //     "missing_epcs":    [...],
    //     "unexpected_epcs": [...],
    //   }
    // ─────────────────────────────────────────────────────────────
    public function confirmReceiving(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'bin_id'         => 'required|integer|exists:bins,id',
            'scanned_epcs'   => 'required|array|min:1',
            'scanned_epcs.*' => 'string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => 'Validation failed',
                'details' => $validator->errors(),
            ], 422);
        }

        $bin = Bin::findOrFail($request->bin_id);

        if ($bin->status === 'received') {
            return response()->json(['error' => 'Bin already received'], 409);
        }

        // Normalize incoming EPCs to lowercase
        $scannedSet = collect($request->scanned_epcs)
            ->map(fn($e) => strtolower(trim($e)))
            ->unique()
            ->values();

        // Load what we expected
        $expectedTags = BinTag::where('bin_id', $bin->id)
            ->where('status', 'expected')
            ->get()
            ->keyBy(fn($t) => strtolower(trim($t->epc_tag)));

        $expectedSet = $expectedTags->keys();

        $received    = $scannedSet->intersect($expectedSet);
        $missing     = $expectedSet->diff($scannedSet);
        $unexpected  = $scannedSet->diff($expectedSet);

        DB::transaction(function () use (
            $bin, $received, $missing, $unexpected, $expectedTags
        ) {
            $now = now();

            // ── Mark received bin_tags ──────────────────────────
            foreach ($received as $epc) {
                BinTag::where('bin_id', $bin->id)
                    ->where('epc_tag', $epc)
                    ->update([
                        'status'       => 'received',
                        'confirmed_at' => $now,
                    ]);
            }

            // ── Mark missing bin_tags ───────────────────────────
            foreach ($missing as $epc) {
                BinTag::where('bin_id', $bin->id)
                    ->where('epc_tag', $epc)
                    ->update(['status' => 'missing']);
            }

            // ── Mark unexpected bin_tags (insert if needed) ─────
            foreach ($unexpected as $epc) {
                BinTag::updateOrCreate(
                    ['bin_id' => $bin->id, 'epc_tag' => $epc],
                    ['status' => 'unexpected', 'confirmed_at' => $now]
                );
            }

            // ── Update retail_tag_locations for received EPCs ───
            // All received tags land in 'stockroom'
            foreach ($received as $epc) {
                RetailTagLocation::updateOrCreate(
                    ['epc_tag' => $epc],
                    [
                        'retail_item_id' => $this->getItemIdForEpc($epc),
                        'zone'           => 'stockroom',
                        'updated_by'     => 'rfid_scan',
                        'last_seen_at'   => $now,
                    ]
                );
            }

            // ── Mark bin received ───────────────────────────────
            $bin->update([
                'status'      => 'received',
                'received_at' => $now,
            ]);
        });

        return response()->json([
            'success'         => true,
            'received'        => $received->count(),
            'missing'         => $missing->count(),
            'unexpected'      => $unexpected->count(),
            'missing_epcs'    => $missing->values(),
            'unexpected_epcs' => $unexpected->values(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // GET /api/retail/receiving/bins
    // List bins available for receiving (in_transit status)
    // Used by the store app to show recent pending shipments
    // ─────────────────────────────────────────────────────────────
    public function listPendingBins()
    {
        $bins = Bin::whereIn('status', ['in_transit', 'at_warehouse'])
            ->withCount([
                'binTags as expected_count' => fn($q) => $q->where('status', 'expected'),
            ])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['id', 'bin_code', 'description', 'status', 'shipped_at']);

        return response()->json(['bins' => $bins]);
    }

    // ─────────────────────────────────────────────────────────────
    // GET /api/retail/receiving/bins/{bin_id}/report
    // After receiving, show the reconciliation report
    // ─────────────────────────────────────────────────────────────
    public function binReport($binId)
    {
        $bin = Bin::findOrFail($binId);

        $tags = BinTag::where('bin_id', $binId)
            ->leftJoin('retail_tags', 'bin_tags.epc_tag', '=', 'retail_tags.epc_tag')
            ->leftJoin('retail_items', 'retail_tags.retail_item_id', '=', 'retail_items.id')
            ->select(
                'bin_tags.epc_tag',
                'bin_tags.sku',
                'bin_tags.status',
                'bin_tags.confirmed_at',
                'retail_items.item_name'
            )
            ->orderBy('bin_tags.status')
            ->get();

        $summary = $tags->groupBy('status')->map->count();

        return response()->json([
            'bin_id'      => $bin->id,
            'bin_code'    => $bin->bin_code,
            'bin_status'  => $bin->status,
            'received_at' => $bin->received_at,
            'summary'     => $summary,
            'tags'        => $tags,
        ]);
    }

       public function createBin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'bin_code'    => 'nullable|string|max:100|unique:bins,bin_code',
            'description' => 'nullable|string|max:200',
            'epc_tags'    => 'required|array|min:1',
            'epc_tags.*'  => 'string|max:100',
        ]);
 
        if ($validator->fails()) {
            return response()->json([
                'error'   => 'Validation failed',
                'details' => $validator->errors(),
            ], 422);
        }
 
        // Normalize EPCs
        $epcs = collect($request->epc_tags)
            ->map(fn($e) => strtolower(trim($e)))
            ->unique()
            ->values();
 
        // Verify all EPCs exist in retail_tags
        $foundTags = RetailTag::whereIn('epc_tag', $epcs)
            ->leftJoin('retail_items', 'retail_tags.retail_item_id', '=', 'retail_items.id')
            ->select(
                'retail_tags.epc_tag',
                'retail_tags.sku',
                'retail_tags.retail_item_id',
                'retail_items.item_name'
            )
            ->get()
            ->keyBy('epc_tag');
 
        $missingEpcs = $epcs->diff($foundTags->keys());
 
        if ($missingEpcs->isNotEmpty()) {
            return response()->json([
                'error'        => 'Some EPC tags are not registered in the system',
                'missing_epcs' => $missingEpcs->values(),
            ], 422);
        }
 
        // Check if any EPC is already assigned to an active (non-received) bin
        $alreadyBinned = BinTag::whereIn('epc_tag', $epcs)
            ->where('status', 'expected')
            ->with('bin')
            ->get();
 
        if ($alreadyBinned->isNotEmpty()) {
            return response()->json([
                'error'    => 'Some EPCs are already assigned to an active bin',
                'conflicts' => $alreadyBinned->map(fn($bt) => [
                    'epc_tag'  => $bt->epc_tag,
                    'bin_code' => $bt->bin?->bin_code,
                ]),
            ], 409);
        }
 
        // Auto-generate bin_code if not provided
        $binCode = $request->bin_code
            ?? 'BIN-' . strtoupper(Str::random(6));
 
        // Create the bin and its manifest in one transaction
        $bin = DB::transaction(function () use ($binCode, $request, $epcs, $foundTags) {
            $bin = Bin::create([
                'bin_code'    => $binCode,
                'description' => $request->description,
                'status'      => 'at_warehouse',
            ]);
 
            foreach ($epcs as $epc) {
                $tag = $foundTags[$epc];
                BinTag::create([
                    'bin_id'  => $bin->id,
                    'epc_tag' => $epc,
                    'sku'     => $tag->sku,
                    'status'  => 'expected',
                ]);
            }
 
            return $bin;
        });
 
        return response()->json([
            'success'    => true,
            'bin_id'     => $bin->id,
            'bin_code'   => $bin->bin_code,
            'status'     => $bin->status,
            'item_count' => $epcs->count(),
            'items'      => $foundTags->values()->map(fn($t) => [
                'epc_tag'   => $t->epc_tag,
                'sku'       => $t->sku,
                'item_name' => $t->item_name ?? '—',
            ]),
        ], 201);
    }
 
    // ─────────────────────────────────────────────────────────────
    // POST /api/retail/receiving/bins/{bin_id}/ship
    //
    // Mark a bin as shipped (at_warehouse → in_transit).
    // Call this when the warehouse physically ships the bin.
    //
    // Response:
    //   { "success": true, "bin_code": "BIN-00001", "status": "in_transit" }
    // ─────────────────────────────────────────────────────────────
    public function shipBin($binId)
    {
        $bin = Bin::findOrFail($binId);
 
        if ($bin->status !== 'at_warehouse') {
            return response()->json([
                'error'  => 'Bin cannot be shipped — current status: ' . $bin->status,
            ], 409);
        }
 
        $bin->update([
            'status'     => 'in_transit',
            'shipped_at' => now(),
        ]);
 
        return response()->json([
            'success'     => true,
            'bin_id'      => $bin->id,
            'bin_code'    => $bin->bin_code,
            'status'      => $bin->status,
            'shipped_at'  => $bin->shipped_at,
            'item_count'  => $bin->binTags()->where('status', 'expected')->count(),
        ]);
    }
    // ─────────────────────────────────────────────────────────────
    // Helper: resolve retail_item_id from epc_tag via retail_tags
    // ─────────────────────────────────────────────────────────────
    private function getItemIdForEpc(string $epc): ?int
    {
        $tag = RetailTag::where('epc_tag', $epc)->first();
        return $tag?->retail_item_id;
    }

    
}