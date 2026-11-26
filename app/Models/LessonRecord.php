<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonRecord extends Model
{
    public const STATUSES = [
        'delivered'     => ['Delivered', 'sm-badge-graduated'],
        'partial'       => ['Partly delivered', 'sm-badge-transferred'],
        'not_delivered' => ['Not delivered', 'sm-badge-active'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'lesson_date'      => 'date',
            'follow_up_needed' => 'boolean',
            'coverage'         => 'integer',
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

    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
    public function plan(): BelongsTo { return $this->belongsTo(LessonPlan::class, 'lesson_plan_id'); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function section(): BelongsTo { return $this->belongsTo(Section::class); }
    public function strand(): BelongsTo { return $this->belongsTo(Strand::class); }
    public function subStrand(): BelongsTo { return $this->belongsTo(SubStrand::class); }
    public function timeSlot(): BelongsTo { return $this->belongsTo(TimeSlot::class); }
}