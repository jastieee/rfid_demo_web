<?php

use Illuminate\Support\Facades\Route;
use App\Models\AntennaPort;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    // Check if antenna ports are configured
    $hasConfig = AntennaPort::count() > 0;
    
    if (!$hasConfig) {
        return redirect('/setup');
    }
    
    return redirect('/dashboard');
});

Route::get('/setup', function () {
    return view('first-run');
});

Route::get('/dashboard', function () {
    // Check if antenna ports are configured
    $hasConfig = AntennaPort::count() > 0;
    
    if (!$hasConfig) {
        return redirect('/setup');
    }
    
    return view('dashboard');
});