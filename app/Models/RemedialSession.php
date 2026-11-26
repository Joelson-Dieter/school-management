<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RemedialSession extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(RemedialGroup::class, 'remedial_group_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'remedial_session_student', 'remedial_session_id', 'student_id')
            ->withPivot('present');
    }
}