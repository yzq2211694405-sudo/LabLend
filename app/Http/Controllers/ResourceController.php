<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\Lab;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ResourceController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'labs' => Lab::orderBy('building')->orderBy('name')->get(),
            'categories' => EquipmentCategory::withCount('equipment')->orderBy('name')->get(),
            'equipment' => Equipment::orderBy('asset_tag')->get(),
        ]);
    }

    public function saveLab(Request $request, ?Lab $lab = null): JsonResponse
    {
        $data = $request->validate([
            'building' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100', Rule::unique('labs')->where('building', $request->string('building')->toString())->ignore($lab?->id)],
            'capacity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'],
            'is_active' => ['required', 'boolean'],
        ]);

        return $this->save(function () use ($lab, $data): Lab {
            $room = $lab ? Lab::lockForUpdate()->findOrFail($lab->id) : new Lab;
            $room->fill($data);
            if ($room->exists && $room->isDirty(['opening_time', 'closing_time', 'is_active'])) {
                $scheduled = $room->bookings()->where('status', 'approved')->where('end_at', '>', now())->get();
                foreach ($scheduled as $booking) {
                    abort_unless($room->acceptsBooking($booking->start_at, $booking->end_at), 409,
                        "This change would invalidate approved booking #{$booking->id}.");
                }
            }
            $room->save();

            return $room;
        }, $lab === null);
    }

    public function saveCategory(Request $request, ?EquipmentCategory $category = null): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('equipment_categories')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        return $this->save(function () use ($category, $data): EquipmentCategory {
            $group = $category ? EquipmentCategory::lockForUpdate()->findOrFail($category->id) : new EquipmentCategory;
            $group->fill($data)->save();

            return $group;
        }, $category === null);
    }

    public function deleteCategory(EquipmentCategory $category): JsonResponse
    {
        return DB::transaction(function () use ($category): JsonResponse {
            $group = EquipmentCategory::lockForUpdate()->findOrFail($category->id);
            abort_if($group->equipment()->exists(), 409, 'Move all devices to another category first.');
            $group->delete();

            return response()->json(['deleted' => true]);
        });
    }

    public function saveEquipment(Request $request, ?Equipment $equipment = null): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'asset_tag' => ['required', 'string', 'max:50', Rule::unique('equipment')->ignore($equipment?->id)],
            'category_id' => ['required', 'integer', 'exists:equipment_categories,id'],
            'purchased_on' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['sometimes', Rule::in(['active', 'retired'])],
        ]);

        return $this->save(function () use ($equipment, $data): Equipment {
            EquipmentCategory::lockForUpdate()->findOrFail($data['category_id']);
            $device = $equipment ? Equipment::lockForUpdate()->findOrFail($equipment->id) : new Equipment;
            $status = $data['status'] ?? $device->status ?? 'active';
            unset($data['status']);
            $device->fill($data);
            if ($device->exists && $device->status !== $status) {
                abort_if($device->status === 'maintenance' || $device->maintenanceRecords()->where('status', '!=', 'resolved')->exists(),
                    409, 'Complete the inspection or repair before changing the device status.');
                if ($status === 'retired') {
                    abort_if($device->loanItems()->whereNull('returned_at')->where(function ($items): void {
                        $items->whereNotNull('checked_out_at')->orWhereHas('loan', fn ($loan) => $loan->where('status', 'approved')->where('end_at', '>', now()));
                    })->exists(), 409, 'This device is checked out or reserved on an approved loan.');
                }
            }
            $device->status = $status;
            $device->save();

            return $device;
        }, $equipment === null);
    }

    private function save(callable $operation, bool $creating): JsonResponse
    {
        try {
            return response()->json(DB::transaction($operation, 3), $creating ? 201 : 200);
        } catch (UniqueConstraintViolationException) {
            abort(409,'Another administrator has already registered this resource.');
        }
    }
}
