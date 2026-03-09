<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RfidLogController;
use App\Http\Controllers\AntennaPortController;

Route::prefix('rfid')->group(function () {
    Route::post('/logs', [RfidLogController::class, 'store']);
    Route::get('/logs', [RfidLogController::class, 'index']);
    Route::get('/tags', [RfidLogController::class, 'getTags']);
    Route::get('/cleanup', [RfidLogController::class, 'cleanup']);
});

Route::prefix('antenna-ports')->group(function () {
    Route::get('/', [AntennaPortController::class, 'index']);
    Route::post('/', [AntennaPortController::class, 'store']);
    Route::post('/{antenna_no}', [AntennaPortController::class, 'update']);
    Route::get('/{antenna_no}', [AntennaPortController::class, 'show']);
    Route::delete('/{antenna_no}', [AntennaPortController::class, 'destroy']);
});

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'version' => '1.0.0',
        'timestamp' => now()->toDateTimeString(),
    ]);
});