<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportBoarding extends Model
{
    public const STATUSES = [
        'expected' => ['Expected', 'sm-badge-suspended'], 'boarded' => ['On the bus', 'sm-badge-active'], 'alighted' => ['Off the bus', 'sm-badge-graduated'],
        'absent' => ['Did not come', 'sm-badge-transferred'], 'skipped' => ['Not travelling today', 'sm-badge-transferred'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['boarded_at' => 'datetime', 'alighted_at' => 'datetime'];
    }

    public function statusMeta(): array { return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended']; }

    public function trip(): BelongsTo { return $this->belongsTo(TransportTrip::class, 'trip_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function stop(): BelongsTo { return $this->belongsTo(TransportStop::class, 'stop_id'); }
}