<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\Lab;
use App\Models\LabBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationRulesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'lab_admin', 'is_active' => true]);
    }

    public function test_calendar_and_submission_follow_active_rooms_and_campus_hours(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());
        $room = Lab::factory()->create(['opening_time' => '09:00:00', 'closing_time' => '17:00:00']);
        $other = Lab::factory()->create(['is_active' => false]);
        $this->get('/')->assertOk()->assertSee($room->name)->assertDontSee($other->name)
            ->assertSee('data-close="17:00:00"', false);
        $day = now()->addDays(2)->toDateString();
        $data = ['lab_id' => $room->id, 'purpose' => 'Lab session', 'start_at' => $day.' 01:00:00', 'end_at' => $day.' 09:00:00'];
        $this->postJson('/bookings', ['lab_id' => $other->id] + $data)->assertConflict();
        $this->postJson('/bookings', ['start_at' => $day.' 00:59:00'] + $data)->assertConflict();
        $this->postJson('/bookings', ['end_at' => $day.' 09:01:00'] + $data)->assertConflict();
        $this->postJson('/bookings', ['end_at' => now()->addDays(3)->setTime(2, 0)->toDateTimeString()] + $data)->assertConflict();
        $this->postJson('/bookings', $data)->assertCreated();
        $this->assertDatabaseCount('lab_bookings', 1);
    }

    public function test_approval_rechecks_room_status_and_hours(): void
    {
        $this->actingAs($this->admin());
        $lab = Lab::factory()->create();
        $booking = LabBooking::factory()->create(['lab_id' => $lab->id, 'start_at' => now()->addDay()->setTime(9, 0), 'end_at' => now()->addDay()->setTime(10, 0)]);
        $url = route('bookings.approve', $booking);
        $lab->update(['is_active' => false]);
        $this->postJson($url)->assertConflict();
        $lab->update(['is_active' => true, 'closing_time' => '17:30']);
        $this->postJson($url)->assertConflict();
        $this->assertSame('pending', $booking->fresh()->status);
        $lab->update(['closing_time' => '18:00']);
        $this->postJson($url)->assertOk();
    }

    public function test_overdue_item_blocks_entire_request_until_returned(): void
    {
        $user = User::factory()->create();
        $admin = $this->admin();
        $device = Equipment::factory()->create();
        $window = ['start_at' => now()->addDays(2)->toDateTimeString(), 'end_at' => now()->addDays(3)->toDateTimeString()];
        $data = $window + ['purpose' => 'Group exercise', 'equipment_ids' => [$device->id, Equipment::factory()->create()->id]];
        $url = '/availability?'.http_build_query($window);
        $this->actingAs($user);
        $id = $this->postJson('/loans', $data)->assertCreated()->json('loan.id');
        $old = EquipmentLoan::factory()->create(['status' => 'approved', 'start_at' => now()->subHours(2), 'end_at' => now()->subHour()]);
        $item = EquipmentLoanItem::factory()->create(['equipment_id' => $device->id, 'loan_id' => $old->id, 'checked_out_at' => now()->subHours(2)]);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'available_equipment')->assertJsonMissing(['asset_tag' => $device->asset_tag]);
        $this->postJson('/loans', $data)->assertConflict();
        $this->assertDatabaseCount('equipment_loans', 2);
        $this->actingAs($admin)->postJson(route('loans.approve', $id))->assertConflict();
        $this->assertSame('pending', EquipmentLoan::findOrFail($id)->status);
        $this->postJson(route('items.return', $item), ['condition_on_return' => 'Good', 'suspected_fault' => false])->assertOk();
        $this->getJson($url)->assertJsonCount(2, 'available_equipment');
        $this->postJson(route('loans.approve', $id))->assertOk();
    }

    public function test_conflict_on_one_shared_device_blocks_second_approval(): void
    {
        $this->actingAs(User::factory()->create());
        $devices = Equipment::factory()->count(3)->create()->modelKeys();
        $data = ['purpose' => 'Group project', 'start_at' => now()->addDay()->toDateTimeString(), 'end_at' => now()->addDays(2)->toDateTimeString()];
        $one = $this->postJson('/loans', $data + ['equipment_ids' => [$devices[0], $devices[1]]])->assertCreated()->json('loan.id');
        $two = $this->postJson('/loans', $data + ['equipment_ids' => [$devices[2], $devices[1]]])->assertCreated()->json('loan.id');
        $this->actingAs($this->admin())->postJson(route('loans.approve', $one))->assertOk();
        $this->postJson(route('loans.approve', $two))->assertConflict();
        $this->assertSame('pending', EquipmentLoan::findOrFail($two)->status);
    }
}
