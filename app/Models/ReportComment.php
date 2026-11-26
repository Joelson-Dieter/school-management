<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportComment extends Model
{
    protected $fillable = [
        'student_id', 'term', 'year',
        'class_teacher_comment', 'head_teacher_comment',
        'class_teacher_by', 'head_teacher_by',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}