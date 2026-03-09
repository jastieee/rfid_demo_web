<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class VehicleController extends Controller
{
    public function index()
    {
        $vehicles = Vehicle::orderBy('plate_number')->get()->map(function ($v) {
            $last = VehicleLog::where('vehicle_id', $v->id)
                ->orderBy('logged_at', 'desc')
                ->first();
            return array_merge($v->toArray(), [
                'is_inside'      => $last && $last->direction === 'in',
                'last_direction' => $last?->direction,
                'last_seen'      => $last?->logged_at,
            ]);
        });

        return response()->json($vehicles);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'epc_tag'      => 'required|string|max:100|unique:vehicles,epc_tag',
            'plate_number' => 'required|string|max:20|unique:vehicles,plate_number',
            'vehicle_name' => 'nullable|string|max:150',
            'vehicle_type' => 'required|in:Car,Truck,Motorcycle,Van,Bus,Other',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        $vehicle = Vehicle::create($request->only(['epc_tag', 'plate_number', 'vehicle_name', 'vehicle_type']));

        return response()->json(['status' => 'created', 'data' => $vehicle], 201);
    }

    public function show($id)
    {
        return response()->json(Vehicle::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $vehicle = Vehicle::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'epc_tag'      => 'sometimes|string|max:100|unique:vehicles,epc_tag,' . $id,
            'plate_number' => 'sometimes|string|max:20|unique:vehicles,plate_number,' . $id,
            'vehicle_name' => 'nullable|string|max:150',
            'vehicle_type' => 'sometimes|in:Car,Truck,Motorcycle,Van,Bus,Other',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        $vehicle->update($request->only(['epc_tag', 'plate_number', 'vehicle_name', 'vehicle_type']));

        return response()->json(['status' => 'updated', 'data' => $vehicle]);
    }

    public function destroy($id)
    {
        Vehicle::findOrFail($id)->delete();
        return response()->json(['status' => 'deleted']);
    }

    public function types()
    {
        return response()->json(Vehicle::$types);
    }
}