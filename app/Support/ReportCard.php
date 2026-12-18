<?php

namespace App\Support;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\AttendanceRecord;
use App\Models\ReportComment;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportCard
{
    /**
     * Calendar range used for a term. Change these if your school's terms differ.
     *
     * @return array{0: Carbon, 1: Carbon} [from, to]
     */
    public static function termDates(int $term, int $year): array
    {
        return match ($term) {
            1       => [Carbon::create($year, 1, 1)->startOfDay(), Carbon::create($year, 4, 30)->endOfDay()],
            2       => [Carbon::create($year, 5, 1)->startOfDay(), Carbon::create($year, 8, 31)->endOfDay()],
            default => [Carbon::create($year, 9, 1)->startOfDay(), Carbon::create($year, 12, 31)->endOfDay()],
        };
    }

    /**
     * Build report-card data for several learners of one class in a single pass.
     *
     * @return array{scale:int, ratings:array, cards:array}
     */
    public static function build(SchoolClass $class, Collection $students, int $term, int $year): array
    {
        $scale   = Cbc::scaleForLevel($class->level);
        $ratings = Cbc::ratings($scale);
        $top     = (int) max(array_column($ratings, 'points'));

        $assessments = Assessment::with(['strand', 'subStrand'])
            ->where('school_class_id', $class->id)
            ->where('term', $term)
            ->where('year', $year)
            ->get()
            ->keyBy('id');

        $resultsByStudent = AssessmentResult::whereIn('assessment_id', $assessments->keys())
            ->whereIn('student_id', $students->pluck('id'))
            ->whereNotNull('level')
            ->get()
            ->groupBy('student_id');

        $attendanceByStudent = self::attendanceTotals($students, $term, $year);

        // Evidence highlights and completed support groups, for the learning evidence section
        $extras = ReportEvidence::forStudents($class, $students, $term, $year);

        $commentsByStudent = ReportComment::whereIn('student_id', $students->pluck('id'))
            ->where('term', $term)
            ->where('year', $year)
            ->get()
            ->keyBy('student_id');

        // Learning areas assigned to this class, plus any that were assessed
        $subjectIds = $assessments->pluck('subject_id')
            ->merge(TeacherAssignment::where('school_class_id', $class->id)->pluck('subject_id'))
            ->unique();

        $subjects = Subject::whereIn('id', $subjectIds)->orderBy('name')->get();

        $cards = [];

        foreach ($students as $student) {
            $rows = ($resultsByStudent->get($student->id) ?? collect())
                ->filter(function ($r) use ($assessments, $student) {
                    $a = $assessments->get($r->assessment_id);

                    return $a && (! $a->section_id || $a->section_id == $student->section_id);
                });

            $subjectCards = [];

            foreach ($subjects as $subject) {
                $subjectRows = $rows->filter(
                    fn ($r) => $assessments[$r->assessment_id]->subject_id === $subject->id
                );

                if ($subjectRows->isEmpty()) {
                    $subjectCards[] = ['subject' => $subject, 'assessed' => false];
                    continue;
                }

                $points = fn ($r) => Cbc::ratingInfo($r->level)['points'] ?? null;
                $average = $subjectRows->map($points)->filter()->avg();

                $strands = $subjectRows
                    ->groupBy(fn ($r) => $assessments[$r->assessment_id]->sub_strand_id ?? 0)
                    ->map(function ($group) use ($assessments, $points, $ratings) {
                        $a   = $assessments[$group->first()->assessment_id];
                        $avg = $group->map($points)->filter()->avg();

                        return [
                            'name' => $a->subStrand
                                ? trim(($a->subStrand->code ?? '') . ' ' . $a->subStrand->name)
                                : ($a->strand?->name ?? 'General assessments'),
                            'count'   => $group->count(),
                            'average' => round($avg, 1),
                            'level'   => self::pointsToCode($avg, $ratings),
                        ];
                    })
                    ->values()
                    ->all();

                $remark = $subjectRows
                    ->filter(fn ($r) => filled($r->remarks))
                    ->sortByDesc(fn ($r) => $assessments[$r->assessment_id]->assessed_on)
                    ->first()?->remarks;

                $subjectCards[] = [
                    'subject'  => $subject,
                    'assessed' => true,
                    'count'    => $subjectRows->count(),
                    'average'  => round($average, 1),
                    'points'   => max(1, min($top, (int) round($average))),
                    'level'    => self::pointsToCode($average, $ratings),
                    'strands'  => $strands,
                    'remark'   => $remark,
                ];
            }

            $assessed = collect($subjectCards)->where('assessed', true);
            $total    = (int) $assessed->sum('points');
            $comment  = $commentsByStudent->get($student->id);

            $cards[$student->id] = [
                'subjects'   => $subjectCards,
                'assessed'   => $assessed->count(),
                'total'      => $total,
                'max'        => $assessed->count() * $top,
                'average'    => $assessed->isNotEmpty() ? round($total / $assessed->count(), 1) : null,
                'level'      => $assessed->isNotEmpty()
                    ? self::pointsToCode($total / $assessed->count(), $ratings)
                    : null,
                'attendance' => self::attendanceFor($attendanceByStudent->get($student->id)),
                'evidence'   => $extras[$student->id]['evidence'] ?? null,
                'support'    => $extras[$student->id]['support'] ?? [],
                'comments'   => [
                    'class_teacher' => $comment?->class_teacher_comment,
                    'head_teacher'  => $comment?->head_teacher_comment,
                ],
            ];
        }

        return ['scale' => $scale, 'ratings' => $ratings, 'cards' => $cards];
    }

    /**
     * Attendance counts for every learner in the class, grouped by learner, in one query.
     */
    private static function attendanceTotals(Collection $students, int $term, int $year): Collection
    {
        [$from, $to] = self::termDates($term, $year);

        return AttendanceRecord::query()
            ->join('attendances', 'attendances.id', '=', 'attendance_records.attendance_id')
            ->whereIn('attendance_records.student_id', $students->pluck('id'))
            ->whereBetween('attendances.date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('attendance_records.student_id as student_id, attendance_records.status as status, count(*) as total')
            ->groupBy('attendance_records.student_id', 'attendance_records.status')
            ->get()
            ->groupBy('student_id');
    }

    /**
     * Turn one learner's status counts into the figures printed on the card.
     */
    private static function attendanceFor(?Collection $rows): array
    {
        $counts = ($rows ?? collect())->pluck('total', 'status');

        $present = (int) ($counts['present'] ?? 0);
        $late    = (int) ($counts['late'] ?? 0);
        $absent  = (int) ($counts['absent'] ?? 0);
        $excused = (int) ($counts['excused'] ?? 0);
        $marked  = $present + $late + $absent + $excused;

        return [
            'marked'  => $marked,
            'present' => $present,
            'late'    => $late,
            'absent'  => $absent,
            'excused' => $excused,
            'rate'    => $marked > 0 ? (int) round(($present + $late) / $marked * 100) : null,
        ];
    }

    /**
     * Turn an average number of points into the nearest rating code.
     */
    private static function pointsToCode(float $average, array $ratings): string
    {
        $top     = (int) max(array_column($ratings, 'points'));
        $rounded = max(1, min($top, (int) round($average)));

        foreach ($ratings as $code => $rating) {
            if ($rating['points'] === $rounded) {
                return $code;
            }
        }

        return array_key_last($ratings);
    }
}