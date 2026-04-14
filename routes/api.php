<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RfidLogController;
use App\Http\Controllers\AntennaPortController;
use App\Http\Controllers\RetailItemController;
use App\Http\Controllers\RetailScanController;
use App\Http\Controllers\RetailCheckoutController;
use App\Http\Controllers\PromoCodeController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleLogController;
use App\Http\Controllers\RetailTagController;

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


Route::prefix('retail')->group(function () {

    // ── Items ─────────────────────────────────────────
    Route::get('items',                 [RetailItemController::class, 'index']);
    Route::post('items',                [RetailItemController::class, 'store']);
    Route::get('items/categories',      [RetailItemController::class, 'categories']);
    Route::get('items/{id}',            [RetailItemController::class, 'show']);
    Route::put('items/{id}',            [RetailItemController::class, 'update']);
    Route::delete('items/{id}',         [RetailItemController::class, 'destroy']);
    Route::get('items/epc/{epc}',       [RetailItemController::class, 'findByEpc']);

    // ── Tags (EPC registration) ────────────────────────
    Route::get('tags',                  [RetailTagController::class, 'index']);
    Route::post('tags',                 [RetailTagController::class, 'store']);
    Route::delete('tags/{id}',          [RetailTagController::class, 'destroy']);

    // ── Scans ──────────────────────────────────────────
    Route::get('scans',                 [RetailScanController::class, 'index']);
    Route::post('scans',                [RetailScanController::class, 'store']);
    Route::post('scans/reset',          [RetailScanController::class, 'reset']);
    Route::get('scans/summary',         [RetailScanController::class, 'summary']);

    // ── Checkout & Transactions ────────────────────────
    Route::post('checkout',             [RetailCheckoutController::class, 'checkout']);
    Route::get('transactions',          [RetailCheckoutController::class, 'index']);
    Route::get('transactions/{id}',     [RetailCheckoutController::class, 'show']);

    // ── Promo Codes ────────────────────────────────────
    Route::post('promo/validate',       [PromoCodeController::class, 'validate']);
    Route::get('promo',                 [PromoCodeController::class, 'index']);
    Route::post('promo',                [PromoCodeController::class, 'store']);
    Route::patch('promo/{id}',          [PromoCodeController::class, 'update']);
    Route::delete('promo/{id}',         [PromoCodeController::class, 'destroy']);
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