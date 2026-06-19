<?php

namespace App\Http\Controllers;

use App\Models\RetailItem;
use App\Models\RetailTag;
use App\Models\RetailTransactionItem;
use App\Services\Gs1Codec;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * GS1 endpoints for the retail system.
 *
 *   POST   retail/gs1/encode               — preview / manual encode (no DB write)
 *   POST   retail/gs1/decode               — resolve a scanned EPC to fields + SKU
 *   POST   retail/items/{id}/commission    — generate EPC(s) and create tag(s)
 *
 * The codec (App\Services\Gs1Codec) is authoritative. The browser may compute
 * a preview, but commissioned tags are always (re)encoded here before storage.
 */
class Gs1Controller extends Controller
{
    public function __construct(private Gs1Codec $codec)
    {
    }

    // ─────────────────────────────────────────────────────────────
    //  ENCODE — preview / manual (no persistence)
    // ─────────────────────────────────────────────────────────────

    /** POST /api/retail/gs1/encode */
    public function encode(Request $request)
    {
        $data = $request->validate([
            'scheme'         => 'required|in:SGTIN-96,GIAI-96',
            'filter'         => 'nullable|integer|min:0|max:7',
            'partition'      => 'required|integer|min:0|max:6',
            'company_prefix' => 'required|string',
            'other'          => 'required|string',           // ItemRef+Indicator | AssetRef
            'serial'         => 'nullable|integer|min:0',
            'enforce_gtin'   => 'nullable|boolean',
            'gtin_check_digit' => 'nullable|integer|min:0|max:9',
        ]);

        try {
            $out = $this->codec->encode($data);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status'   => 'ok',
            'hex'      => $out['hex'],
            'bin'      => $out['bin'],
            'scheme'   => $out['scheme'],
            'gtin14'   => $out['gtin14'],
            'segments' => $out['segments'],
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    //  DECODE — scan resolution
    // ─────────────────────────────────────────────────────────────

    /** POST /api/retail/gs1/decode */
    public function decode(Request $request)
    {
        $data = $request->validate([
            'epc' => 'required|string',
        ]);

        try {
            $out = $this->codec->decode($data['epc']);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        // Try to resolve the EPC to a known tag / item.
        $epc  = strtolower(preg_replace('/\s+/', '', $data['epc']));
        $tag  = RetailTag::with('item')->where('epc_tag', $epc)->first();
        $item = $tag?->item;

        return response()->json([
            'status'    => 'ok',
            'scheme'    => $out['scheme'],
            'filter'    => $out['filter'],
            'partition' => $out['partition'],
            'fields'    => $out['fields'],
            'gtin14'    => $out['gtin14'],
            'segments'  => $out['segments'],
            'resolved'  => $item ? [
                'tag_id'    => $tag->id,
                'item_id'   => $item->id,
                'sku'       => $item->sku,
                'item_name' => $item->item_name,
                'price'     => $item->price,
                'serial'    => $tag->serial,
            ] : null,
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    //  COMMISSION — generate EPC(s) + create tag(s)
    // ─────────────────────────────────────────────────────────────

    /**
     * POST /api/retail/items/{id}/commission
     *
     * Body:
     *   mode      "auto" | "manual"          (default "auto")
     *   quantity  int (auto SGTIN only)      how many sequential units to tag
     *   serial    int (manual SGTIN)         explicit serial to use
     *   asset_ref string (GIAI)              the individual asset reference
     *   filter    int 0..7                   optional, default 3
     */
    public function commission(Request $request, $id)
    {
        $data = $request->validate([
            'mode'      => 'nullable|in:auto,manual',
            'quantity'  => 'nullable|integer|min:1|max:1000',
            'serial'    => 'nullable|integer|min:0',
            'asset_ref' => 'nullable|string',
            'filter'    => 'nullable|integer|min:0|max:7',
        ]);

        $mode   = $data['mode'] ?? 'auto';
        $filter = $data['filter'] ?? 3;

        try {
            $result = DB::transaction(function () use ($id, $mode, $filter, $data) {
                // Lock the item row so concurrent stations can't grab the same serial.
                $item = RetailItem::lockForUpdate()->findOrFail($id);

                if (empty($item->company_prefix)) {
                    throw new InvalidArgumentException('Item has no GS1 Company Prefix configured.');
                }

                $scheme    = $item->gs1_scheme ?: 'SGTIN-96';
                $partition = (int) ($item->gs1_partition ?? 5);

                if ($scheme === 'GIAI-96') {
                    return [$this->commissionGiai($item, $partition, $filter, $data)];
                }

                return $this->commissionSgtin($item, $partition, $filter, $mode, $data);
            });
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'commissioned',
            'count'  => count($result),
            'tags'   => $result,
        ], 201);
    }

    // ── SGTIN: auto (sequential) or manual (explicit serial) ──────
    private function commissionSgtin(RetailItem $item, int $partition, int $filter, string $mode, array $data): array
    {
        if (empty($item->item_reference)) {
            throw new InvalidArgumentException('Item has no GS1 Item Reference configured.');
        }

        $tags = [];

        if ($mode === 'manual') {
            $serial = (int) ($data['serial'] ?? 0);
            $tags[] = $this->createSgtinTag($item, $partition, $filter, $serial);

            // Bump the auto counter forward so future auto serials never collide.
            if ($serial >= $item->next_serial) {
                $item->next_serial = $serial + 1;
                $item->save();
            }
            return $tags;
        }

        // Auto mode: allocate `quantity` sequential serials from the item counter.
        $quantity = (int) ($data['quantity'] ?? 1);
        $serial   = (int) $item->next_serial;

        for ($i = 0; $i < $quantity; $i++) {
            $tags[] = $this->createSgtinTag($item, $partition, $filter, $serial);
            $serial++;
        }

        $item->next_serial = $serial;
        $item->save();

        return $tags;
    }

    private function createSgtinTag(RetailItem $item, int $partition, int $filter, int $serial): array
    {
        $enc = $this->codec->encode([
            'scheme'         => 'SGTIN-96',
            'filter'         => $filter,
            'partition'      => $partition,
            'company_prefix' => $item->company_prefix,
            'other'          => $item->item_reference,
            'serial'         => $serial,
            'enforce_gtin'   => true,
        ]);

        $epc = strtolower($enc['hex']);
        $this->guardEpcAvailable($epc);

        $tag = RetailTag::create([
            'epc_tag'        => $epc,
            'retail_item_id' => $item->id,
            'sku'            => $item->sku,
            'gs1_scheme'     => 'SGTIN-96',
            'serial'         => $serial,
            'received_at'    => now(),
        ]);

        return [
            'tag_id'  => $tag->id,
            'epc_tag' => $enc['hex'],
            'serial'  => $serial,
            'gtin14'  => $enc['gtin14'],
        ];
    }

    // ── GIAI: asset ref is the unique identity (no serial) ────────
    private function commissionGiai(RetailItem $item, int $partition, int $filter, array $data): array
    {
        $assetRef = trim((string) ($data['asset_ref'] ?? ''));
        if ($assetRef === '') {
            throw new InvalidArgumentException('GIAI commissioning requires an asset_ref.');
        }

        $enc = $this->codec->encode([
            'scheme'         => 'GIAI-96',
            'filter'         => $filter,
            'partition'      => $partition,
            'company_prefix' => $item->company_prefix,
            'other'          => $assetRef,
        ]);

        $epc = strtolower($enc['hex']);
        $this->guardEpcAvailable($epc);

        $tag = RetailTag::create([
            'epc_tag'              => $epc,
            'retail_item_id'       => $item->id,
            'sku'                  => $item->sku,
            'gs1_scheme'           => 'GIAI-96',
            'individual_asset_ref' => $assetRef,
            'received_at'          => now(),
        ]);

        return [
            'tag_id'    => $tag->id,
            'epc_tag'   => $enc['hex'],
            'asset_ref' => $assetRef,
        ];
    }

    /** Reject EPCs that are already registered or already sold. */
    private function guardEpcAvailable(string $epc): void
    {
        if (RetailTag::where('epc_tag', $epc)->exists()) {
            throw new InvalidArgumentException("EPC {$epc} is already registered.");
        }
        if (RetailTransactionItem::where('epc_tag', $epc)->exists()) {
            throw new InvalidArgumentException("EPC {$epc} was already used in a transaction.");
        }
    }
}
