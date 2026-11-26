<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LessonPlan extends Model
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'draft'     => ['Draft', 'sm-badge-suspended'],
        'submitted' => ['Awaiting review', 'sm-badge-transferred'],
        'approved'  => ['Approved', 'sm-badge-graduated'],
        'returned'  => ['Returned', 'sm-badge-active'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'lesson_date'     => 'date',
            'competencies'    => 'array',
            'learning_values' => 'array',
            'pcis'            => 'array',
            'development'     => 'array',
            'submitted_at'    => 'datetime',
            'reviewed_at'     => 'datetime',
        ];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function classLabel(): string
    {
        return trim(($this->schoolClass?->name ?? '') . ' ' . ($this->section?->name ?? ''));
    }

    public function totalMinutes(): int
    {
        return (int) $this->introduction_minutes
            + (int) $this->conclusion_minutes
            + (int) collect($this->development ?? [])->sum('minutes');
    }

    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function section(): BelongsTo { return $this->belongsTo(Section::class); }
    public function strand(): BelongsTo { return $this->belongsTo(Strand::class); }
    public function subStrand(): BelongsTo { return $this->belongsTo(SubStrand::class); }
    public function timeSlot(): BelongsTo { return $this->belongsTo(TimeSlot::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function records(): HasMany { return $this->hasMany(LessonRecord::class); }
}