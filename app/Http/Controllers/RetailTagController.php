<?php

namespace App\Http\Controllers;

use App\Models\RetailTag;
use App\Models\RetailItem;
use App\Models\RetailTransactionItem;
use Illuminate\Http\Request;

class RetailTagController extends Controller
{
    /** GET /api/retail/tags?item_id=1 */
    public function index(Request $request)
    {
        $query = RetailTag::with('item');

        if ($request->item_id) {
            $query->where('retail_item_id', $request->item_id);
        }

        return response()->json(
            $query->orderBy('created_at', 'desc')->get()->map(fn($t) => [
                'id'          => $t->id,
                'epc_tag'     => $t->epc_tag,
                'sku'         => $t->sku,
                'item_id'     => $t->retail_item_id,
                'item_name'   => $t->item?->item_name,
                'category'    => $t->item?->category,
                'price'       => $t->item?->price,
                'received_at' => $t->received_at,
            ])
        );
    }

    /** POST /api/retail/tags */
    public function store(Request $request)
    {
        $request->validate([
            'epc_tag' => 'required|string|max:100',
            'item_id' => 'required|exists:retail_items,id',
        ]);

        $epc = strtolower(trim($request->epc_tag));

        // Already registered to any SKU
        if (RetailTag::where('epc_tag', $epc)->exists()) {
            $existing = RetailTag::where('epc_tag', $epc)->first();
            return response()->json([
                'status'  => 'duplicate',
                'message' => "EPC already registered to SKU: {$existing->sku}",
            ], 409);
        }

        // Already sold in a transaction
        if (RetailTransactionItem::where('epc_tag', $epc)->exists()) {
            return response()->json([
                'status'  => 'sold',
                'message' => 'EPC was already used in a transaction — cannot re-register.',
            ], 409);
        }

        $item = RetailItem::findOrFail($request->item_id);

        RetailTag::create([
            'epc_tag'        => $epc,
            'retail_item_id' => $item->id,
            'sku'            => $item->sku,
            'received_at'    => now(),
        ]);

        return response()->json([
            'status'    => 'registered',
            'epc_tag'   => $epc,
            'item_name' => $item->item_name,
            'sku'       => $item->sku,
        ], 201);
    }

    /** DELETE /api/retail/tags/{id} */
    public function destroy($id)
    {
        $tag = RetailTag::findOrFail($id);

        // Block deletion if already sold
        if (RetailTransactionItem::where('epc_tag', $tag->epc_tag)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cannot delete — EPC was already used in a transaction.',
            ], 409);
        }

        $tag->delete();
        return response()->json(['status' => 'deleted']);
    }
}