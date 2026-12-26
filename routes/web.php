<?php

use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\ApprovalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/availability', [AvailabilityController::class, 'equipment']);
Route::post('/bookings', [BookingController::class, 'store']);
Route::get('/loans', [LoanController::class, 'index']);
Route::post('/loans', [LoanController::class, 'store']);

Route::middleware('can:manage-maintenance')->prefix('admin')->controller(MaintenanceController::class)->group(function (): void {
    Route::post('items/{item}/return', 'recordReturn')->name('items.return');
    Route::post('equipment/{equipment}/repairs', 'store')->name('repairs.store');
    Route::post('equipment/{equipment}/clear-hold', 'clearHold')->name('equipment.clear-hold');
    Route::post('repairs/{repair}/start', 'start')->name('repairs.start');
    Route::post('repairs/{repair}/inspect', 'inspect')->name('repairs.inspect');
});

Route::middleware('can:manage-approvals')
    ->prefix('admin')
    ->controller(ApprovalController::class)
    ->group(function (): void {

        Route::post('bookings/{booking}/approve', 'approveBooking');
        Route::post('bookings/{booking}/reject', 'rejectBooking');

        Route::post('loans/{loan}/approve', 'approveLoan');
        Route::post('loans/{loan}/reject', 'rejectLoan');

    });