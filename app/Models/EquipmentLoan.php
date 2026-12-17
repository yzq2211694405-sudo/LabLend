<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['start_at', 'end_at', 'purpose'])]
class EquipmentLoan extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EquipmentLoanItem::class, 'loan_id');
    }

    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'equipment_loan_items', 'loan_id', 'equipment_id')
            ->using(EquipmentLoanItem::class)->withPivot(['id', 'checked_out_at', 'returned_at', 'condition_on_return'])->withTimestamps()->withTrashed();
    }
}
