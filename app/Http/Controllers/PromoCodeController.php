<?php
// ─────────────────────────────────────────────────────────────────
// app/Http/Controllers/PromoCodeController.php
// ─────────────────────────────────────────────────────────────────

namespace App\Http\Controllers;

use App\Models\PromoCode;
use Illuminate\Http\Request;

class PromoCodeController extends Controller
{
    // ──────────────────────────────────────────────────────────────
    // POST /api/retail/promo/validate
    // Called by the frontend when cashier enters a promo code.
    // Does NOT consume the code yet — that happens at checkout.
    // ──────────────────────────────────────────────────────────────
    public function validate(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50',
        ]);

        $promo = PromoCode::findValid($request->code);

        if (!$promo) {
            return response()->json([
                'valid'   => false,
                'message' => 'Invalid or expired promo code.',
            ]);
        }

        return response()->json([
            'valid'          => true,
            'discount_type'  => $promo->discount_type,
            'discount_value' => $promo->discount_value,
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // GET  /api/retail/promo           — list all codes (admin)
    // POST /api/retail/promo           — create a code
    // PATCH /api/retail/promo/{id}     — update a code
    // DELETE /api/retail/promo/{id}    — delete a code
    // ──────────────────────────────────────────────────────────────

    public function index()
    {
        return response()->json(PromoCode::orderBy('created_at', 'desc')->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'code'           => 'required|string|max:50|unique:promo_codes,code',
            'discount_type'  => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:0',
            'uses_remaining' => 'nullable|integer|min:1',
            'expires_at'     => 'nullable|date',
            'active'         => 'boolean',
        ]);

        $promo = PromoCode::create([
            'code'           => strtoupper(trim($request->code)),
            'discount_type'  => $request->discount_type,
            'discount_value' => $request->discount_value,
            'uses_remaining' => $request->uses_remaining,
            'expires_at'     => $request->expires_at,
            'active'         => $request->input('active', true),
        ]);

        return response()->json(['status' => 'created', 'data' => $promo], 201);
    }

    public function update(Request $request, $id)
    {
        $promo = PromoCode::findOrFail($id);

        $request->validate([
            'code'           => 'sometimes|string|max:50|unique:promo_codes,code,' . $id,
            'discount_type'  => 'sometimes|in:percent,fixed',
            'discount_value' => 'sometimes|numeric|min:0',
            'uses_remaining' => 'nullable|integer|min:0',
            'expires_at'     => 'nullable|date',
            'active'         => 'boolean',
        ]);

        $promo->update($request->only([
            'code', 'discount_type', 'discount_value',
            'uses_remaining', 'expires_at', 'active',
        ]));

        return response()->json(['status' => 'updated', 'data' => $promo]);
    }

    public function destroy($id)
    {
        PromoCode::findOrFail($id)->delete();
        return response()->json(['status' => 'deleted']);
    }
}