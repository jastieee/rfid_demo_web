<?php

namespace App\Http\Controllers;

use App\Models\RetailScan;
use App\Models\RetailItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RetailScanController extends Controller
{
    /**
     * Get all scans for a session with item details
     */
    public function index(Request $request)
    {
        $sessionId = $request->input('session_id');

        if (!$sessionId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'session_id is required',
            ], 422);
        }

        $scans = RetailScan::with('item')
            ->where('session_id', $sessionId)
            ->orderBy('scanned_at', 'desc')
            ->get()
            ->map(function ($scan) {
                return [
                    'id'          => $scan->id,
                    'epc_tag'     => $scan->epc_tag,
                    'antenna_no'  => $scan->antenna_no,
                    'scanned_at'  => $scan->scanned_at,
                    'matched'     => !is_null($scan->retail_item_id),
                    'item'        => $scan->item ? [
                        'id'        => $scan->item->id,
                        'item_name' => $scan->item->item_name,
                        'sku'       => $scan->item->sku,
                        'category'  => $scan->item->category,
                        'price'     => $scan->item->price,
                    ] : null,
                ];
            });

        return response()->json($scans);
    }

    /**
     * Process a new scan — called by the frontend poller
     * Checks if EPC already scanned in this session
     * If not, saves it and returns the matched item (or not_found)
     */
    public function store(Request $request)
    {
        $sessionId = $request->input('session_id');
        $epc       = $request->input('epc_tag');
        $antenna   = $request->input('antenna_no');

        if (!$sessionId || !$epc) {
            return response()->json([
                'status'  => 'error',
                'message' => 'session_id and epc_tag are required',
            ], 422);
        }

        // Already scanned in this session — ignore
        if (RetailScan::alreadyScanned($sessionId, $epc)) {
            return response()->json(['status' => 'duplicate']);
        }

        // Look up item
        $item = RetailItem::findByEpc($epc);

        // Save scan record
        RetailScan::create([
            'session_id'      => $sessionId,
            'epc_tag'         => $epc,
            'retail_item_id'  => $item?->id,
            'antenna_no'      => $antenna,
            'scanned_at'      => now(),
        ]);

        return response()->json([
            'status'  => $item ? 'matched' : 'unknown',
            'epc_tag' => $epc,
            'item'    => $item ? [
                'id'        => $item->id,
                'item_name' => $item->item_name,
                'sku'       => $item->sku,
                'category'  => $item->category,
                'price'     => $item->price,
            ] : null,
        ]);
    }

    /**
     * Reset / clear a session — deletes scan records for that session
     */
    public function reset(Request $request)
    {
        $sessionId = $request->input('session_id');

        if (!$sessionId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'session_id is required',
            ], 422);
        }

        $deleted = RetailScan::where('session_id', $sessionId)->delete();

        return response()->json([
            'status'  => 'reset',
            'message' => "Session cleared — {$deleted} scans removed",
        ]);
    }

    /** Summary stats for a session */
    public function summary(Request $request)
    {
        $sessionId = $request->input('session_id');

        $total     = RetailScan::where('session_id', $sessionId)->count();
        $matched   = RetailScan::where('session_id', $sessionId)->whereNotNull('retail_item_id')->count();
        $unknown   = $total - $matched;

        return response()->json([
            'total'   => $total,
            'matched' => $matched,
            'unknown' => $unknown,
        ]);
    }
}