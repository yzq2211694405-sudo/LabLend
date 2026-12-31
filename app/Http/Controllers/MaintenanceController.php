<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\MaintenanceRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MaintenanceController extends Controller
{
    public function index(): JsonResponse
    {
        $pendingLoans = EquipmentLoan::with([
            'user:id,name,email,matric_staff_no',
            'items.equipment:id,category_id,name,asset_tag,status',
        ])
            ->where('status', 'pending')
            ->orderBy('start_at')
            ->get();

        $approvedLoanIds = EquipmentLoan::where('status', 'approved')->pluck('id');

        $activeLoanItems = EquipmentLoanItem::with([
            'equipment:id,category_id,name,asset_tag,status',
            'equipment.category:id,name',
        ])
            ->whereIn('loan_id', $approvedLoanIds)
            ->whereNull('returned_at')
            ->orderByRaw('CASE WHEN checked_out_at IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('id')
            ->get();

        $recentlyReturnedItems = EquipmentLoanItem::with([
            'equipment:id,category_id,name,asset_tag,status',
            'equipment.category:id,name',
        ])
            ->whereNotNull('returned_at')
            ->orderByDesc('returned_at')
            ->limit(20)
            ->get();

        $allLoanIds = $activeLoanItems->pluck('loan_id')
            ->merge($recentlyReturnedItems->pluck('loan_id'))
            ->unique()
            ->values();

        $loansMap = $allLoanIds->isEmpty()
            ? collect()
            : EquipmentLoan::with('user:id,name,email,matric_staff_no')
                ->whereIn('id', $allLoanIds)
                ->get()
                ->keyBy('id');

        $attachLoan = function (EquipmentLoanItem $item) use ($loansMap): array {
            $arr = $item->toArray();
            $arr['loan'] = $loansMap->get($item->loan_id)?->toArray();

            return $arr;
        };

        $maintenanceEquipment = Equipment::with([
            'category:id,name',
            'maintenanceRecords' => fn ($q) => $q
                ->with(['reporter:id,name', 'resolver:id,name'])
                ->orderByDesc('reported_at')
                ->orderByDesc('id'),
        ])
            ->where('status', 'maintenance')
            ->orderBy('name')
            ->orderBy('asset_tag')
            ->get();

        $activeEquipment = Equipment::with('category:id,name')
            ->where('status', 'active')
            ->withExists([
                'loanItems as is_checked_out' => fn ($q) => $q
                    ->whereNotNull('checked_out_at')
                    ->whereNull('returned_at'),
            ])
            ->orderBy('name')
            ->orderBy('asset_tag')
            ->get();

        return response()->json([
            'pending_loans' => $pendingLoans,
            'active_loan_items' => $activeLoanItems->map($attachLoan)->values(),
            'recently_returned_items' => $recentlyReturnedItems->map($attachLoan)->values(),
            'maintenance_equipment' => $maintenanceEquipment,
            'active_equipment' => $activeEquipment,
        ]);
    }

    public function checkout(EquipmentLoanItem $item): JsonResponse
    {
        return DB::transaction(function () use ($item): JsonResponse {
            $device = Equipment::lockForUpdate()->findOrFail($item->equipment_id);
            $line = $device->loanItems()->lockForUpdate()->findOrFail($item->id);
            $loan = EquipmentLoan::lockForUpdate()->findOrFail($line->loan_id);

            abort_if(
                $loan->status !== 'approved',
                409,
                'Only items from approved loans can be checked out.'
            );
            abort_if(
                $line->checked_out_at || $line->returned_at,
                409,
                'Item has already been checked out or returned.'
            );
            abort_if(
                $device->status !== 'active',
                409,
                'Device is not active and cannot be checked out.'
            );

            abort_if(
                $device->loanItems()->whereNotNull('checked_out_at')->whereNull('returned_at')->exists(),
                409,
                'This device is still checked out on another loan.'
            );

            $pickup = now();
            abort_if($pickup->lt($loan->start_at), 409, 'Pickup has not started yet.');
            abort_if($pickup->gte($loan->end_at), 409, 'The pickup window has expired.');

            $line->checked_out_at = $pickup;
            $line->save();

            return response()->json($line);
        });
    }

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
