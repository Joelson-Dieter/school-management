<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimeSlot extends Model
{
    protected $fillable = ['name', 'start_time', 'end_time', 'is_break'];

    protected function casts(): array
    {
        return [
            'is_break' => 'boolean',
        ];
    }

    /**
     * "08:00 - 08:40"
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn () => substr((string) $this->start_time, 0, 5)
            . ' - ' . substr((string) $this->end_time, 0, 5));
    }

    public function entries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class);
    }
}