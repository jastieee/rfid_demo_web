<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RfidLogController;
use App\Http\Controllers\AntennaPortController;
use App\Http\Controllers\RetailItemController;
use App\Http\Controllers\RetailScanController;
use App\Http\Controllers\RetailCheckoutController;
use App\Http\Controllers\PromoCodeController;
use App\Http\Controllers\RetailTagController;
use App\Http\Controllers\RetailShelfController;
use App\Http\Controllers\Gs1Controller;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StoreReceivingController;
use App\Http\Controllers\TagLocationController;


// ── Auth (no token needed) ────────────────────────────
Route::post('/login',  [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::get('/me',      [AuthController::class, 'me']);

// ── RFID ─────────────────────────────────────────────
Route::prefix('rfid')->group(function () {
    Route::post('/logs',   [RfidLogController::class, 'store']);
    Route::get('/logs',    [RfidLogController::class, 'index']);
    Route::get('/tags',    [RfidLogController::class, 'getTags']);
    Route::get('/cleanup', [RfidLogController::class, 'cleanup']);
});

// ── Antenna Ports ─────────────────────────────────────
Route::prefix('antenna-ports')->group(function () {
    Route::get('/',                [AntennaPortController::class, 'index']);
    Route::post('/',               [AntennaPortController::class, 'store']);
    Route::post('/{antenna_no}',   [AntennaPortController::class, 'update']);
    Route::get('/{antenna_no}',    [AntennaPortController::class, 'show']);
    Route::delete('/{antenna_no}', [AntennaPortController::class, 'destroy']);
});

// ── Retail ────────────────────────────────────────────
Route::prefix('retail')->group(function () {

    // ── Product Catalogue (formerly Item Registry) ────
    Route::get('items',                  [RetailItemController::class, 'index']);
    Route::post('items',                 [RetailItemController::class, 'store']);
    Route::post('items/import',          [RetailItemController::class, 'import']);        // Excel/CSV import
    Route::get('items/categories',       [RetailItemController::class, 'categories']);
    Route::get('items/brands',           [RetailItemController::class, 'brands']);        // brand list
    Route::get('items/{id}',             [RetailItemController::class, 'show']);
    Route::put('items/{id}',             [RetailItemController::class, 'update']);
    Route::delete('items/{id}',          [RetailItemController::class, 'destroy']);
    Route::get('items/epc/{epc}',        [RetailItemController::class, 'findByEpc']);

    // ── EPC Tags (formerly Receive) ───────────────────
    Route::get('tags',               [RetailTagController::class, 'index']);
    Route::post('tags',              [RetailTagController::class, 'store']);
    Route::delete('tags/{id}',       [RetailTagController::class, 'destroy']);

    // ── Scans ─────────────────────────────────────────
    Route::get('scans',              [RetailScanController::class, 'index']);
    Route::post('scans',             [RetailScanController::class, 'store']);
    Route::post('scans/reset',       [RetailScanController::class, 'reset']);
    Route::get('scans/summary',      [RetailScanController::class, 'summary']);

    // ── GS1 Encoding / Decoding ───────────────────────
    Route::post('gs1/encode', [Gs1Controller::class, 'encode']);
    Route::post('gs1/decode', [Gs1Controller::class, 'decode']);
    Route::post('items/{id}/commission', [Gs1Controller::class, 'commission']);

    // ── Shelf Management ──────────────────────────────
    Route::get('shelf',          [RetailShelfController::class, 'index']);
    Route::post('shelf/assign',  [RetailShelfController::class, 'assign']);
    Route::post('shelf/sync',    [RetailShelfController::class, 'sync']);
    Route::get('shelf/zones',    [RetailShelfController::class, 'zones']);

    // ── Checkout & Transactions ───────────────────────
    Route::post('checkout',          [RetailCheckoutController::class, 'checkout']);
    Route::get('transactions',       [RetailCheckoutController::class, 'index']);
    Route::get('transactions/{id}',  [RetailCheckoutController::class, 'show']);

    // ── Promo Codes ───────────────────────────────────
    Route::post('promo/validate',    [PromoCodeController::class, 'validate']);
    Route::get('promo',              [PromoCodeController::class, 'index']);
    Route::post('promo',             [PromoCodeController::class, 'store']);
    Route::patch('promo/{id}',       [PromoCodeController::class, 'update']);
    Route::delete('promo/{id}',      [PromoCodeController::class, 'destroy']);

    Route::get('transactions/tags',  [RetailCheckoutController::class, 'tagsBySku']);

    // ── Store Receiving ───────────────────────────────
    Route::post('retail/receiving/bin', [StoreReceivingController::class, 'lookupBin']);

    // Step 2: After RFID scan, confirm what was actually received
    Route::post('retail/receiving/confirm', [StoreReceivingController::class, 'confirmReceiving']);

    // List bins waiting to be received at store
    Route::get('retail/receiving/bins', [StoreReceivingController::class, 'listPendingBins']);

    // Reconciliation report for a completed bin
    Route::get('retail/receiving/bins/{bin_id}/report', [StoreReceivingController::class, 'binReport']);

    // ── Tag Location Management ────────────────────────
    // Get all tag locations (supports ?zone=stockroom or ?sku=SKU-001)
    Route::get('retail/tags/locations', [TagLocationController::class, 'index']);

    // Move single tag to a new zone
    Route::put('retail/tags/{epc}/location', [TagLocationController::class, 'update']);

    // Bulk update tag locations from RFID sweep
    Route::post('retail/tags/locations/bulk', [TagLocationController::class, 'bulkUpdate']);

    Route::post('receiving/bins/create', [StoreReceivingController::class, 'createBin']);

    // Mark a bin as shipped (warehouse → store)
    Route::post('receiving/bins/{bin_id}/ship', [StoreReceivingController::class, 'shipBin']);
});


// ── Health Check ──────────────────────────────────────
Route::get('/health', function () {
    return response()->json([
        'status'    => 'ok',
        'app'       => config('app.name'),
        'version'   => '1.0.0',
        'timestamp' => now()->toDateTimeString(),
    ]);
});
