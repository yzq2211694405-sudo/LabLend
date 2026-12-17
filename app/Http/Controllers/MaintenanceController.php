<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentLoanItem;
use App\Models\MaintenanceRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MaintenanceController extends Controller
{
    public function recordReturn(Request $request, EquipmentLoanItem $item): JsonResponse
    {
        $data = $request->validate(['condition_on_return' => 'required|string|max:255', 'suspected_fault' => 'required|boolean']);

        return DB::transaction(function () use ($item, $data): JsonResponse {
            $device = Equipment::withTrashed()->lockForUpdate()->findOrFail($item->equipment_id);
            $line = $device->loanItems()->lockForUpdate()->findOrFail($item->id);
            abort_if(! $line->checked_out_at || $line->checked_out_at->isFuture() || $line->returned_at, 409, 'Item is not checked out.');
            $line->update(['returned_at' => now(), 'condition_on_return' => $data['condition_on_return']]);
            if ($data['suspected_fault'] && $device->status === 'active' && ! $device->trashed()) {
                $device->status = 'maintenance';
                $device->save();
            }

            return response()->json($line);
        });
    }

    private function hasFault(Equipment $device): bool
    {
        return $device->maintenanceRecords()->where('status', '!=', 'resolved')->exists();
    }

    public function store(Request $request, Equipment $equipment): JsonResponse
    {
        $data = $request->validate(['description' => 'required|string|max:2000']);

        return DB::transaction(function () use ($equipment, $data, $request): JsonResponse {
            $device = Equipment::lockForUpdate()->findOrFail($equipment->id);
            abort_if($device->status === 'retired' || $this->hasFault($device), 409, 'Retired device or existing ticket.');
            abort_if($device->loanItems()->whereNotNull('checked_out_at')->whereNull('returned_at')->exists(), 409, 'Record the return first.');
            $repair = new MaintenanceRecord($data);
            $repair->reporter()->associate($request->user());
            $repair->reported_at = now();
            $repair->status = 'open';
            $device->maintenanceRecords()->save($repair);
            $device->status = 'maintenance';
            $device->save();

            return response()->json($repair, 201);
        });
    }

    public function clearHold(Equipment $equipment): JsonResponse
    {
        return DB::transaction(function () use ($equipment): JsonResponse {
            $device = Equipment::lockForUpdate()->findOrFail($equipment->id);
            abort_if($device->status !== 'maintenance' || $this->hasFault($device), 409, 'Only an inspection hold without an open ticket can be released.');
            $device->status = 'active';
            $device->save();

            return response()->json($device);
        });
    }

    public function start(MaintenanceRecord $repair): JsonResponse
    {
        return DB::transaction(function () use ($repair): JsonResponse {
            $ticket = MaintenanceRecord::lockForUpdate()->findOrFail($repair->id);
            abort_unless($ticket->status === 'open', 409);
            $ticket->status = 'in_progress';
            $ticket->save();

            return response()->json($ticket);
        });
    }

    public function inspect(Request $request, MaintenanceRecord $repair): JsonResponse
    {
        $data = $request->validate(['accepted' => 'required|boolean', 'resolution_notes' => 'required|string|max:2000']);

        return DB::transaction(function () use ($repair, $data, $request): JsonResponse {
            $device = Equipment::withTrashed()->lockForUpdate()->findOrFail($repair->equipment_id);
            $ticket = $device->maintenanceRecords()->lockForUpdate()->findOrFail($repair->id);
            abort_unless($ticket->status === 'in_progress', 409);
            $ticket->resolution_notes = $data['resolution_notes'];
            if ($data['accepted']) {
                $ticket->resolver()->associate($request->user());
                $ticket->resolved_at = now();
                $ticket->status = 'resolved';
            }
            $ticket->save();
            if ($data['accepted'] && $device->status === 'maintenance' && ! $device->trashed() && ! $this->hasFault($device)) {
                $device->status = 'active';
                $device->save();
            }

            return response()->json($ticket);
        });
    }
}
