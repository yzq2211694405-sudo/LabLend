<?php

namespace Database\Factories;

use App\Models\EquipmentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EquipmentCategory> */
class EquipmentCategoryFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->bothify('Category ???###')];
    }
}
