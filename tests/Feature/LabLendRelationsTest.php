<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\LabBooking;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabLendRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_booking_separates_requester_from_approver(): void
    {
        $booking = LabBooking::factory()->create();
        $admin = User::factory()->create(['role' => 'lab_admin']);
        $this->assertNull($booking->approver);
        $booking->approver()->associate($admin)->save();
        $this->assertTrue($booking->lab->bookings->contains($booking));
        $this->assertTrue($booking->user->labBookings->contains($booking));
        $this->assertTrue($admin->reviewedBookings->contains($booking));
        $this->assertTrue($booking->fresh()->approver->is($admin));
    }

    public function test_batch_loan_tracks_each_return_separately(): void
    {
        $admin = User::factory()->create(['role' => 'lab_admin']);
        $loan = EquipmentLoan::factory()->create(['approved_by' => $admin->id, 'status' => 'approved', 'decided_at' => now()]);
        $devices = Equipment::factory()->count(2)->create();
        $loan->equipment()->attach($devices, ['checked_out_at' => $loan->start_at]);
        $loan = EquipmentLoan::with(['user', 'approver', 'items', 'equipment'])->findOrFail($loan->id);
        $this->assertTrue($loan->user->equipmentLoans->contains($loan));
        $this->assertTrue($loan->approver->is($admin));
        $this->assertTrue($admin->reviewedLoans->contains($loan));
        $this->assertCount(2, $loan->equipment);
        $this->assertCount(2, $loan->items);
        $first = $loan->equipment->first();
        $this->assertInstanceOf(EquipmentLoanItem::class, $first->pivot);
        $this->assertTrue($first->pivot->loan->is($loan));
        $this->assertTrue($first->pivot->equipment->is($first));
        $first->pivot->update(['returned_at' => $loan->end_at, 'condition_on_return' => 'Good']);
        $this->assertSame('Good', $first->loans->first()->pivot->condition_on_return);
        $this->assertTrue($first->loanItems->first()->returned_at->equalTo($loan->end_at));
        $this->assertNull($loan->equipment->last()->pivot->fresh()->returned_at);
        $secondLoan = EquipmentLoan::factory()->create(['start_at' => $loan->start_at->addDay(), 'end_at' => $loan->end_at->addDay()]);
        $secondLoan->equipment()->attach($first);
        $this->assertCount(2, $first->fresh()->loans);
        $first->delete();
        $this->assertNull(Equipment::find($first->id));
        $this->assertCount(2, $loan->fresh()->equipment);
    }

    public function test_fault_history_survives_retirement(): void
    {
        $admin = User::factory()->create(['role' => 'lab_admin']);
        $fault = MaintenanceRecord::factory()->create(['resolved_by' => $admin->id, 'status' => 'resolved', 'resolved_at' => now()->addHour()]);
        $device = $fault->equipment;
        $this->assertTrue($device->category->equipment->contains($device));
        $this->assertTrue($device->maintenanceRecords->contains($fault));
        $this->assertSame('lab_admin', $fault->reporter->role);
        $this->assertTrue($fault->reporter->reportedFaults->contains($fault));
        $this->assertTrue($fault->resolver->is($admin));
        $this->assertTrue($admin->resolvedFaults->contains($fault));
        $device->delete();
        $this->assertTrue($fault->fresh()->equipment->trashed());
    }
}
