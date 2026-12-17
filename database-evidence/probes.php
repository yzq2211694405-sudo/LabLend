<?php

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\LabBooking;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('testing') || ! preg_match('/^lltest[a-f0-9]{16}$/', DB::connection()->getDatabaseName())) {
    throw new RuntimeException('Requires isolated test database');
}
$cases = [
    'Reversed booking times' => fn () => LabBooking::factory()->create(['end_at' => now()->subDay()]),
    'Overlapping approved room bookings' => function () {
        $b = LabBooking::factory()->create(['status' => 'approved']);
        LabBooking::factory()->create(['lab_id' => $b->lab_id, 'status' => 'approved', 'start_at' => $b->start_at, 'end_at' => $b->end_at]);
    },
    'Overlapping approved loans for one asset' => function () {
        $item = Equipment::factory()->create();
        foreach (EquipmentLoan::factory()->count(2)->create(['status' => 'approved']) as $loan) {
            $loan->equipment()->attach($item);
        }
    },
    'Approved loan with zero items' => fn () => EquipmentLoan::factory()->create(['status' => 'approved']),
    'Member recorded as approver' => fn () => LabBooking::factory()->create(['approved_by' => User::factory()->create(['role' => 'member'])->id, 'status' => 'approved']),
    'Loan of equipment under maintenance' => fn () => EquipmentLoan::factory()->create(['status' => 'approved'])->equipment()->attach(Equipment::factory()->create(['status' => 'maintenance'])),
    'Return without checkout' => fn () => EquipmentLoan::factory()->create()->equipment()->attach(Equipment::factory()->create(), ['returned_at' => now()]),
    'Loan of soft-deleted equipment' => function () {
        $item = Equipment::factory()->create();
        $item->delete();
        EquipmentLoan::factory()->create()->equipment()->attach($item);
    },
];
foreach ($cases as $label => $case) {
    DB::beginTransaction();
    try {
        $case();
        echo "ACCEPTED | $label\n";
    } catch (QueryException $failure) {
        echo 'SQL ERROR '.$failure->errorInfo[1]." | $label\n";
    } finally {
        DB::rollBack();
    }
}
