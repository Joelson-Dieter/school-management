<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvidenceItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'evidence_date' => 'date',
            'shared'        => 'boolean',
        ];
    }

    public function typeLabel(): string
    {
        return config('lessons.evidence_types')[$this->type] ?? ucfirst($this->type);
    }

    public function classLabel(): string
    {
        return trim(($this->schoolClass?->name ?? '') . ' ' . ($this->section?->name ?? ''));
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'evidence_student')->withPivot('level', 'comment')->withTimestamps();
    }

    public function files(): HasMany { return $this->hasMany(EvidenceFile::class); }
    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function section(): BelongsTo { return $this->belongsTo(Section::class); }
    public function strand(): BelongsTo { return $this->belongsTo(Strand::class); }
    public function subStrand(): BelongsTo { return $this->belongsTo(SubStrand::class); }
    public function record(): BelongsTo { return $this->belongsTo(LessonRecord::class, 'lesson_record_id'); }
    public function assessment(): BelongsTo { return $this->belongsTo(Assessment::class); }
}