<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\Lab;
use App\Models\LabBooking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApprovalController extends Controller
{
    public function index(): JsonResponse
    {
        $pendingBookings = LabBooking::with([
            'user:id,name,email,matric_staff_no',
            'lab:id,name,building',
        ])
            ->where('status', 'pending')
            ->orderBy('start_at')
            ->get();

        $pendingLoans = EquipmentLoan::with([
            'user:id,name,email,matric_staff_no',
            'items.equipment:id,category_id,name,asset_tag,status',
        ])
            ->where('status', 'pending')
            ->orderBy('start_at')
            ->get();

        return response()->json([
            'pending_bookings' => $pendingBookings,
            'pending_loans' => $pendingLoans,
        ]);
    }

    // Approve Lab Booking
    public function approveBooking(Request $request, LabBooking $booking)
    {
        return DB::transaction(function () use ($request, $booking) {

            $lab = Lab::whereKey($booking->lab_id)
                ->lockForUpdate()
                ->firstOrFail();

            $booking = LabBooking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->status !== 'pending') {
                return response()->json([
                    'message' => 'Booking is not pending',
                ], 409);
            }

            if (! $lab->acceptsBooking($booking->start_at, $booking->end_at)) {
                return response()->json([
                    'message' => 'The lab is disabled or the requested time is outside its opening hours.',
                ], 409);
            }

            $conflict = LabBooking::where('lab_id', $booking->lab_id)
                ->where('status', 'approved')
                ->where('start_at', '<', $booking->end_at)
                ->where('end_at', '>', $booking->start_at)
                ->exists();

            if ($conflict) {
                return response()->json([
                    'message' => 'Lab is already booked for this period',
                ], 409);
            }

            $booking->status = 'approved';
            $booking->approved_by = $request->user()->id;
            $booking->decided_at = now();
            $booking->save();

            return response()->json([
                'message' => 'Lab booking approved successfully',
                'booking' => $booking,
            ]);
        });
    }

    // Reject Lab Booking
    public function rejectBooking(Request $request, LabBooking $booking)
    {
        return DB::transaction(function () use ($request, $booking) {

            $booking = LabBooking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->status !== 'pending') {
                return response()->json([
                    'message' => 'Booking is not pending',
                ], 409);
            }

            $booking->status = 'rejected';
            $booking->approved_by = $request->user()->id;
            $booking->decided_at = now();
            $booking->save();

            return response()->json([
                'message' => 'Lab booking rejected successfully',
                'booking' => $booking,
            ]);
        });
    }

    // Approve Equipment Loan
    public function approveLoan(Request $request, EquipmentLoan $loan)
    {
        // A snapshot taken before waiting on the equipment locks could miss a competing approval.
        $equipmentIds = $loan->items()->orderBy('equipment_id')->pluck('equipment_id')->all();

        return DB::transaction(function () use ($request, $loan, $equipmentIds) {

            $equipment = Equipment::whereIn('id', $equipmentIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $loan = EquipmentLoan::whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($loan->status !== 'pending') {
                return response()->json([
                    'message' => 'Loan is not pending',
                ], 409);
            }

            if (
                count($equipmentIds) === 0 ||
                $loan->items()->orderBy('equipment_id')->pluck('equipment_id')->all() !== $equipmentIds ||
                $equipment->count() !== count($equipmentIds) ||
                $equipment->contains(fn ($item) => $item->status !== 'active') ||
                Equipment::whereKey($equipmentIds)->withoutOverdueCheckout()->count() !== count($equipmentIds)
            ) {
                return response()->json([
                    'message' => 'Some equipment is not available',
                ], 409);
            }

            $conflict = EquipmentLoan::where('status', 'approved')
                ->where('start_at', '<', $loan->end_at)
                ->where('end_at', '>', $loan->start_at)
                ->whereHas('items', function ($query) use ($equipmentIds) {
                    $query->whereIn('equipment_id', $equipmentIds);
                })
                ->exists();

            if ($conflict) {
                return response()->json([
                    'message' => 'Equipment is already booked for this period',
                ], 409);
            }

            $loan->status = 'approved';
            $loan->approved_by = $request->user()->id;
            $loan->decided_at = now();
            $loan->save();

            return response()->json([
                'message' => 'Equipment loan approved successfully',
                'loan' => $loan->load('items'),
            ]);
        });
    }

    // Reject Equipment Loan
    public function rejectLoan(Request $request, EquipmentLoan $loan)
    {
        return DB::transaction(function () use ($request, $loan) {

            $loan = EquipmentLoan::whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($loan->status !== 'pending') {
                return response()->json([
                    'message' => 'Loan is not pending',
                ], 409);
            }

            $loan->status = 'rejected';
            $loan->approved_by = $request->user()->id;
            $loan->decided_at = now();
            $loan->save();

            return response()->json([
                'message' => 'Equipment loan rejected successfully',
                'loan' => $loan,
            ]);
        });
    }
}
