<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RfidLogController;
use App\Http\Controllers\AntennaPortController;
use App\Http\Controllers\RetailItemController;
use App\Http\Controllers\RetailScanController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleLogController;

Route::prefix('rfid')->group(function () {
    Route::post('/logs',    [RfidLogController::class, 'store']);
    Route::get('/logs',     [RfidLogController::class, 'index']);
    Route::get('/tags',     [RfidLogController::class, 'getTags']);
    Route::get('/cleanup',  [RfidLogController::class, 'cleanup']);
});

Route::prefix('antenna-ports')->group(function () {
    Route::get('/',              [AntennaPortController::class, 'index']);
    Route::post('/',             [AntennaPortController::class, 'store']);
    Route::post('/{antenna_no}', [AntennaPortController::class, 'update']);
    Route::get('/{antenna_no}',  [AntennaPortController::class, 'show']);
    Route::delete('/{antenna_no}', [AntennaPortController::class, 'destroy']);
});

Route::prefix('retail/items')->group(function () {
    Route::get('/',           [RetailItemController::class, 'index']);
    Route::post('/',          [RetailItemController::class, 'store']);
    Route::get('/categories', [RetailItemController::class, 'categories']);
    Route::get('/epc/{epc}',  [RetailItemController::class, 'findByEpc']);
    Route::get('/{id}',       [RetailItemController::class, 'show']);
    Route::put('/{id}',       [RetailItemController::class, 'update']);
    Route::delete('/{id}',    [RetailItemController::class, 'destroy']);
});

Route::prefix('retail/scans')->group(function () {
    Route::get('/',        [RetailScanController::class, 'index']);
    Route::post('/',       [RetailScanController::class, 'store']);
    Route::post('/reset',  [RetailScanController::class, 'reset']);
    Route::get('/summary', [RetailScanController::class, 'summary']);
});

Route::prefix('vehicles')->group(function () {
    Route::get('/',        [VehicleController::class, 'index']);
    Route::post('/',       [VehicleController::class, 'store']);
    Route::get('/types',   [VehicleController::class, 'types']);
    Route::get('/{id}',    [VehicleController::class, 'show']);
    Route::put('/{id}',    [VehicleController::class, 'update']);
    Route::delete('/{id}', [VehicleController::class, 'destroy']);
});

Route::prefix('vehicle-logs')->group(function () {
    Route::get('/',         [VehicleLogController::class, 'index']);
    Route::get('/inside',   [VehicleLogController::class, 'inside']);
    // Called by Node.js WS server to process a raw EPC tag into an IN/OUT log
    Route::post('/process', [VehicleLogController::class, 'process']);
});

Route::get('/health', function () {
    return response()->json([
        'status'    => 'ok',
        'app'       => config('app.name'),
        'version'   => '1.0.0',
        'timestamp' => now()->toDateTimeString(),
    ]);
});