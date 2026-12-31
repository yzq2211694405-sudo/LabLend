<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'building', 'capacity', 'opening_time', 'closing_time', 'is_active'])]
class Lab extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'capacity' => 'integer'];
    }

    public function acceptsBooking(DateTimeInterface $start, DateTimeInterface $end): bool
    {
        $from = CarbonImmutable::instance($start)->setTimezone('Asia/Kuala_Lumpur');
        $until = CarbonImmutable::instance($end)->setTimezone('Asia/Kuala_Lumpur');

        return $this->is_active && $from->isSameDay($until) && $from->lt($until)
            && $from->gte($from->setTimeFromTimeString($this->opening_time))
            && $until->lte($from->setTimeFromTimeString($this->closing_time));
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(LabBooking::class);
    }
}
