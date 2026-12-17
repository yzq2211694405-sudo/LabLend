<?php

namespace Tests\Feature;

use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_is_repeatable_and_includes_partial_and_overdue_returns(): void
    {
        $this->seed();
        $student = User::where('email', 'student@lablend.test')->firstOrFail();
        $student->update(['name' => 'Edited name']);
        $this->seed();
        $this->assertSame('Edited name', $student->refresh()->name);
        foreach (['users' => 4, 'labs' => 4, 'lab_bookings' => 6, 'equipment_categories' => 4, 'equipment' => 12, 'equipment_loans' => 6, 'equipment_loan_items' => 11, 'maintenance_records' => 3] as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertSame(3, User::where('email', 'admin@lablend.test')->firstOrFail()->reportedFaults()->count());
        $loan = EquipmentLoan::where('purpose', 'Project demo')->firstOrFail();
        $this->assertCount(3, $loan->equipment);
        $this->assertSame(1, $loan->items()->whereNotNull('returned_at')->count());
        $this->assertSame('lab_admin', $loan->approver->role);
        $this->assertSame(1, EquipmentLoanItem::whereNotNull('checked_out_at')->whereNull('returned_at')->whereHas('loan', fn ($q) => $q->where('end_at', '<', now()))->count());
    }
}
