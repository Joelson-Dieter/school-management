<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollRateSet extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'params' => 'array'];
    }

    /** The rates in force for a pay month: the newest set that started on or before its first day */
    public static function forMonth(int $year, int $month): ?self
    {
        return static::where('effective_from', '<=', sprintf('%04d-%02d-01', $year, $month))->orderByDesc('effective_from')->first();
    }
}