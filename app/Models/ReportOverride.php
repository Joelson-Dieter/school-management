<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportOverride extends Model
{
    public const STATUSES = [
        'requested' => ['Waiting for approval', 'sm-badge-transferred'], 'approved' => ['Open', 'sm-badge-active'], 'rejected' => ['Not approved', 'sm-badge-suspended'],
        'cancelled' => ['Cancelled', 'sm-badge-suspended'], 'closed' => ['Closed', 'sm-badge-graduated'], 'expired' => ['Expired', 'sm-badge-graduated'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime', 'decided_at' => 'datetime', 'starts_at' => 'datetime', 'expires_at' => 'datetime', 'closed_at' => 'datetime',
            'scope_marks' => 'boolean', 'scope_comments' => 'boolean', 'scope_attendance' => 'boolean', 'integrity_ok' => 'boolean',
        ];
    }

    public function statusMeta(): array { return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended']; }
    public function isOpen(): bool { return $this->status === 'approved' && $this->expires_at && $this->expires_at->isFuture(); }

    public function scopeLabel(): string
    {
        return collect(['marks' => $this->scope_marks, 'comments' => $this->scope_comments, 'attendance' => $this->scope_attendance])->filter()->keys()
            ->map(fn ($k) => ['marks' => 'Marks and assessments', 'comments' => 'Comments', 'attendance' => 'Attendance'][$k])->implode(', ');
    }

    public function freeze(): BelongsTo { return $this->belongsTo(ReportFreeze::class, 'report_freeze_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function decider(): BelongsTo { return $this->belongsTo(User::class, 'decided_by'); }
    public function closer(): BelongsTo { return $this->belongsTo(User::class, 'closed_by'); }
    public function changes(): HasMany { return $this->hasMany(ReportFreezeChange::class)->orderBy('id'); }
}