<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MaintenanceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/availability', [AvailabilityController::class, 'equipment'])->name('availability.equipment');
Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
Route::post('/loans', [LoanController::class, 'store'])->name('loans.store');

Route::middleware('can:manage-maintenance')
    ->prefix('admin')
    ->controller(MaintenanceController::class)
    ->group(function (): void {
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
        Route::post('bookings/{booking}/approve', 'approveBooking')->name('bookings.approve');
        Route::post('bookings/{booking}/reject', 'rejectBooking')->name('bookings.reject');
        Route::post('loans/{loan}/approve', 'approveLoan')->name('loans.approve');
        Route::post('loans/{loan}/reject', 'rejectLoan')->name('loans.reject');
    });