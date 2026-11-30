<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleTypeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('vehicles.index');
});

Route::resource('vehicle-types', VehicleTypeController::class)->except(['show']);
Route::resource('vehicles', VehicleController::class);
Route::patch('/vehicles/{vehicle}/perawatan', [VehicleController::class, 'toggleMaintenance'])->name('vehicles.maintenance');

Route::resource('customers', CustomerController::class);
