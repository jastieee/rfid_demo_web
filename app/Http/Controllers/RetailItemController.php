<?php

namespace App\Http\Controllers;

use App\Models\RetailItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RetailItemController extends Controller
{
    /** List all items */
    public function index()
    {
        $items = RetailItem::orderBy('sku')->orderBy('item_name')->get();
        return response()->json($items);
    }

    /** Store a new item */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'epc_tag'   => 'required|string|max:100|unique:retail_items,epc_tag',
            'item_name' => 'required|string|max:150',
            'sku'       => 'required|string|max:100',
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
            'epc_tag', 'item_name', 'sku', 'category', 'price',
        ]));

        return response()->json([
            'status'  => 'created',
            'message' => 'Item registered successfully',
            'data'    => $item,
        ], 201);
    }

    /** Show one item */
    public function show($id)
    {
        $item = RetailItem::findOrFail($id);
        return response()->json($item);
    }

    /** Update an item */
    public function update(Request $request, $id)
    {
        $item = RetailItem::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'epc_tag'   => 'sometimes|string|max:100|unique:retail_items,epc_tag,' . $id,
            'item_name' => 'sometimes|string|max:150',
            'sku'       => 'sometimes|string|max:100',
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
            'epc_tag', 'item_name', 'sku', 'category', 'price',
        ]));

        return response()->json([
            'status'  => 'updated',
            'message' => 'Item updated successfully',
            'data'    => $item,
        ]);
    }

    /** Delete an item */
    public function destroy($id)
    {
        $item = RetailItem::findOrFail($id);
        $item->delete();

        return response()->json([
            'status'  => 'deleted',
            'message' => 'Item deleted successfully',
        ]);
    }

    /** Get all unique categories for dropdown */
    public function categories()
    {
        return response()->json(RetailItem::getCategories());
    }

    /** Lookup item by EPC — used by scanner */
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