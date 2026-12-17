<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\Lab;
use App\Models\LabBooking;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function rejects(int $mysqlCode, callable $write): void
    {
        try {
            $write();
        } catch (QueryException $e) {
            $this->assertSame('23000', (string) $e->getCode());
            if (DB::getDriverName() === 'mysql') {
                $this->assertSame($mysqlCode, $e->errorInfo[1]);
            }

            return;
        }
        $this->fail('Expected an integrity constraint violation.');
    }

    public function test_all_eleven_foreign_keys_and_delete_rules(): void
    {
        $map = [
            'users' => [], 'labs' => [], 'equipment_categories' => [],
            'lab_bookings' => ['user_id' => 'users', 'lab_id' => 'labs', 'approved_by' => 'users'],
            'equipment' => ['category_id' => 'equipment_categories'],
            'equipment_loans' => ['user_id' => 'users', 'approved_by' => 'users'],
            'equipment_loan_items' => ['loan_id' => 'equipment_loans', 'equipment_id' => 'equipment'],
            'maintenance_records' => ['equipment_id' => 'equipment', 'reported_by' => 'users', 'resolved_by' => 'users'],
        ];
        foreach ($map as $table => $targets) {
            $this->assertTrue(Schema::hasColumns($table, ['id', 'created_at', 'updated_at']));
            $keys = Schema::getForeignKeys($table);
            $this->assertCount(count($targets), $keys);
            foreach ($keys as $key) {
                $field = $key['columns'][0];
                $this->assertSame($targets[$field], $key['foreign_table']);
                $this->assertSame(['id'], $key['foreign_columns']);
                $this->assertSame($field === 'loan_id' ? 'cascade' : 'restrict', strtolower($key['on_delete']));
                unset($targets[$field]);
            }
            $this->assertSame([], $targets);
        }
    }

    public function test_unique_email_and_matric_number(): void
    {
        $u = User::factory()->create();
        foreach (['email', 'matric_staff_no'] as $field) {
            $this->rejects(1062, fn () => User::factory()->create([$field => $u->$field]));
        }
    }

    public function test_password_hash_and_hidden_credentials(): void
    {
        $user = User::factory()->create(['password' => 'demo-only'])->fresh();
        $this->assertTrue(Hash::check('demo-only', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    public function test_mass_assignment_excludes_role_and_approval(): void
    {
        $user = new User(['role' => 'lab_admin', 'is_active' => false]);
        $this->assertArrayNotHasKey('role', $user->getAttributes());
        $this->assertArrayNotHasKey('is_active', $user->getAttributes());
        foreach ([new LabBooking, new EquipmentLoan] as $model) {
            $model->fill(['approved_by' => 1, 'status' => 'approved']);
            $this->assertArrayNotHasKey('approved_by', $model->getAttributes());
            $this->assertArrayNotHasKey('status', $model->getAttributes());
        }
    }

    public function test_lab_crud_and_unicode_round_trip(): void
    {
        $lab = Lab::factory()->create(['name' => '网络实验室']);
        $this->assertSame('网络实验室', Lab::findOrFail($lab->id)->name);
        $lab->update(['capacity' => 42, 'is_active' => false]);
        $this->assertSame(42, $lab->refresh()->capacity);
        $this->assertFalse($lab->is_active);
        $lab->delete();
        $this->assertModelMissing($lab);
    }

    public function test_lab_name_unique_within_building_only(): void
    {
        $pair = ['building' => 'North', 'name' => 'Lab A'];
        Lab::factory()->create($pair);
        Lab::factory()->create(['building' => 'South', 'name' => 'Lab A']);
        $this->rejects(1062, fn () => Lab::factory()->create($pair));
        $this->assertDatabaseCount('labs', 2);
    }

    public function test_unknown_lab_and_null_lab_rejected(): void
    {
        $this->rejects(1452, fn () => LabBooking::factory()->create(['lab_id' => 999999]));
        $this->rejects(1048, fn () => LabBooking::factory()->create(['lab_id' => null]));
    }

    public function test_booking_defaults_and_restricted_deletion(): void
    {
        $b = LabBooking::factory()->create()->refresh();
        $this->assertSame('pending', $b->status);
        $this->assertNull($b->decided_at);
        $this->rejects(1451, fn () => $b->lab->delete());
        $this->rejects(1451, fn () => $b->user->delete());
        $b->status = 'cancelled';
        $b->save();
        $this->assertSame('cancelled', $b->fresh()->status);
    }

    public function test_category_and_asset_uniqueness(): void
    {
        $item = Equipment::factory()->create();
        $this->rejects(1062, fn () => EquipmentCategory::factory()->create(['name' => $item->category->name]));
        $this->rejects(1062, fn () => Equipment::factory()->create(['asset_tag' => $item->asset_tag]));
        $this->rejects(1451, fn () => $item->category->delete());
    }

    public function test_equipment_edit_soft_delete_and_restore(): void
    {
        $e = Equipment::factory()->create();
        $e->update(['name' => 'Updated asset']);
        $this->assertSame('Updated asset', $e->fresh()->name);
        $e->delete();
        $this->assertSoftDeleted($e);
        $e->restore();
        $this->assertTrue(Equipment::findOrFail($e->id)->is($e));
    }

    public function test_unregistered_equipment_rejected(): void
    {
        $loan = EquipmentLoan::factory()->create();
        $this->rejects(1452, fn () => $loan->equipment()->attach(999999));
        $this->assertCount(0, $loan->items);
    }

    public function test_duplicate_item_rejected_in_same_loan(): void
    {
        $item = EquipmentLoanItem::factory()->create();
        $this->rejects(1062, fn () => $item->loan->equipment()->attach($item->equipment_id));
        $this->assertDatabaseCount('equipment_loan_items', 1);
    }

    public function test_cascade_removes_only_target_loan_items(): void
    {
        $loan = EquipmentLoan::factory()->create();
        $devices = Equipment::factory()->count(2)->create();
        $loan->equipment()->attach($devices);
        $other = EquipmentLoan::factory()->create();
        $other->equipment()->attach($devices->first());
        $this->rejects(1451, fn () => $devices->first()->forceDelete());
        $loan->delete();
        $this->assertDatabaseCount('equipment_loan_items', 1);
        $this->assertCount(1, $other->items);
        $this->assertDatabaseCount('equipment', 2);
    }

    public function test_failed_batch_rolls_back_when_wrapped_in_transaction(): void
    {
        $device = Equipment::factory()->create();
        $this->rejects(1452, fn () => DB::transaction(function () use ($device) {
            $loan = EquipmentLoan::factory()->create();
            $loan->equipment()->attach($device);
            $loan->equipment()->attach(999999);
        }));
        $this->assertDatabaseCount('equipment_loans', 0);
        $this->assertDatabaseCount('equipment_loan_items', 0);
        $this->assertModelExists($device);
    }

    public function test_fault_resolution_and_repair_duration(): void
    {
        $fault = MaintenanceRecord::factory()->create()->refresh();
        $this->assertSame('open', $fault->status);
        $fault->resolver()->associate(User::factory()->create(['role' => 'lab_admin']));
        $fault->status = 'resolved';
        $fault->resolved_at = $fault->reported_at->copy()->addHours(6);
        $fault->save();
        $fault->refresh();
        $this->assertSame('resolved', $fault->status);
        $this->assertEquals(6, $fault->reported_at->diffInHours($fault->resolved_at));
        $this->rejects(1451, fn () => $fault->equipment->forceDelete());
    }

    public function test_eager_loading_matches_lazy_loading_with_fewer_queries(): void
    {
        EquipmentLoanItem::factory()->count(10)->create();
        $read = fn ($q) => $q->orderBy('id')->get()->map(fn ($loan) => [$loan->user->id, $loan->equipment->modelKeys()])->all();
        DB::enableQueryLog();
        try {
            DB::flushQueryLog();
            $lazy = $read(EquipmentLoan::query());
            $a = count(DB::getQueryLog());
            DB::flushQueryLog();
            $eager = $read(EquipmentLoan::with(['user', 'equipment']));
            $b = count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertCount(10,$lazy);
        $this->assertSame($lazy,$eager);
        $this->assertSame(21,$a);
        $this->assertSame(3,$b);
    }
}
