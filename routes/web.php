<?php

use Illuminate\Support\Facades\Route;
use App\Models\AntennaPort;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// ── ROOT ──────────────────────────────────────────────
Route::get('/', function () {
    $hasConfig = AntennaPort::count() > 0;
    return $hasConfig ? redirect('/dashboard') : redirect('/setup');
});

// ── FIRST RUN SETUP ───────────────────────────────────
Route::get('/setup', function () {
    return view('first-run');
});

// ── MAIN DASHBOARD ────────────────────────────────────
Route::get('/dashboard', function () {
    if (!AntennaPort::count()) return redirect('/setup');
    return view('dashboard');
});

// ── BASIC RFID MONITOR ────────────────────────────────
Route::get('/monitor/basic', function () {
    if (!AntennaPort::count()) return redirect('/setup');
    return view('basic-reading');
});

// ── OLD VEHICLE URL REDIRECTS ─────────────────────────
Route::get('/monitor/vehicle',   function () { return redirect('/attendance/vehicles'); });
Route::get('/vehicle',           function () { return redirect('/attendance/vehicles'); });
Route::get('/vehicle/registry',  function () { return redirect('/attendance/vehicles/registry'); });
Route::get('/vehicle/scanning',  function () { return redirect('/attendance/vehicles/scanning'); });
Route::get('/vehicle/logs',      function () { return redirect('/attendance/vehicles/logs'); });
Route::get('/vehicle/threshold', function () { return redirect('/attendance/vehicles/threshold'); });

// ── ATTENDANCE HUB ────────────────────────────────────
Route::get('/attendance', function () { return view('attendance-hub'); });

// ── PEOPLE ATTENDANCE ─────────────────────────────────
Route::get('/attendance/people',          function () { return view('attendance-people-hub'); });
Route::get('/attendance/people/registry', function () { return view('people-registry'); });
Route::get('/attendance/people/scanning', function () { return view('people-scanning'); });
Route::get('/attendance/people/logs',     function () { return view('people-logs'); });

// ── VEHICLE ATTENDANCE ────────────────────────────────
Route::get('/attendance/vehicles',           function () { return view('attendance-vehicle-hub'); });
Route::get('/attendance/vehicles/registry',  function () { return view('vehicle-registry'); });
Route::get('/attendance/vehicles/scanning',  function () { return view('vehicle-scanning'); });
Route::get('/attendance/vehicles/logs',      function () { return view('vehicle-logs'); });
Route::get('/attendance/vehicles/threshold', function () { return view('vehicle-threshold'); });

// ── RETAIL HUB ────────────────────────────────────────
Route::get('/retail', function () { return view('retail-hub'); });

// Product Catalogue (was: Item Registry at /retail/items)
Route::get('/retail/catalogue', function () { return view('retail-catalogue'); });

// Keep old URL working as redirect so existing bookmarks don't break
Route::get('/retail/items', function () { return redirect('/retail/catalogue'); });

// EPC Tag Registration (was: Receive Items at /retail/receive)
Route::get('/retail/epc-registration', function () { return view('retail-epc-registration'); });

// Keep old URL working as redirect
Route::get('/retail/receive', function () { return redirect('/retail/epc-registration'); });

// POS
Route::get('/retail/pos', function () { return view('retail-pos'); });

// Shelf & Returns (stubs — views to be built)
Route::get('/retail/shelf', function () { return view('retail-shelf'); });
Route::get('/retail/returns', function () { return view('retail-returns'); });

Route::post('gs1/encode', [Gs1Controller::class, 'encode']);   // preview / manual
Route::post('gs1/decode', [Gs1Controller::class, 'decode']);   // scan resolution

    // Commission tag(s) for a catalogue item (auto or manual serial)
Route::post('items/{id}/commission', [Gs1Controller::class, 'commission']);