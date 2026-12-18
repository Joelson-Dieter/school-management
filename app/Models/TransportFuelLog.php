<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportFuelLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fuel_date' => 'date', 'litres' => 'float', 'cost' => 'float'];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(TransportVehicle::class, 'vehicle_id'); }
    public function expense(): BelongsTo { return $this->belongsTo(Expense::class); }
}