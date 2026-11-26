<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    public const STATUSES = [
        'present' => 'Present',
        'absent'  => 'Absent',
        'late'    => 'Late',
        'excused' => 'Excused',
    ];

    protected $fillable = ['attendance_id', 'student_id', 'status', 'remarks'];

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}