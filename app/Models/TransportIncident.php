<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportIncident extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function typeLabel(): string { return config('transport.incident_types.' . $this->type, ucfirst($this->type)); }

    public function trip(): BelongsTo { return $this->belongsTo(TransportTrip::class, 'trip_id'); }
    public function vehicle(): BelongsTo { return $this->belongsTo(TransportVehicle::class, 'vehicle_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reported_by'); }
    public function job(): BelongsTo { return $this->belongsTo(MaintenanceJob::class, 'job_id'); }
}