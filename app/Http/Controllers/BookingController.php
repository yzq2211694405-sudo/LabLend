<?php

namespace App\Http\Controllers;

use App\Models\Lab;
use App\Models\LabBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function store(Request $request)
    {
        // 1. Check authentication
        if (! $request->user()) {
            return response()->json([
                'message' => 'Please login first',
            ], 401);
        }

        // 2. Validate input
        $data = $request->validate([
            'lab_id' => 'required|integer|exists:labs,id',
            'start_at' => 'required|date|after:now',
            'end_at' => 'required|date|after:start_at',
            'purpose' => 'required|string|max:255',
        ]);

        // 3. Check availability and save booking
        $data['start_at'] = $request->date('start_at')->utc();
        $data['end_at'] = $request->date('end_at')->utc();

        return DB::transaction(function () use ($data, $request) {

            $lab = Lab::where('id', $data['lab_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lab->acceptsBooking($data['start_at'], $data['end_at'])) {
                return response()->json([
                    'message' => 'The lab is disabled or the requested time is outside its opening hours.',
                ], 409);
            }

            // Check overlapping approved bookings
            $conflict = LabBooking::where('lab_id', $lab->id)
                ->where('status', 'approved')
                ->where('start_at', '<', $data['end_at'])
                ->where('end_at', '>', $data['start_at'])
                ->exists();

            if ($conflict) {
                return response()->json([
                    'message' => 'Lab is already booked for this time',
                ], 409);
            }

            // 4. Create booking for current user
            $booking = $request->user()
                ->labBookings()
                ->create($data);

            // 5. Return successful response
            return response()->json([
                'message' => 'Booking submitted successfully',
                'booking' => $booking,
            ], 201);
        });
    }
}
