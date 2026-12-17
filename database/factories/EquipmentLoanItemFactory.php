<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EquipmentLoanItem> */
class EquipmentLoanItemFactory extends Factory
{
    public function definition(): array
    {
        return ['loan_id' => EquipmentLoan::factory(), 'equipment_id' => Equipment::factory()];
    }
}
