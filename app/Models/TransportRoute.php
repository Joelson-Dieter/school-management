<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportRoute extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'fee_per_term' => 'float'];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(TransportVehicle::class, 'vehicle_id'); }
    public function driver(): BelongsTo { return $this->belongsTo(TransportStaff::class, 'driver_id'); }
    public function conductor(): BelongsTo { return $this->belongsTo(TransportStaff::class, 'conductor_id'); }
    public function routeStops(): HasMany { return $this->hasMany(TransportRouteStop::class, 'route_id')->orderBy('seq')->with('stop'); }
    public function enrolments(): HasMany { return $this->hasMany(TransportEnrolment::class, 'route_id'); }
}