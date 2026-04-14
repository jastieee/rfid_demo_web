<?php

namespace App\Http\Controllers;

use App\Models\RetailItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RetailItemController extends Controller
{
    /** List all items — simple, no JOIN */
    public function index()
    {
        return response()->json(
            RetailItem::orderBy('created_at', 'desc')->get()
        );
    }

    /** Store a new SKU item */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_name' => 'required|string|max:150',
            'sku'       => 'required|string|max:100|unique:retail_items,sku',
            'category'  => 'nullable|string|max:100',
            'price'     => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $item = RetailItem::create($request->only([
            'item_name', 'sku', 'category', 'price',
        ]));

        return response()->json([
            'status' => 'created',
            'data'   => $item,
        ], 201);
    }

    /** Show one item */
    public function show($id)
    {
        return response()->json(RetailItem::findOrFail($id));
    }

    /** Update an item */
    public function update(Request $request, $id)
    {
        $item = RetailItem::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'item_name' => 'sometimes|string|max:150',
            'sku'       => 'sometimes|string|max:100|unique:retail_items,sku,' . $id,
            'category'  => 'nullable|string|max:100',
            'price'     => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $item->update($request->only([
            'item_name', 'sku', 'category', 'price',
        ]));

        return response()->json([
            'status' => 'updated',
            'data'   => $item,
        ]);
    }

    /** Delete an item */
    public function destroy($id)
    {
        RetailItem::findOrFail($id)->delete();
        return response()->json(['status' => 'deleted']);
    }

    /** Get all unique categories */
    public function categories()
    {
        return response()->json(RetailItem::getCategories());
    }

    /** Lookup by EPC — now goes through retail_tags */
    public function findByEpc($epc)
    {
        $item = RetailItem::findByEpc($epc);

        if (!$item) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'EPC not registered',
            ], 404);
        }

        return response()->json(['status' => 'found', 'data' => $item]);
    }
}