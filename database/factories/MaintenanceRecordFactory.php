<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MaintenanceRecord> */
class MaintenanceRecordFactory extends Factory
{
    public function definition(): array
    {
        return ['equipment_id' => Equipment::factory(), 'reported_by' => User::factory()->state(['role' => 'lab_admin', 'is_active' => true]), 'description' => 'Power failure', 'reported_at' => now()];
    }
}
