<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentLoanItem;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'lab_admin', 'is_active' => true]);
    }

    public function test_only_active_admins_can_manage_returns_and_repairs(): void
    {
        $line = EquipmentLoanItem::factory()->create(['checked_out_at' => now()->subHour()]);
        $ticket = MaintenanceRecord::factory()->create()->refresh();
        $inactive = User::factory()->create(['role' => 'lab_admin', 'is_active' => false]);
        $this->postJson(route('repairs.store', $line->equipment))->assertForbidden();
        foreach ([User::factory()->create(['role' => 'member']), $inactive] as $actor) {
            $this->actingAs($actor);
            foreach (['items.return' => $line, 'repairs.store' => $line->equipment, 'equipment.clear-hold' => $line->equipment, 'repairs.start' => $ticket, 'repairs.inspect' => $ticket] as $route => $model) {
                $this->postJson(route($route, $model))->assertForbidden();
            }
        }
        $this->assertNull($line->fresh()->returned_at);
        $this->assertDatabaseCount('maintenance_records', 1);
        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_return_then_admin_report_and_manual_acceptance(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $line = EquipmentLoanItem::factory()->create(['checked_out_at' => now()->subHour()]);
        $device = $line->equipment;
        $report = ['description' => 'Damaged lens', 'reported_by' => $line->loan->user_id];
        $this->postJson(route('repairs.store', $device), $report)->assertConflict();
        $return = ['condition_on_return' => 'Lens stuck', 'suspected_fault' => true];
        $this->postJson(route('items.return', $line), $return)->assertOk();
        $this->postJson(route('items.return', $line), $return)->assertConflict();
        $this->assertNotNull($line->fresh()->returned_at);
        $this->assertSame('maintenance', $device->fresh()->status);
        $this->assertDatabaseCount('maintenance_records', 0);
        $this->postJson(route('repairs.store', $device), $report)->assertCreated()->assertJsonPath('reported_by', $admin->id);
        $ticket = MaintenanceRecord::sole();
        $this->postJson(route('repairs.store', $device), $report)->assertConflict();
        $this->postJson(route('equipment.clear-hold', $device))->assertConflict();
        $inspect = route('repairs.inspect', $ticket);
        $pass = ['accepted' => true, 'resolution_notes' => 'Test passed', 'resolved_by' => $line->loan->user_id];
        $this->postJson($inspect, $pass)->assertConflict();
        $this->postJson(route('repairs.start', $ticket))->assertOk();
        $this->postJson(route('repairs.start', $ticket))->assertConflict();
        $this->postJson($inspect, ['accepted' => true])->assertUnprocessable();
        $this->postJson($inspect, ['accepted' => false, 'resolution_notes' => 'Still stuck'])->assertOk()->assertJsonPath('status', 'in_progress');
        $this->assertNull($ticket->fresh()->resolved_by);
        $this->assertNull($ticket->fresh()->resolved_at);
        $this->assertSame('maintenance', $device->fresh()->status);
        $inspector = $this->admin();
        $this->actingAs($inspector)->postJson($inspect, $pass)->assertOk()->assertJsonPath('status', 'resolved')->assertJsonPath('resolved_by', $inspector->id);
        $this->assertNotNull($ticket->fresh()->resolved_at);
        $this->assertSame('active', $device->fresh()->status);
        $this->postJson($inspect, $pass)->assertConflict();
    }

    public function test_normal_return_and_release_after_false_alarm(): void
    {
        $this->actingAs($this->admin());
        foreach ([false, true] as $suspected) {
            $line = EquipmentLoanItem::factory()->create(['checked_out_at' => now()->subHour()]);
            $this->postJson(route('items.return', $line), ['condition_on_return' => 'Inspect', 'suspected_fault' => $suspected])->assertOk();
            if ($suspected) {
                $this->postJson(route('equipment.clear-hold', $line->equipment))->assertOk();
            }
            $this->assertSame('active', $line->equipment->fresh()->status);
        }
        $this->assertDatabaseCount('maintenance_records', 0);
    }

    public function test_acceptance_never_reactivates_retired_deleted_or_otherwise_faulty_assets(): void
    {
        $this->actingAs($this->admin());
        foreach (['retired', 'deleted', 'other_fault'] as $case) {
            $device = Equipment::factory()->create(['status' => $case === 'retired' ? 'retired' : 'maintenance']);
            $ticket = MaintenanceRecord::factory()->create(['equipment_id' => $device->id, 'status' => 'in_progress']);
            if ($case === 'deleted') {
                $device->delete();
            } elseif ($case === 'other_fault') {
                MaintenanceRecord::factory()->create(['equipment_id' => $device->id]);
            }
            $this->postJson(route('repairs.inspect', $ticket), ['accepted' => true, 'resolution_notes' => 'Passed'])->assertOk();
            $this->assertSame($device->status,$device->fresh()->status);
        }
    }
}
