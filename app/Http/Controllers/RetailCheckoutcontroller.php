<?php
// ─────────────────────────────────────────────────────────────────
// app/Http/Controllers/RetailCheckoutController.php
// ─────────────────────────────────────────────────────────────────

namespace App\Http\Controllers;

use App\Models\PromoCode;
use App\Models\RetailTransaction;
use App\Models\RetailTransactionItem;
use App\Models\RetailScan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\RetailTag;

class RetailCheckoutController extends Controller
{
    // ──────────────────────────────────────────────────────────────
    // POST /api/retail/checkout
    // Finalises a session into a saved transaction.
    // ──────────────────────────────────────────────────────────────
   public function checkout(Request $request)
    {
        $request->validate([
            'session_id'     => 'required|string|max:64',
            'subtotal'       => 'required|numeric|min:0',
            'discount'       => 'nullable|numeric|min:0',
            'discount_label' => 'nullable|string|max:100',
            'total'          => 'required|numeric|min:0',
            'cash_tendered'  => 'required|numeric|min:0',
            'change'         => 'required|numeric|min:0',
            'items'          => 'required|array|min:1',
            'items.*.epc_tag'   => 'required|string',
            'items.*.item_name' => 'required|string',
            'items.*.sku'       => 'required|string',
            'items.*.price'     => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $tx = RetailTransaction::create([
                'session_id'     => $request->session_id,
                'subtotal'       => $request->subtotal,
                'discount'       => $request->discount ?? 0,
                'discount_label' => $request->discount_label,
                'total'          => $request->total,
                'cash_tendered'  => $request->cash_tendered,
                'change'         => $request->change,
                'completed_at'   => now(),
            ]);

            foreach ($request->items as $item) {
                RetailTransactionItem::create([
                    'transaction_id' => $tx->id,
                    'epc_tag'        => $item['epc_tag'],
                    'item_name'      => $item['item_name'],
                    'sku'            => $item['sku'],
                    'price'          => $item['price'] ?? null,
                ]);
            }

            // ── Remove sold tags from retail_tags (dispatched) ──
            $soldEpcs = collect($request->items)->pluck('epc_tag');
            RetailTag::whereIn('epc_tag', $soldEpcs)->delete();

            DB::commit();

            return response()->json([
                'status'         => 'ok',
                'transaction_id' => $tx->id,
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Checkout failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ──────────────────────────────────────────────────────────────
    // GET /api/retail/transactions
    // Returns paginated transaction history (most recent first).
    // ──────────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $transactions = RetailTransaction::with('items')
            ->orderBy('completed_at', 'desc')
            ->paginate(30);

        $data = $transactions->map(function ($tx) {
            return [
                'id'            => $tx->id,
                'session_id'    => $tx->session_id,
                'subtotal'      => $tx->subtotal,
                'discount'      => $tx->discount,
                'discount_label'=> $tx->discount_label,
                'total'         => $tx->total,
                'cash_tendered' => $tx->cash_tendered,
                'change'        => $tx->change,
                'items_count'   => $tx->items->count(),
                'items'         => $tx->items->map(fn($i) => [
                    'item_name' => $i->item_name,
                    'sku'       => $i->sku,
                    'price'     => $i->price,
                ]),
                'completed_at'  => $tx->completed_at->setTimezone('Asia/Manila')
                                     ->format('M d, Y h:i A'),
            ];
        });

        return response()->json($data);
    }

    // ──────────────────────────────────────────────────────────────
    // GET /api/retail/transactions/{id}
    // ──────────────────────────────────────────────────────────────
    public function show($id)
    {
        $tx = RetailTransaction::with('items')->findOrFail($id);

        return response()->json([
            'id'            => $tx->id,
            'session_id'    => $tx->session_id,
            'subtotal'      => $tx->subtotal,
            'discount'      => $tx->discount,
            'discount_label'=> $tx->discount_label,
            'total'         => $tx->total,
            'cash_tendered' => $tx->cash_tendered,
            'change'        => $tx->change,
            'items'         => $tx->items,
            'completed_at'  => $tx->completed_at->setTimezone('Asia/Manila')
                                 ->format('M d, Y h:i A'),
        ]);
    }

    public function tagsBySku(Request $request)
    {
        $sku = $request->query('sku');

        $query = RetailTransactionItem::select(
            'epc_tag', 'item_name', 'sku', 'price'
        );

        if (!empty($sku)) {
            $query->where('sku', $sku);
        }

        return response()->json($query->get());
    }
}