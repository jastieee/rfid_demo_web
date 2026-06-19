<?php

namespace App\Http\Controllers;

use App\Models\RetailTag;
use App\Models\RetailTagLocation;
use App\Models\RetailZone;
use App\Models\RetailLocation;
use App\Models\RfidLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RetailShelfController extends Controller
{
    /** GET /api/retail/shelf */
    public function index()
    {
        RetailTag::with('item')->get()->each(fn($tag) => RetailTagLocation::findOrCreateForTag($tag));

        $locations = RetailTagLocation::with(['item', 'zone', 'location'])->get()->map(function ($loc) {
            $hoursAgo = $loc->last_seen_at ? now()->diffInHours($loc->last_seen_at) : null;
            return [
                'id'            => $loc->id,
                'epc_tag'       => $loc->epc_tag,
                'mode'          => $loc->mode,
                'antenna_no'    => $loc->antenna_no,
                'last_seen_at'  => $loc->last_seen_at ? $loc->last_seen_at->setTimezone('Asia/Manila')->format('M d, Y h:i A') : null,
                'stale'         => $hoursAgo !== null && $hoursAgo >= 24,
                'updated_by'    => $loc->updated_by,
                'zone_id'       => $loc->zone_id,
                'zone_name'     => $loc->zone?->name,
                'zone_icon'     => $loc->zone?->icon,
                'zone_color'    => $loc->zone?->color,
                'location_id'   => $loc->location_id,
                'location_name' => $loc->location?->name,
                'item'          => $loc->item ? [
                    'id'        => $loc->item->id,
                    'item_name' => $loc->item->item_name,
                    'sku'       => $loc->item->sku,
                    'category'  => $loc->item->category,
                    'brand'     => $loc->item->brand,
                    'price'     => $loc->item->price,
                    'unit'      => $loc->item->unit,
                ] : null,
            ];
        });

        $zones = RetailZone::allActive()->map(function ($zone) use ($locations) {
            return [
                'id'         => $zone->id,
                'name'       => $zone->name,
                'icon'       => $zone->icon,
                'color'      => $zone->color,
                'antenna_no' => $zone->antenna_no,
                'count'      => $locations->where('zone_id', $zone->id)->count(),
                'locations'  => $zone->locations->map(fn($l) => [
                    'id'    => $l->id,
                    'name'  => $l->name,
                    'count' => $locations->where('location_id', $l->id)->count(),
                ]),
            ];
        });

        return response()->json([
            'tags'     => $locations,
            'zones'    => $zones,
            'total'    => $locations->count(),
            'stale'    => $locations->where('stale', true)->count(),
            'unplaced' => $locations->whereNull('zone_id')->count(),
        ]);
    }

    /** GET /api/retail/shelf/zones */
    public function zones()
    {
        return response()->json(RetailZone::allActive()->map(fn($z) => [
            'id'          => $z->id,
            'name'        => $z->name,
            'icon'        => $z->icon,
            'color'       => $z->color,
            'antenna_no'  => $z->antenna_no,
            'description' => $z->description,
            'locations'   => $z->locations->map(fn($l) => [
                'id'          => $l->id,
                'name'        => $l->name,
                'description' => $l->description,
            ]),
        ]));
    }

    /** POST /api/retail/shelf/zones */
    public function storeZone(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:100',
            'icon'       => 'nullable|string|max:10',
            'color'      => 'nullable|string|max:20',
            'antenna_no' => 'nullable|integer|unique:retail_zones,antenna_no',
            'description'=> 'nullable|string',
        ]);
        $zone = RetailZone::create([
            'name'        => $request->name,
            'icon'        => $request->icon        ?? '📍',
            'color'       => $request->color       ?? '#6366f1',
            'antenna_no'  => $request->antenna_no,
            'description' => $request->description,
            'sort_order'  => RetailZone::max('sort_order') + 1,
        ]);
        return response()->json(['status' => 'created', 'data' => $zone], 201);
    }

    /** PUT /api/retail/shelf/zones/{id} */
    public function updateZone(Request $request, $id)
    {
        $zone = RetailZone::findOrFail($id);
        $request->validate([
            'name'       => 'sometimes|string|max:100',
            'icon'       => 'nullable|string|max:10',
            'color'      => 'nullable|string|max:20',
            'antenna_no' => 'nullable|integer|unique:retail_zones,antenna_no,' . $id,
            'description'=> 'nullable|string',
            'is_active'  => 'nullable|boolean',
        ]);
        $zone->update($request->only(['name','icon','color','antenna_no','description','is_active']));
        return response()->json(['status' => 'updated', 'data' => $zone]);
    }

    /** DELETE /api/retail/shelf/zones/{id} */
    public function destroyZone($id)
    {
        RetailZone::findOrFail($id)->delete();
        return response()->json(['status' => 'deleted']);
    }

    /** POST /api/retail/shelf/locations */
    public function storeLocation(Request $request)
    {
        $request->validate([
            'zone_id'    => 'required|exists:retail_zones,id',
            'name'       => 'required|string|max:150',
            'description'=> 'nullable|string',
        ]);
        $loc = RetailLocation::create([
            'zone_id'     => $request->zone_id,
            'name'        => $request->name,
            'description' => $request->description,
            'sort_order'  => RetailLocation::where('zone_id', $request->zone_id)->max('sort_order') + 1,
        ]);
        return response()->json(['status' => 'created', 'data' => $loc], 201);
    }

    /** DELETE /api/retail/shelf/locations/{id} */
    public function destroyLocation($id)
    {
        RetailLocation::findOrFail($id)->delete();
        return response()->json(['status' => 'deleted']);
    }

    /** POST /api/retail/shelf/assign — Inventory Mode */
    public function assign(Request $request)
    {
        $request->validate([
            'epc_tags'   => 'required|array|min:1',
            'epc_tags.*' => 'required|string',
            'zone_id'    => 'required|exists:retail_zones,id',
            'location_id'=> 'nullable|exists:retail_locations,id',
        ]);
        $updated = 0;
        foreach ($request->epc_tags as $epc) {
            $loc = RetailTagLocation::where('epc_tag', $epc)->first();
            if ($loc) {
                $loc->update([
                    'zone_id'     => $request->zone_id,
                    'location_id' => $request->location_id,
                    'last_seen_at'=> now(),
                    'updated_by'  => 'manual',
                    'mode'        => 'manual',
                ]);
                $updated++;
            }
        }
        return response()->json(['status' => 'ok', 'updated' => $updated]);
    }

    /** POST /api/retail/shelf/sync — RFID Mode */
    public function sync()
    {
        $logs = RfidLog::whereNotNull('json_body')->orderBy('created_at','desc')->limit(50)->get();
        $seen = [];
        $updated = 0;
        $unknown = 0;

        foreach ($logs as $log) {
            $entries = is_array($log->json_body) ? $log->json_body : [];
            foreach ($entries as $entry) {
                $epc     = strtolower(trim($entry['data']['idHex'] ?? ''));
                $antenna = (int)($entry['data']['antenna']          ?? 1);
                $ts      = $entry['timestamp']                       ?? null;
                if (!$epc || isset($seen[$epc])) continue;
                $seen[$epc] = ['antenna' => $antenna, 'timestamp' => $ts];
            }
        }

        DB::beginTransaction();
        try {
            foreach ($seen as $epc => $data) {
                $loc = RetailTagLocation::where('epc_tag', $epc)->first();
                if (!$loc) { $unknown++; continue; }
                $zone = RetailZone::findByAntenna($data['antenna']);
                $loc->update([
                    'zone_id'     => $zone?->id,
                    'location_id' => null,
                    'antenna_no'  => $data['antenna'],
                    'last_seen_at'=> $data['timestamp'] ? Carbon::parse($data['timestamp'])->setTimezone('Asia/Manila') : now(),
                    'updated_by'  => 'rfid_scan',
                    'mode'        => 'rfid',
                ]);
                $updated++;
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Sync failed: ' . $e->getMessage()], 500);
        }

        return response()->json([
            'status'       => 'ok',
            'epcs_seen'    => count($seen),
            'updated'      => $updated,
            'unknown_epcs' => $unknown,
            'message'      => "{$updated} tag(s) updated from RFID reader.",
        ]);
    }
}