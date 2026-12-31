<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ResourceController;
use App\Models\Lab;
use App\Models\LabBooking;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

// Wajib login sebelum bisa melihat dashboard
Route::get('/', function () {
    return view('dashboard', [
        'labs' => Lab::where('is_active', true)->orderBy('name')
            ->get(['id', 'name', 'opening_time', 'closing_time']),
    ]);
})->middleware('auth')->name('home');

Route::middleware(['auth', 'can:manage-resources'])->prefix('admin/resources')->name('resources.')
    ->controller(ResourceController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('labs', 'saveLab')->name('labs.store');
        Route::put('labs/{lab}', 'saveLab')->name('labs.update');
        Route::post('categories', 'saveCategory')->name('categories.store');
        Route::put('categories/{category}', 'saveCategory')->name('categories.update');
        Route::delete('categories/{category}', 'deleteCategory')->name('categories.destroy');
        Route::post('equipment', 'saveEquipment')->name('equipment.store');
        Route::put('equipment/{equipment}', 'saveEquipment')->name('equipment.update');
    });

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
        Route::get('maintenance', 'index')->name('maintenance.index');
        Route::post('items/{item}/checkout', 'checkout')->name('items.checkout');
        Route::post('items/{item}/return', 'recordReturn')->name('items.return');
        Route::post('equipment/{equipment}/repairs', 'store')->name('repairs.store');
        Route::post('equipment/{equipment}/clear-hold', 'clearHold')->name('equipment.clear-hold');
        Route::post('repairs/{repair}/start', 'start')->name('repairs.start');
        Route::post('repairs/{repair}/inspect', 'inspect')->name('repairs.inspect');
    });

Route::middleware('can:manage-maintenance')
    ->prefix('admin')
    ->controller(ApprovalController::class)
    ->group(function (): void {
        Route::post('loans/{loan}/approve', 'approveLoan')->name('loans.approve');
        Route::post('loans/{loan}/reject', 'rejectLoan')->name('loans.reject');
    });

Route::middleware('can:manage-approvals')
    ->prefix('admin')
    ->controller(ApprovalController::class)
    ->group(function (): void {
        Route::get('approvals', 'index')->name('approvals.index');
        Route::post('bookings/{booking}/approve', 'approveBooking')->name('bookings.approve');
        Route::post('bookings/{booking}/reject', 'rejectBooking')->name('bookings.reject');
    });

Route::middleware('auth')->get('/bookings', function (Request $request) {
    $bookings = LabBooking::with('lab:id,name,building')
        ->where('user_id', $request->user()->id)
        ->orderByDesc('created_at')
        ->get();

    return response()->json([
        'bookings' => $bookings,
    ]);
})->name('bookings.index');

Route::middleware('auth')->get('/bookings/slots', function (Request $request) {
    $query = LabBooking::query()
        ->whereIn('status', ['approved', 'pending']);

    if ($request->filled('lab_id')) {
        $query->where('lab_id', $request->query('lab_id'));
    }

    $slots = $query->get(['lab_id', 'start_at', 'end_at', 'status'])
        ->map(function ($b) {
            return [
                'lab_id' => $b->lab_id,
                'start_at' => $b->start_at instanceof CarbonInterface
                    ? $b->start_at->toISOString()
                    : Carbon::parse($b->start_at, 'UTC')->toISOString(),
                'end_at' => $b->end_at instanceof CarbonInterface
                    ? $b->end_at->toISOString()
                    : Carbon::parse($b->end_at, 'UTC')->toISOString(),
                'status' => $b->status,
            ];
        })
        ->values();

    return response()->json([
        'booked_slots' => $slots,
    ]);
})->name('bookings.slots');
