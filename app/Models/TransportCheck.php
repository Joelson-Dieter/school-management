<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportCheck extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['items' => 'array', 'check_date' => 'date', 'critical_failed' => 'boolean'];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(TransportVehicle::class, 'vehicle_id'); }
    public function staff(): BelongsTo { return $this->belongsTo(TransportStaff::class, 'staff_id'); }
}