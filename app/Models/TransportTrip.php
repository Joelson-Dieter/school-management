<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportTrip extends Model
{
    public const STATUSES = [
        'scheduled' => ['Not started', 'sm-badge-suspended'], 'in_progress' => ['On the way', 'sm-badge-active'], 'completed' => ['Finished', 'sm-badge-graduated'], 'cancelled' => ['Cancelled', 'sm-badge-suspended'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['trip_date' => 'date', 'started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function statusMeta(): array { return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended']; }
    public function directionLabel(): string { return $this->direction === 'am' ? 'Morning, to school' : 'Afternoon, going home'; }
    public function isOpen(): bool { return in_array($this->status, ['scheduled', 'in_progress'], true); }

    public function route(): BelongsTo { return $this->belongsTo(TransportRoute::class, 'route_id'); }
    public function vehicle(): BelongsTo { return $this->belongsTo(TransportVehicle::class, 'vehicle_id'); }
    public function driver(): BelongsTo { return $this->belongsTo(TransportStaff::class, 'driver_id'); }
    public function conductor(): BelongsTo { return $this->belongsTo(TransportStaff::class, 'conductor_id'); }
    public function boardings(): HasMany { return $this->hasMany(TransportBoarding::class, 'trip_id'); }
}