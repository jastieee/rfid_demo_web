<?php

namespace App\Http\Controllers;

use App\Models\RetailTagLocation;
use App\Models\RetailTag;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * TagLocationController
 *
 * Manages where each EPC tag currently is in the store.
 * Zones: sales_floor | stockroom | display_window | fitting_room | unknown
 */
class TagLocationController extends Controller
{
    // ─────────────────────────────────────────────────────────────
    // GET /api/retail/tags/locations
    // Returns all tag locations with item details
    // Optional: ?zone=stockroom  or  ?sku=SKU-001
    // ─────────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $query = RetailTagLocation::query()
            ->leftJoin('retail_tags', 'retail_tag_locations.epc_tag', '=', 'retail_tags.epc_tag')
            ->leftJoin('retail_items', 'retail_tags.retail_item_id', '=', 'retail_items.id')
            ->select(
                'retail_tag_locations.epc_tag',
                'retail_tag_locations.zone',
                'retail_tag_locations.antenna_no',
                'retail_tag_locations.last_seen_at',
                'retail_tag_locations.updated_by',
                'retail_items.item_name',
                'retail_items.sku',
                'retail_items.price',
            );

        if ($request->filled('zone')) {
            $query->where('retail_tag_locations.zone', $request->zone);
        }

        if ($request->filled('sku')) {
            $query->where('retail_items.sku', $request->sku);
        }

        $locations = $query->orderBy('retail_tag_locations.last_seen_at', 'desc')->get();

        // Summary counts per zone
        $summary = RetailTagLocation::selectRaw('zone, count(*) as count')
            ->groupBy('zone')
            ->pluck('count', 'zone');

        return response()->json([
            'summary'   => $summary,
            'locations' => $locations,
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // PUT /api/retail/tags/{epc}/location
    // Move a tag to a new zone (e.g. stockroom → sales_floor)
    //
    // Body: { "zone": "sales_floor", "antenna_no": 2 }
    // ─────────────────────────────────────────────────────────────
    public function update(Request $request, string $epc)
    {
        $request->validate([
            'zone' => ['required', Rule::in([
                'sales_floor', 'stockroom', 'display_window', 'fitting_room', 'unknown'
            ])],
            'antenna_no' => 'nullable|integer',
        ]);

        $location = RetailTagLocation::updateOrCreate(
            ['epc_tag' => strtolower($epc)],
            [
                'zone'           => $request->zone,
                'antenna_no'     => $request->antenna_no,
                'updated_by'     => 'manual',
                'last_seen_at'   => now(),
                'retail_item_id' => $this->getItemId($epc),
            ]
        );

        return response()->json([
            'success'  => true,
            'epc_tag'  => $location->epc_tag,
            'zone'     => $location->zone,
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // POST /api/retail/tags/locations/bulk
    // Update many tag locations at once from RFID reader sweep
    //
    // Body:
    //   {
    //     "zone": "sales_floor",
    //     "antenna_no": 1,
    //     "epcs": ["epc001", "epc002", ...]
    //   }
    // ─────────────────────────────────────────────────────────────
    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'zone'    => ['required', Rule::in([
                'sales_floor', 'stockroom', 'display_window', 'fitting_room', 'unknown'
            ])],
            'antenna_no' => 'nullable|integer',
            'epcs'    => 'required|array|min:1',
            'epcs.*'  => 'string|max:100',
        ]);

        $now       = now();
        $zone      = $request->zone;
        $antenna   = $request->antenna_no;
        $epcs      = collect($request->epcs)->map(fn($e) => strtolower(trim($e)))->unique();

        // Resolve item IDs in one query
        $tagMap = RetailTag::whereIn('epc_tag', $epcs)
            ->pluck('retail_item_id', 'epc_tag');

        $upserted = 0;
        foreach ($epcs as $epc) {
            RetailTagLocation::updateOrCreate(
                ['epc_tag' => $epc],
                [
                    'retail_item_id' => $tagMap[$epc] ?? null,
                    'zone'           => $zone,
                    'antenna_no'     => $antenna,
                    'updated_by'     => 'rfid_scan',
                    'last_seen_at'   => $now,
                ]
            );
            $upserted++;
        }

        return response()->json([
            'success'  => true,
            'updated'  => $upserted,
            'zone'     => $zone,
        ]);
    }

    private function getItemId(string $epc): ?int
    {
        return RetailTag::where('epc_tag', strtolower($epc))
            ->value('retail_item_id');
    }
}