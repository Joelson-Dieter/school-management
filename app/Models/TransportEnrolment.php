<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportEnrolment extends Model
{
    public const STATUSES = [
        'pending' => ['Waiting for a decision', 'sm-badge-transferred'], 'active' => ['Active', 'sm-badge-graduated'], 'paused' => ['Paused', 'sm-badge-active'],
        'ended' => ['Ended', 'sm-badge-suspended'], 'declined' => ['Not accepted', 'sm-badge-suspended'],
    ];

    public const MODES = ['both' => 'Morning and afternoon', 'am' => 'Morning only (to school)', 'pm' => 'Afternoon only (home)'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'decided_at' => 'datetime', 'fee' => 'float'];
    }

    public function statusMeta(): array { return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended']; }
    public function modeLabel(): string { return self::MODES[$this->mode] ?? $this->mode; }

    public function daysLabel(): string
    {
        $names = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

        return $this->days === '12345' ? 'Weekdays' : collect(str_split((string) $this->days))->map(fn ($d) => $names[(int) $d] ?? '')->filter()->implode(', ');
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function route(): BelongsTo { return $this->belongsTo(TransportRoute::class, 'route_id'); }
    public function pickup(): BelongsTo { return $this->belongsTo(TransportStop::class, 'pickup_stop_id'); }
    public function drop(): BelongsTo { return $this->belongsTo(TransportStop::class, 'drop_stop_id'); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
}