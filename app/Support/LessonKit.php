<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LessonKit
{
    /** Administrators and the headteacher can see everything */
    public static function isLeader(): bool
    {
        return auth()->user()->hasAnyRole(['admin', 'headteacher']);
    }

    public static function teacher(): ?Teacher
    {
        return Teacher::where('user_id', auth()->id())->first();
    }

    public static function actingTeacher(): Teacher
    {
        $teacher = self::teacher();

        abort_unless($teacher, 403, 'Your account has no teacher profile, so you cannot create lessons or evidence.');

        return $teacher;
    }

    /** Kenyan terms: Jan-Apr, May-Aug, Sep-Dec */
    public static function term($date): int
    {
        $month = Carbon::parse($date)->month;

        return $month <= 4 ? 1 : ($month <= 8 ? 2 : 3);
    }

    public static function weekStart(?string $date = null): Carbon
    {
        try {
            $day = $date ? Carbon::parse($date) : today();
        } catch (\Throwable) {
            $day = today();
        }

        return $day->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    /**
     * What the plan, record and evidence forms need.
     */
    public static function formData(int $teacherId): array
    {
        $assignments = TeacherAssignment::with(['subject', 'schoolClass.sections', 'section'])
            ->where('teacher_id', $teacherId)
            ->get()
            ->filter(fn ($a) => $a->subject && $a->schoolClass)
            ->sortBy(fn ($a) => $a->schoolClass->name . ' ' . $a->subject->name, SORT_NATURAL)
            ->values();

        return [
            'assignments' => $assignments,
            'strands'     => Strand::with('subStrands')
                ->whereIn('subject_id', $assignments->pluck('subject_id')->unique())
                ->orderBy('sort_order')->get(),
            'slots'       => TimeSlot::where('is_break', false)->orderBy('start_time')->get(),
        ];
    }

    /**
     * The teacher's assignment that covers a subject, grade and section.
     */
    public static function assignmentId(int $teacherId, $subjectId, $classId, $sectionId = null): ?int
    {
        if (! $subjectId || ! $classId) {
            return null;
        }

        return TeacherAssignment::where('teacher_id', $teacherId)
            ->where('subject_id', $subjectId)
            ->where('school_class_id', $classId)
            ->where(function ($q) use ($sectionId) {
                $q->whereNull('section_id');

                if ($sectionId) {
                    $q->orWhere('section_id', $sectionId);
                }
            })
            ->orderByRaw('section_id is null')
            ->value('id');
    }

    /**
     * Check the grade, learning area, section and topic chosen on a form.
     *
     * @return array{subject_id: int, school_class_id: int, section_id: ?int, strand_id: ?int, sub_strand_id: ?int}
     */
    public static function scope(Request $request, Teacher $teacher): array
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'integer'],
            'section_id'    => ['nullable', 'integer'],
            'strand_id'     => ['nullable', 'exists:strands,id'],
            'sub_strand_id' => ['nullable', 'exists:sub_strands,id'],
        ], ['assignment_id.required' => 'Choose the grade and learning area.']);

        $assignment = TeacherAssignment::where('teacher_id', $teacher->id)->find($data['assignment_id']);
        abort_unless($assignment, 403, 'You are not assigned to that grade and learning area.');

        $sectionId = $assignment->section_id ?: ($data['section_id'] ?? null);

        if ($sectionId) {
            $belongs = Section::where('id', $sectionId)->where('school_class_id', $assignment->school_class_id)->exists();

            if (! $belongs || ($assignment->section_id && (int) $assignment->section_id !== (int) $sectionId)) {
                throw ValidationException::withMessages(['section_id' => 'That section is not part of your assignment.']);
            }
        }

        $strandId = $data['strand_id'] ?? null;
        $subId    = $data['sub_strand_id'] ?? null;

        if ($strandId) {
            $strand = Strand::find($strandId);

            if ($strand->subject_id !== $assignment->subject_id
                || ($strand->school_class_id && $strand->school_class_id !== $assignment->school_class_id)) {
                throw ValidationException::withMessages(['strand_id' => 'That strand does not belong to this learning area and grade.']);
            }
        }

        if ($subId) {
            $sub = SubStrand::find($subId);

            if (! $strandId || $sub->strand_id !== (int) $strandId) {
                throw ValidationException::withMessages(['sub_strand_id' => 'Pick the strand first, then one of its sub-strands.']);
            }
        }

        return [
            'subject_id'      => (int) $assignment->subject_id,
            'school_class_id' => (int) $assignment->school_class_id,
            'section_id'      => $sectionId ? (int) $sectionId : null,
            'strand_id'       => $strandId ? (int) $strandId : null,
            'sub_strand_id'   => $subId ? (int) $subId : null,
        ];
    }

    /**
     * Learners present and on the register for a class on a day, if a register was taken.
     *
     * @return array{0: ?int, 1: ?int} [present, total]
     */
    public static function attendance(int $classId, ?int $sectionId, string $date): array
    {
        $sectionIds = $sectionId
            ? [$sectionId]
            : Section::where('school_class_id', $classId)->pluck('id')->all();

        $rows = DB::table('attendance_records as ar')
            ->join('attendances as att', 'att.id', '=', 'ar.attendance_id')
            ->whereIn('att.section_id', $sectionIds)
            ->whereDate('att.date', $date)
            ->selectRaw('ar.status as status, count(*) as total')
            ->groupBy('ar.status')
            ->pluck('total', 'status');

        if ($rows->isEmpty()) {
            return [null, null];
        }

        return [(int) ($rows['present'] ?? 0) + (int) ($rows['late'] ?? 0), (int) $rows->sum()];
    }
}