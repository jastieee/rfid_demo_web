<?php

use Illuminate\Support\Facades\Route;
use App\Models\AntennaPort;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    $hasConfig = AntennaPort::count() > 0;
    return $hasConfig ? redirect('/dashboard') : redirect('/setup');
});

Route::get('/setup', function () {
    return view('first-run');
});

Route::get('/dashboard', function () {
    $hasConfig = AntennaPort::count() > 0;
    if (!$hasConfig) return redirect('/setup');
    return view('dashboard');
});

Route::get('/monitor/basic', function () {
    $hasConfig = AntennaPort::count() > 0;
    if (!$hasConfig) return redirect('/setup');
    return view('basic-reading');
});

Route::get('/monitor/retail/pos', function () {
    return view('retail-pos');
});

Route::get('/monitor/retail', function () {
    $hasConfig = AntennaPort::count() > 0;
    if (!$hasConfig) return redirect('/setup');
    return view('retail-reading');
});

Route::get('/monitor/vehicle', function () {
    $hasConfig = AntennaPort::count() > 0;
    if (!$hasConfig) return redirect('/setup');
    return view('vehicle-entry');
});

// Route::get('/monitor/retail/pos', function () {
//     return view('retail-pos');
// });
 
