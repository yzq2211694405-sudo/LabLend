<?php

use App\Http\Controllers\MaintenanceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('can:manage-maintenance')->prefix('admin')->controller(MaintenanceController::class)->group(function (): void {
    Route::post('items/{item}/return', 'recordReturn')->name('items.return');
    Route::post('equipment/{equipment}/repairs', 'store')->name('repairs.store');
    Route::post('equipment/{equipment}/clear-hold', 'clearHold')->name('equipment.clear-hold');
    Route::post('repairs/{repair}/start', 'start')->name('repairs.start');
    Route::post('repairs/{repair}/inspect', 'inspect')->name('repairs.inspect');
});
