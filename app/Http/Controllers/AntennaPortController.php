<?php

namespace App\Http\Controllers;

use App\Models\AntennaPort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AntennaPortController extends Controller
{
    /**
     * Get all antenna ports
     */
    public function index()
    {
        $ports = AntennaPort::orderBy('antenna_no')->get();
        
        return response()->json($ports);
    }

    /**
     * Store or update antenna port
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'antenna' => 'required|integer|min:1',
            'name' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $port = AntennaPort::updateOrCreate(
            ['antenna_no' => $request->antenna],
            ['port_name' => $request->name]
        );

        return response()->json([
            'status' => 'saved',
            'message' => 'Antenna port saved successfully',
            'data' => $port,
        ]);
    }

    /**
     * Get specific antenna port
     */
    public function show($antennaNo)
    {
        $port = AntennaPort::where('antenna_no', $antennaNo)->first();

        if (!$port) {
            return response()->json([
                'status' => 'error',
                'message' => 'Antenna port not found',
            ], 404);
        }

        return response()->json($port);
    }

    /**
     * Update antenna port
     */
    public function update(Request $request, $antennaNo)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $port = AntennaPort::where('antenna_no', $antennaNo)->first();

        if (!$port) {
            return response()->json([
                'status' => 'error',
                'message' => 'Antenna port not found',
            ], 404);
        }

        $port->port_name = $request->name;
        $port->save();

        return response()->json([
            'status' => 'updated',
            'message' => 'Antenna port updated successfully',
            'data' => $port,
        ]);
    }

    /**
     * Delete antenna port
     */
    public function destroy($antennaNo)
    {
        $deleted = AntennaPort::where('antenna_no', $antennaNo)->delete();

        if ($deleted) {
            return response()->json([
                'status' => 'deleted',
                'message' => 'Antenna port deleted successfully',
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Antenna port not found',
        ], 404);
    }
}