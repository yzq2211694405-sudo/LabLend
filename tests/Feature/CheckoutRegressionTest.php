<?php

namespace Tests\Feature;

use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_access_by_role(): void
    {
        $this->withoutVite();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        foreach (['member', 'lab_admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]))->get('/')->assertOk();
            $this->getJson('/admin/maintenance')->assertStatus($role === 'member' ? 403 : 200);
            $this->getJson('/admin/approvals')->assertStatus($role === 'member' ? 403 : 200);
        }
    }

    public function test_device_must_be_returned_before_next_checkout(): void
    {
        $admin = User::factory()->create(['role' => 'lab_admin', 'is_active' => true]);
        $this->actingAs($admin);
        $old = EquipmentLoan::factory()->create(['status' => 'approved', 'start_at' => now()->subHours(4), 'end_at' => now()->subHours(2), 'approved_by' => $admin->id]);
        $new = EquipmentLoan::factory()->create(['status' => 'approved', 'start_at' => now()->subHour(), 'end_at' => now()->addHour(), 'approved_by' => $admin->id]);
        $a = EquipmentLoanItem::factory()->create(['loan_id' => $old->id, 'checked_out_at' => now()->subHours(3)]);
        $b = EquipmentLoanItem::factory()->create(['loan_id' => $new->id, 'equipment_id' => $a->equipment_id]);
        $r = $this->postJson(route('items.checkout', $b));
        $this->assertSame(1, EquipmentLoanItem::where('equipment_id', $a->equipment_id)->whereNotNull('checked_out_at')->whereNull('returned_at')->count(), 'HTTP '.$r->status());
        $r->assertConflict();
        $this->postJson(route('items.return', $a), ['condition_on_return' => 'Good', 'suspected_fault' => false])->assertOk();
        $this->postJson(route('items.checkout', $b))->assertOk();
    }
}
