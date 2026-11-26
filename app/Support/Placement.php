<?php

namespace App\Support;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentPromotion;

class Placement
{
    /**
     * Show a learner as they were in a past year.
     *
     * If a promotion moved them on after that year, the learner object in memory (never saved)
     * is pointed at the class and section they were in, and that class is returned.
     * Otherwise nothing changes and the current class is returned.
     */
    public static function apply(Student $student, int $year): ?SchoolClass
    {
        $move = StudentPromotion::where('student_id', $student->id)
            ->where('year', '>=', $year)
            ->orderBy('year')
            ->first();

        if (! $move) {
            return $student->section?->schoolClass;
        }

        $section = Section::with('schoolClass', 'classTeacher.user')->find($move->from_section_id);

        if (! $section) {
            return SchoolClass::find($move->from_class_id) ?? $student->section?->schoolClass;
        }

        $student->setAttribute('section_id', $section->id);
        $student->setRelation('section', $section);

        return $section->schoolClass;
    }
}