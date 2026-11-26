<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    public const TYPES = [
        'formative' => 'Formative',
        'summative' => 'Summative',
    ];

    public const METHODS = [
        'written'     => 'Written test',
        'oral'        => 'Oral / question and answer',
        'observation' => 'Observation',
        'practical'   => 'Practical activity',
        'project'     => 'Project',
        'portfolio'   => 'Portfolio',
        'assignment'  => 'Assignment',
    ];

    protected $fillable = [
        'teacher_id', 'subject_id', 'strand_id', 'sub_strand_id',
        'school_class_id', 'section_id', 'title', 'type', 'method',
        'term', 'year', 'assessed_on', 'max_score', 'scale',
    ];

    protected function casts(): array
    {
        return [
            'assessed_on' => 'date',
            'max_score'   => 'integer',
            'scale'       => 'integer',
            'term'        => 'integer',
            'year'        => 'integer',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function strand(): BelongsTo
    {
        return $this->belongsTo(Strand::class);
    }

    public function subStrand(): BelongsTo
    {
        return $this->belongsTo(SubStrand::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(AssessmentResult::class);
    }
}