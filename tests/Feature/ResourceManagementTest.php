<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\Lab;
use App\Models\LabBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResourceManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'lab_admin', 'is_active' => true]);
    }

    public function test_only_active_admin_can_view_and_change_resources(): void
    {
        $this->withoutVite();
        $this->getJson(route('resources.index'))->assertUnauthorized();
        $group = EquipmentCategory::factory()->create();
        foreach ([User::factory()->create(['role' => 'member']), User::factory()->create(['role' => 'lab_admin', 'is_active' => false])] as $user) {
            $this->actingAs($user)->get('/')->assertDontSee('Resource Management');
            $this->getJson(route('resources.index'))->assertForbidden();
            $this->postJson(route('resources.labs.store'))->assertForbidden();
            $this->postJson(route('resources.equipment.store'))->assertForbidden();
            $this->deleteJson(route('resources.categories.destroy', $group))->assertForbidden();
        }
        $this->actingAs($this->admin())->get('/')->assertSee('Resource Management');
        $this->getJson(route('resources.index'))->assertOk()->assertJsonStructure(['labs', 'equipment', 'categories']);
    }

    public function test_room_registration_hours_and_history(): void
    {
        $this->actingAs($this->admin());
        $data = ['name' => 'Robotics', 'building' => 'North', 'capacity' => 15, 'opening_time' => '08:00', 'closing_time' => '18:00', 'is_active' => 1];
        $store = route('resources.labs.store');
        $id = $this->postJson($store, $data)->assertCreated()->json('id');
        $this->postJson($store, $data)->assertUnprocessable();
        $url = route('resources.labs.update', $id);
        $this->putJson($url, ['closing_time' => '07:00'] + $data)->assertUnprocessable();
        $this->putJson($url, ['capacity' => 0] + $data)->assertUnprocessable();
        $booking = LabBooking::factory()->create(['lab_id' => $id, 'status' => 'approved', 'start_at' => now()->addDay()->setTime(1, 0), 'end_at' => now()->addDay()->setTime(3, 0)]);
        $this->putJson($url, ['is_active' => 0] + $data)->assertConflict();
        $this->putJson($url, ['opening_time' => '10:00'] + $data)->assertConflict();
        $this->travel(2)->days();
        $this->putJson($url, ['is_active' => 0] + $data)->assertOk();
        $this->assertFalse(Lab::findOrFail($id)->is_active);
        $this->assertSame($id, $booking->fresh()->lab_id);
        $this->putJson($url, $data)->assertOk()->assertJsonPath('is_active', true);
    }

    public function test_device_and_category_lifecycle(): void
    {
        $this->actingAs($this->admin());
        $group = $this->postJson(route('resources.categories.store'), ['name' => 'Cameras'])->assertCreated()->json('id');
        $this->putJson(route('resources.categories.update', $group), ['name' => 'Video'])->assertOk();
        $this->postJson(route('resources.categories.store'), ['name' => 'Video'])->assertUnprocessable();
        $data = ['name' => 'Cam', 'asset_tag' => 'CAM-1', 'category_id' => $group, 'purchased_on' => '2025-01-02'];
        $store = route('resources.equipment.store');
        $id = $this->postJson($store, $data)->assertCreated()->json('id');
        $this->postJson($store, $data)->assertUnprocessable();
        $url = route('resources.equipment.update', $id);
        $this->putJson($url, ['status' => 'maintenance'] + $data)->assertUnprocessable();
        $this->putJson($url, ['status' => 'retired'] + $data)->assertOk();
        $this->deleteJson(route('resources.categories.destroy', $group))->assertConflict();
        $this->putJson($url, ['status' => 'active', 'category_id' => EquipmentCategory::factory()->create()->id] + $data)->assertOk();
        $this->deleteJson(route('resources.categories.destroy', $group))->assertOk();
        $this->assertDatabaseHas('equipment', ['id' => $id, 'status' => 'active']);
    }

    public function test_cannot_retire_reserved_unreturned_or_damaged_assets(): void
    {
        $this->actingAs($this->admin());
        $device = Equipment::factory()->create();
        $data = ['status' => 'retired'] + $device->only(['name', 'asset_tag', 'category_id']);
        $url = route('resources.equipment.update', $device);
        $loan = EquipmentLoan::factory()->create(['status' => 'approved']);
        $item = EquipmentLoanItem::factory()->create(['equipment_id' => $device->id, 'loan_id' => $loan->id]);
        $this->putJson($url, $data)->assertConflict();
        $item->update(['checked_out_at' => $loan->start_at]);
        $this->travel(3)->days();
        $this->putJson($url, $data)->assertConflict();
        $this->postJson(route('items.return', $item), ['condition_on_return' => 'Fault', 'suspected_fault' => true])->assertOk();
        $this->putJson($url, $data)->assertConflict();
        $this->putJson($url, ['status' => 'active'] + $data)->assertConflict();
        $this->postJson(route('equipment.clear-hold', $device))->assertOk();
        $this->putJson($url, $data)->assertOk();
        $this->assertNotNull($item->fresh()->returned_at);
    }

    public function test_pickup_interval_includes_start_and_excludes_end(): void
    {
        $this->actingAs($this->admin());
        $start = now()->addHour()->startOfMinute();
        $end = $start->copy()->addHours(2);
        $loan = EquipmentLoan::factory()->create(['status' => 'approved', 'start_at' => $start, 'end_at' => $end]);
        $items = EquipmentLoanItem::factory()->count(3)->create(['loan_id' => $loan->id]);
        $this->travelTo($start->copy()->subSecond());
        $this->postJson(route('items.checkout', $items[0]))->assertConflict();
        $this->travelTo($start);
        $this->postJson(route('items.checkout', $items[0]))->assertOk();
        $this->travelTo($end->copy()->subSecond());
        $this->postJson(route('items.checkout', $items[1]))->assertOk();
        $this->travelTo($end);
        $this->postJson(route('items.checkout', $items[2]))->assertConflict();
        $this->travel(1)->hour();
        $this->postJson(route('items.checkout', $items[2]))->assertConflict();
        $this->assertNull($items[2]->fresh()->checked_out_at);
        $this->postJson(route('items.return',$items[0]),['condition_on_return' => 'Good', 'suspected_fault' => false])->assertOk();
    }
}
