<?php

namespace Database\Factories;

use App\Models\EquipmentLoan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EquipmentLoan> */
class EquipmentLoanFactory extends Factory
{
    public function definition(): array
    {
        return ['start_at' => now()->addDay()->setTime(9, 0), 'end_at' => now()->addDay()->setTime(11, 0), 'purpose' => 'Group project', 'user_id' => User::factory()];
    }
}
