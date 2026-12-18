<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearnerWelfareProfile extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'allergies' => 'encrypted', 'conditions' => 'encrypted', 'medication' => 'encrypted', 'doctor' => 'encrypted',
            'accommodations' => 'encrypted', 'collection_restrictions' => 'encrypted', 'restricted_notes' => 'encrypted',
            'vulnerable' => 'boolean',
        ];
    }

    public function hasMedicalAlert(): bool
    {
        return filled($this->allergies) || filled($this->conditions) || filled($this->medication);
    }

    /** What a learner's teachers need to know for safety, without anything private */
    public function hasTeacherInfo(): bool
    {
        return $this->hasMedicalAlert() || filled($this->accommodations) || filled($this->collection_restrictions) || filled($this->special_needs);
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}