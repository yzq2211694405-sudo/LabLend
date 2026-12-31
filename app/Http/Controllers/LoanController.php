<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    public function index(Request $request)
    {
        if (! $request->user()) {
            return response()->json([
                'message' => 'Unauthenticated',
            ], 401);
        }

        $loans = EquipmentLoan::where('user_id', $request->user()->id)
            ->with('items.equipment:id,category_id,name,asset_tag,status')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'loans' => $loans,
        ]);
    }

    public function store(Request $request)
    {
        if (! $request->user()) {
            return response()->json([
                'message' => 'Unauthenticated',
            ], 401);
        }

        $data = $request->validate([
            'start_at' => 'required|date|after:now',
            'end_at' => 'required|date|after:start_at',
            'purpose' => 'required|string|max:255',
            'equipment_ids' => 'required|array|min:1',
            'equipment_ids.*' => 'required|integer|distinct|exists:equipment,id',
        ]);

        $data['start_at'] = $request->date('start_at')->utc();
        $data['end_at'] = $request->date('end_at')->utc();

        return DB::transaction(function () use ($data, $request) {

            $equipmentIds = collect($data['equipment_ids'])
                ->sort()
                ->values()
                ->all();

            // 1. Lock selected equipment
            $equipment = Equipment::whereIn('id', $equipmentIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // 2. Check active status and soft deletes
            if (
                $equipment->count() !== count($equipmentIds) ||
                $equipment->contains(fn ($item) => $item->status !== 'active') ||
                Equipment::whereKey($equipmentIds)->withoutOverdueCheckout()->count() !== count($equipmentIds)
            ) {
                return response()->json([
                    'message' => 'Some equipment is not available',
                ], 409);
            }

            // 3. Check approved overlapping loans
            $conflict = EquipmentLoan::where('status', 'approved')
                ->where('start_at', '<', $data['end_at'])
                ->where('end_at', '>', $data['start_at'])
                ->whereHas('items', function ($query) use ($equipmentIds) {
                    $query->whereIn('equipment_id', $equipmentIds);
                })
                ->exists();

            if ($conflict) {
                return response()->json([
                    'message' => 'Equipment is already booked for this period',
                ], 409);
            }

            // 4. Create pending equipment loan
            $loan = $request->user()
                ->equipmentLoans()
                ->create([
                    'start_at' => $data['start_at'],
                    'end_at' => $data['end_at'],
                    'purpose' => $data['purpose'],
                ]);

            // 5. Attach equipment
            $loan->equipment()->attach($equipmentIds);

            return response()->json([
                'message' => 'Equipment loan submitted successfully',
                'loan' => $loan->load('items'),
            ], 201);
        });
    }
}
