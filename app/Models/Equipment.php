<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'asset_tag', 'name', 'purchased_on'])]
class Equipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'equipment';

    protected function casts(): array
    {
        return ['purchased_on' => 'date'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'category_id');
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(EquipmentLoanItem::class);
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    public function scopeWithoutOverdueCheckout(Builder $query): Builder
    {
        return $query->whereDoesntHave('loanItems', function (Builder $items): void {
            $items->whereNotNull('checked_out_at')
                ->whereNull('returned_at')
                ->whereHas('loan', fn (Builder $loan) => $loan->where('end_at', '<=', now()));
        });
    }

    public function loans(): BelongsToMany
    {
        return $this->belongsToMany(EquipmentLoan::class, 'equipment_loan_items', 'equipment_id', 'loan_id')
            ->using(EquipmentLoanItem::class)->withPivot(['id', 'checked_out_at', 'returned_at', 'condition_on_return'])->withTimestamps();
    }
}
