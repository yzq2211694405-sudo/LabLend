<?php

namespace Database\Factories;

use App\Models\Lab;
use App\Models\LabBooking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LabBooking> */
class LabBookingFactory extends Factory
{
    public function definition(): array
    {
        return ['start_at' => now()->addDay()->setTime(9, 0), 'end_at' => now()->addDay()->setTime(11, 0), 'purpose' => 'Group project', 'user_id' => User::factory(), 'lab_id' => Lab::factory()];
    }
}
