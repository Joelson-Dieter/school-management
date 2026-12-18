<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportVehicle extends Model
{
    protected $guarded = ['id'];

    public function label(): string { return $this->name . ' (' . $this->reg_no . ')'; }
    public function isBlocked(): bool { return filled($this->blocked_reason); }

    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function documents(): HasMany { return $this->hasMany(TransportDocument::class, 'vehicle_id'); }
    public function checks(): HasMany { return $this->hasMany(TransportCheck::class, 'vehicle_id')->latest('id'); }
    public function trips(): HasMany { return $this->hasMany(TransportTrip::class, 'vehicle_id'); }
    public function fuelLogs(): HasMany { return $this->hasMany(TransportFuelLog::class, 'vehicle_id')->latest('fuel_date')->latest('id'); }
    public function routes(): HasMany { return $this->hasMany(TransportRoute::class, 'vehicle_id'); }
}