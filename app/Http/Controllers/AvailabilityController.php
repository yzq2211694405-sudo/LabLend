<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipment;

class AvailabilityController extends Controller
{
    public function equipment(Request $request)
    {
        $data = $request->validate([
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
        ]);

        $equipment = Equipment::where('status', 'active')
            ->whereDoesntHave('loans', function ($query) use ($data) {
                $query->where('status', 'approved')
                    ->where('start_at', '<', $data['end_at'])
                    ->where('end_at', '>', $data['start_at']);
            })
            ->get();

        return response()->json([
            'available_equipment' => $equipment
        ]);
    }
}