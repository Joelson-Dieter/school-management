<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RemedialGroup extends Model
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'planned'   => ['Planned', 'sm-badge-suspended'],
        'active'    => ['Running', 'sm-badge-transferred'],
        'completed' => ['Completed', 'sm-badge-graduated'],
        'cancelled' => ['Cancelled', 'sm-badge-suspended'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'start_date'   => 'date',
            'review_date'  => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['planned', 'active'], true);
    }

    public function classLabel(): string
    {
        return trim(($this->schoolClass?->name ?? '') . ' ' . ($this->section?->name ?? ''));
    }

    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function section(): BelongsTo { return $this->belongsTo(Section::class); }
    public function strand(): BelongsTo { return $this->belongsTo(Strand::class); }
    public function subStrand(): BelongsTo { return $this->belongsTo(SubStrand::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function members(): HasMany { return $this->hasMany(RemedialMember::class); }
    public function sessions(): HasMany { return $this->hasMany(RemedialSession::class); }
}