<?php

namespace Database\Factories;

use App\Models\Lab;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lab> */
class LabFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->bothify('Lab ???###'), 'building' => 'Block A', 'capacity' => 30, 'opening_time' => '08:00', 'closing_time' => '18:00'];
    }
}
