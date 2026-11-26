<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\EvidenceItem;
use App\Models\LessonPlan;
use App\Models\LessonRecord;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\TimetableEntry;
use App\Support\LessonKit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LessonCoverageController extends Controller
{
    public function index(Request $request): View
    {
        $leader = LessonKit::isLeader();
        $tab    = $leader && $request->input('tab') === 'monitoring' ? 'monitoring' : 'coverage';

        return $tab === 'monitoring'
            ? $this->monitoring($request)
            : $this->coverage($request, $leader);
    }

    /* ================================================================
     |  Suggested lessons against lessons delivered
     * ================================================================ */

    private function coverage(Request $request, bool $leader): View
    {
        $teacher = $leader ? null : LessonKit::actingTeacher();

        $pairs = TeacherAssignment::with(['subject', 'schoolClass'])
            ->when($teacher, fn ($q) => $q->where('teacher_id', $teacher->id))
            ->get()
            ->filter(fn ($a) => $a->subject && $a->schoolClass)
            ->unique(fn ($a) => $a->school_class_id . '-' . $a->subject_id)
            ->sortBy(fn ($a) => $a->schoolClass->name . ' ' . $a->subject->name, SORT_NATURAL)
            ->values();

        $year = $request->filled('year') ? (int) $request->input('year') : now()->year;
        $term = $request->filled('term') ? (int) $request->input('term') : null;

        $picked  = $request->input('pair');
        $current = $picked ? $pairs->first(fn ($a) => $a->school_class_id . '-' . $a->subject_id === $picked) : null;

        $outline = collect();
        $overall = null;

        if ($current) {
            $classId   = (int) $current->school_class_id;
            $subjectId = (int) $current->subject_id;

            $scope = fn ($model) => $model::where('subject_id', $subjectId)->where('school_class_id', $classId)
                ->where('year', $year)->when($term, fn ($q) => $q->where('term', $term));

            $delivered = $scope(LessonRecord::class)->where('status', '!=', 'not_delivered')->get()
                ->groupBy('sub_strand_id')
                ->map(fn ($g) => ['units' => round($g->sum('coverage') / 100, 1), 'lessons' => $g->count(), 'last' => $g->max('lesson_date')]);

            $planned  = $scope(LessonPlan::class)->get()->groupBy('sub_strand_id')->map->count();
            $assessed = $scope(Assessment::class)->get()->groupBy('sub_strand_id')->map->count();
            $evidence = $scope(EvidenceItem::class)->get()->groupBy('sub_strand_id')->map->count();

            $outline = Strand::with('subStrands')
                ->where('subject_id', $subjectId)
                ->where(fn ($q) => $q->whereNull('school_class_id')->orWhere('school_class_id', $classId))
                ->orderBy('sort_order')->get()
                ->map(function ($strand) use ($delivered, $planned, $assessed, $evidence) {
                    $subs = $strand->subStrands->map(function ($sub) use ($delivered, $planned, $assessed, $evidence) {
                        $d         = $delivered->get($sub->id);
                        $suggested = (int) $sub->suggested_lessons;
                        $units     = $d['units'] ?? 0;

                        return [
                            'sub'       => $sub,
                            'suggested' => $suggested,
                            'units'     => $units,
                            'lessons'   => $d['lessons'] ?? 0,
                            'last'      => $d['last'] ?? null,
                            'planned'   => $planned->get($sub->id, 0),
                            'assessed'  => $assessed->get($sub->id, 0),
                            'evidence'  => $evidence->get($sub->id, 0),
                            'percent'   => $suggested > 0 ? (int) min(100, round($units / $suggested * 100)) : ($units > 0 ? 100 : 0),
                            'state'     => $units <= 0 ? 'none' : ($suggested > 0 && $units < $suggested ? 'going' : 'done'),
                        ];
                    });

                    return [
                        'strand'    => $strand,
                        'subs'      => $subs,
                        'suggested' => $subs->sum('suggested'),
                        'units'     => round($subs->sum('units'), 1),
                    ];
                });

            $suggested = $outline->sum('suggested');
            $units     = round($outline->sum('units'), 1);
            $all       = $outline->flatMap(fn ($o) => $o['subs']);

            $overall = [
                'suggested' => $suggested,
                'units'     => $units,
                'percent'   => $suggested > 0 ? (int) min(100, round($units / $suggested * 100)) : 0,
                'started'   => $all->where('state', '!=', 'none')->count(),
                'total'     => $all->count(),
                'unlinked'  => ($delivered->get(null)['lessons'] ?? 0),
                'missed'    => $scope(LessonRecord::class)->where('status', 'not_delivered')->count(),
            ];
        }

        return view('lessons.coverage', [
            'tab'     => 'coverage',
            'leader'  => $leader,
            'pairs'   => $pairs,
            'picked'  => $picked,
            'current' => $current,
            'year'    => $year,
            'term'    => $term,
            'outline' => $outline,
            'overall' => $overall,
        ]);
    }

    /* ================================================================
     |  Teacher by teacher, for the headteacher
     * ================================================================ */

    private function monitoring(Request $request): View
    {
        $monday = LessonKit::weekStart($request->input('week'));
        $range  = [$monday->toDateString(), $monday->copy()->addDays(4)->toDateString()];

        $lessons = TimetableEntry::selectRaw('teacher_id, count(*) as total')->groupBy('teacher_id')->pluck('total', 'teacher_id');

        $plans = LessonPlan::selectRaw('teacher_id, status, count(*) as total')
            ->whereBetween('lesson_date', $range)->groupBy('teacher_id', 'status')->get()->groupBy('teacher_id');

        $records = LessonRecord::selectRaw('teacher_id, status, count(*) as total')
            ->whereBetween('lesson_date', $range)->groupBy('teacher_id', 'status')->get()->groupBy('teacher_id');

        $rows = Teacher::with('user')->where('status', 'active')->get()
            ->map(function ($t) use ($lessons, $plans, $records) {
                $p = ($plans->get($t->id) ?? collect())->pluck('total', 'status');
                $r = ($records->get($t->id) ?? collect())->pluck('total', 'status');

                $timetabled = (int) ($lessons[$t->id] ?? 0);
                $planned    = (int) $p->sum();
                $delivered  = (int) ($r['delivered'] ?? 0) + (int) ($r['partial'] ?? 0);

                return [
                    'teacher'   => $t,
                    'lessons'   => $timetabled,
                    'planned'   => $planned,
                    'approved'  => (int) ($p['approved'] ?? 0),
                    'waiting'   => (int) ($p['submitted'] ?? 0),
                    'returned'  => (int) ($p['returned'] ?? 0),
                    'delivered' => $delivered,
                    'missed'    => (int) ($r['not_delivered'] ?? 0),
                    'planPct'   => $timetabled > 0 ? (int) min(100, round($planned / $timetabled * 100)) : null,
                    'recordPct' => $timetabled > 0 ? (int) min(100, round(($delivered + (int) ($r['not_delivered'] ?? 0)) / $timetabled * 100)) : null,
                ];
            })
            ->filter(fn ($row) => $row['lessons'] > 0 || $row['planned'] > 0 || $row['delivered'] > 0)
            ->sortBy(fn ($row) => $row['planPct'] ?? 101)
            ->values();

        return view('lessons.coverage', [
            'tab'    => 'monitoring',
            'leader' => true,
            'monday' => $monday,
            'rows'   => $rows,
            'totals' => [
                'lessons'   => $rows->sum('lessons'),
                'planned'   => $rows->sum('planned'),
                'waiting'   => $rows->sum('waiting'),
                'delivered' => $rows->sum('delivered'),
            ],
        ]);
    }
}