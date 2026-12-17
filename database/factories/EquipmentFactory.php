<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Equipment> */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        return ['category_id' => EquipmentCategory::factory(), 'asset_tag' => fake()->unique()->bothify('EQ-????####'), 'name' => 'Laptop'];
    }
}
