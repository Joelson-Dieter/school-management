<?php

namespace App\Support;

use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\ReportComment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;

class HeadteacherDashboard
{
    public static function data(): array
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $f = ['year' => $year, 'term' => $term, 'class_id' => null, 'section_id' => null, 'subject_id' => null];

        $overall = Analysis::aggregate($f, null)->first();
        $areas   = Analysis::aggregate($f, null, ['subject' => 'a.subject_id'])->sortBy('meeting')->values();
        $grades  = Analysis::aggregate($f, null, ['class' => 'a.school_class_id']);
        $topics  = Analysis::topics($f, null);
        $support = Analysis::learnersNeedingSupport($f, null);
        $lookups = Analysis::lookups();

        // Grades with learners but no assessments yet this term
        $assessedIds = $grades->pluck('class')->map(fn ($id) => (int) $id);

        $classes = SchoolClass::withCount(['students' => fn ($q) => $q->where('students.status', 'active')])
            ->get()
            ->sortBy('name', SORT_NATURAL)
            ->values();

        $quiet = $classes->filter(fn ($c) => $c->students_count > 0 && ! $assessedIds->contains($c->id))->values();

        // Assessment activity
        $termAssessments = Assessment::where('term', $term)->where('year', $year);

        // Attendance this term, by grade
        [$from, $to] = ReportCard::termDates($term, $year);

        $rate = function ($rows) {
            $all = (int) $rows->sum('total');
            $ok  = (int) $rows->whereIn('status', ['present', 'late'])->sum('total');

            return $all > 0 ? (int) round($ok / $all * 100) : null;
        };

        $termRows = DB::table('attendance_records as ar')
            ->join('attendances as att', 'att.id', '=', 'ar.attendance_id')
            ->join('sections as sc', 'sc.id', '=', 'att.section_id')
            ->whereBetween('att.date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('sc.school_class_id as class_id, ar.status as status, count(*) as total')
            ->groupBy('sc.school_class_id', 'ar.status')
            ->get();

        $todayRows = DB::table('attendance_records as ar')
            ->join('attendances as att', 'att.id', '=', 'ar.attendance_id')
            ->whereDate('att.date', today())
            ->selectRaw('ar.status as status, count(*) as total')
            ->groupBy('ar.status')
            ->get();

        $attendanceByClass = $termRows->groupBy('class_id')->map(fn ($rows) => $rate($rows));

        // Report comment progress
        $learners = Student::where('status', 'active')->count();
        $comments = ReportComment::where('term', $term)->where('year', $year);

        return [
            'term'      => $term,
            'year'      => $year,
            'overall'   => $overall,
            'areas'     => $areas,
            'grades'    => $grades->sortBy(fn ($g) => $lookups['classes']->get($g['class'])?->name, SORT_NATURAL)->values(),
            'topics'    => $topics,
            'concerns'  => $topics['concern']->where('status', 'concern')->count(),
            'support'   => $support,
            'lookups'   => $lookups,
            'quiet'     => $quiet,
            'assessments' => [
                'total' => (clone $termAssessments)->count(),
                'empty' => (clone $termAssessments)->doesntHave('results')->count(),
            ],
            'attendance' => [
                'today'    => $rate($todayRows),
                'term'     => $rate($termRows),
                'marked'   => Attendance::whereDate('date', today())->count(),
                'sections' => Section::count(),
                'byClass'  => $attendanceByClass,
                'lowest'   => $attendanceByClass->filter(fn ($r) => $r !== null)->sort()->take(3),
            ],
            'commentProgress' => [
                'learners' => $learners,
                'class'    => min($learners, (clone $comments)->whereNotNull('class_teacher_comment')->where('class_teacher_comment', '!=', '')->count()),
                'head'     => min($learners, (clone $comments)->whereNotNull('head_teacher_comment')->where('head_teacher_comment', '!=', '')->count()),
            ],
            'staff' => Teacher::where('status', 'active')->count(),
        ];
    }
}