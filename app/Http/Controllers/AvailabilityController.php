<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    private function baseName(string $name): string
    {
        $trimmed = trim($name);
        $stripped = preg_replace('/\s+#?\d{1,2}$/', '', $trimmed);

        return ($stripped !== null && $stripped !== '') ? $stripped : $trimmed;
    }

    public function equipment(Request $request)
    {
        $data = $request->validate([
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
        ]);

        $activeEquipment = Equipment::with('category:id,name')
            ->where('status', 'active')
            ->withoutOverdueCheckout()
            ->withExists([
                'loans as is_booked_in_window' => function ($query) use ($data) {
                    $query->where('equipment_loans.status', 'approved')
                        ->where('equipment_loans.start_at', '<', $data['end_at'])
                        ->where('equipment_loans.end_at', '>', $data['start_at']);
                },
            ])
            ->orderBy('name')
            ->orderBy('asset_tag')
            ->get();

        $availableEquipment = $activeEquipment
            ->filter(fn (Equipment $item) => ! $item->is_booked_in_window)
            ->values();

        $equipmentGroups = $activeEquipment
            ->groupBy(function (Equipment $item) {
                $base = $this->baseName($item->name);

                return ($item->category_id ?? 0).'::'.mb_strtolower($base);
            })
            ->map(function ($units, $groupKey) {
                $first = $units->first();
                $displayName = $this->baseName($first->name);
                $freeUnits = $units
                    ->filter(fn (Equipment $item) => ! $item->is_booked_in_window)
                    ->values();

                return [
                    'group_key' => $groupKey,
                    'name' => $displayName,
                    'category_id' => $first->category_id,
                    'category' => $first->category,
                    'total_count' => $units->count(),
                    'available_count' => $freeUnits->count(),
                    'available_equipment_ids' => $freeUnits->pluck('id')->values()->all(),
                    'asset_tags' => $units->pluck('asset_tag')->values()->all(),
                    'is_full' => $freeUnits->isEmpty(),
                ];
            })
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return response()->json([
            'available_equipment' => $availableEquipment,
            'equipment_groups' => $equipmentGroups,
        ]);
    }
}
