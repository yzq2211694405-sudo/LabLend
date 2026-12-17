<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Fillable(['loan_id', 'equipment_id', 'checked_out_at', 'returned_at', 'condition_on_return'])]
class EquipmentLoanItem extends Pivot
{
    use HasFactory;

    protected $table = 'equipment_loan_items';

    public $incrementing = true;

    protected function casts(): array
    {
        return ['checked_out_at' => 'datetime', 'returned_at' => 'datetime'];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(EquipmentLoan::class, 'loan_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id')->withTrashed();
    }
}
