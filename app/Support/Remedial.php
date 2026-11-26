<?php

namespace App\Support;

use App\Models\LessonRecord;
use App\Models\RemedialGroup;
use App\Models\RemedialMember;
use App\Models\Section;
use App\Models\Strand;
use App\Models\Student;
use App\Models\TeacherAssignment;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Remedial
{
    /** Score at or above which a learner is "high" priority */
    public const HIGH = 5;

    /** Score at or above which a learner is "medium" priority */
    public const MEDIUM = 3;

    /** Points per signal */
    public const W_BE_ASSESSMENT = 3;
    public const W_AE_ASSESSMENT = 2;
    public const W_BE_EVIDENCE   = 2;
    public const W_AE_EVIDENCE   = 1;
    public const W_MISSED_LESSON = 2;

    /** Most missed lessons that add points */
    public const MAX_MISSED = 2;

    private const RANK = ['EE' => 4, 'ME' => 3, 'AE' => 2, 'BE' => 1];

    public static function band(?string $level): ?string
    {
        $band = substr((string) $level, 0, 2);

        return isset(self::RANK[$band]) ? $band : null;
    }

    public static function rank(?string $level): ?int
    {
        $band = self::band($level);

        return $band ? self::RANK[$band] : null;
    }

    /* ================================================================
     |  Which grades and learning areas a person can look at
     * ================================================================ */

    /**
     * Grade and learning area pairs (taken from teacher assignments) the user may see.
     */
    public static function pairs(?array $scope): Collection
    {
        return TeacherAssignment::with(['subject', 'schoolClass'])->get()
            ->filter(fn ($a) => $a->subject && $a->schoolClass
                && Analysis::allows($scope, (int) $a->school_class_id, (int) $a->subject_id))
            ->unique(fn ($a) => $a->school_class_id . '-' . $a->subject_id)
            ->sortBy(fn ($a) => $a->schoolClass->name . ' ' . $a->subject->name, SORT_NATURAL)
            ->values();
    }

    /* ================================================================
     |  Signals: who is struggling with which sub-strand, and why
     * ================================================================ */

    /**
     * @return array{rows: Collection, students: Collection, lessons: Collection}
     *   rows: one entry per learner and sub-strand, with the signals found and a priority.
     */
    public static function signals(int $classId, int $subjectId, int $year, ?int $term): array
    {
        $sectionIds = Section::where('school_class_id', $classId)->pluck('id');

        $students = Student::with('section')
            ->whereIn('section_id', $sectionIds)
            ->where('status', 'active')
            ->get()
            ->keyBy('id');

        if ($students->isEmpty()) {
            return ['rows' => collect(), 'students' => $students, 'lessons' => collect()];
        }

        $ids = $students->keys()->all();

        // 1. Assessment results in each sub-strand
        $assessments = DB::table('assessment_results as r')
            ->join('assessments as a', 'a.id', '=', 'r.assessment_id')
            ->where('a.school_class_id', $classId)
            ->where('a.subject_id', $subjectId)
            ->where('a.year', $year)
            ->when($term, fn ($q) => $q->where('a.term', $term))
            ->whereNotNull('a.sub_strand_id')
            ->whereNotNull('r.level')
            ->whereIn('r.student_id', $ids)
            ->get(['r.student_id', 'a.sub_strand_id', 'r.level', 'a.assessed_on as dated']);

        // 2. Learner evidence ratings
        $evidence = DB::table('evidence_student as es')
            ->join('evidence_items as ei', 'ei.id', '=', 'es.evidence_item_id')
            ->where('ei.school_class_id', $classId)
            ->where('ei.subject_id', $subjectId)
            ->where('ei.year', $year)
            ->when($term, fn ($q) => $q->where('ei.term', $term))
            ->whereNotNull('ei.sub_strand_id')
            ->whereNotNull('es.level')
            ->whereIn('es.student_id', $ids)
            ->get(['es.student_id', 'ei.sub_strand_id', 'es.level', 'ei.evidence_date as dated']);

        // 3. Lessons the teacher flagged for follow-up
        $lessons = LessonRecord::where('school_class_id', $classId)
            ->where('subject_id', $subjectId)
            ->where('year', $year)
            ->when($term, fn ($q) => $q->where('term', $term))
            ->where('follow_up_needed', true)
            ->where('status', '!=', 'not_delivered')
            ->whereNotNull('sub_strand_id')
            ->get(['id', 'sub_strand_id', 'lesson_date', 'section_id', 'follow_up']);

        // 4. Learners who were absent on those days
        $absent = collect();

        if ($lessons->isNotEmpty()) {
            $dates = $lessons->map(fn ($l) => $l->lesson_date->toDateString())->unique()->values()->all();

            $absent = DB::table('attendance_records as ar')
                ->join('attendances as att', 'att.id', '=', 'ar.attendance_id')
                ->whereIn('att.section_id', $sectionIds)
                ->where('ar.status', 'absent')
                ->whereIn('ar.student_id', $ids)
                ->where(function ($q) use ($dates) {
                    foreach ($dates as $date) {
                        $q->orWhereDate('att.date', $date);
                    }
                })
                ->get(['ar.student_id', 'att.section_id', 'att.date']);
        }

        $timeline = [];

        foreach ($assessments as $r) {
            $timeline[(int) $r->sub_strand_id][(int) $r->student_id][] = [
                'level' => $r->level, 'at' => substr((string) $r->dated, 0, 10), 'src' => 'assessment',
            ];
        }

        foreach ($evidence as $r) {
            $timeline[(int) $r->sub_strand_id][(int) $r->student_id][] = [
                'level' => $r->level, 'at' => substr((string) $r->dated, 0, 10), 'src' => 'evidence',
            ];
        }

        $missed = [];

        foreach ($lessons as $lesson) {
            $day = $lesson->lesson_date->toDateString();

            foreach ($absent as $a) {
                if (substr((string) $a->date, 0, 10) !== $day) {
                    continue;
                }

                if ($lesson->section_id && (int) $lesson->section_id !== (int) $a->section_id) {
                    continue;
                }

                $missed[(int) $lesson->sub_strand_id][(int) $a->student_id][$lesson->id] = $day;
            }
        }

        $rows = collect();
        $subs = array_unique(array_merge(array_keys($timeline), array_keys($missed)));

        foreach ($subs as $sub) {
            $learnerIds = array_unique(array_merge(
                array_keys($timeline[$sub] ?? []),
                array_keys($missed[$sub] ?? [])
            ));

            foreach ($learnerIds as $sid) {
                $student = $students->get($sid);

                if (! $student) {
                    continue;
                }

                // Oldest first; on the same day an assessment counts as the latest
                $items = collect($timeline[$sub][$sid] ?? [])
                    ->sortBy(fn ($i) => $i['at'] . ($i['src'] === 'assessment' ? 'b' : 'a'))
                    ->values();

                $assessed = $items->where('src', 'assessment');
                $evid     = $items->where('src', 'evidence');
                $below    = fn ($list, string $band) => $list->filter(fn ($i) => self::band($i['level']) === $band)->count();

                $missedDates = array_values($missed[$sub][$sid] ?? []);
                $missedCount = count($missedDates);
                $lastMissed  = $missedDates ? max($missedDates) : null;
                $latest      = $items->last();

                $score = $below($assessed, 'BE') * self::W_BE_ASSESSMENT
                    + $below($assessed, 'AE') * self::W_AE_ASSESSMENT
                    + $below($evid, 'BE') * self::W_BE_EVIDENCE
                    + $below($evid, 'AE') * self::W_AE_EVIDENCE
                    + min($missedCount, self::MAX_MISSED) * self::W_MISSED_LESSON;

                $belowCount = $below($assessed, 'BE') + $below($assessed, 'AE') + $below($evid, 'BE') + $below($evid, 'AE');

                // Doing well since the trouble (and since any lesson they missed): no longer a concern
                $recovered = $latest
                    && in_array(self::band($latest['level']), ['EE', 'ME'], true)
                    && (! $lastMissed || $latest['at'] >= $lastMissed);

                $flag = ! $recovered && ($belowCount > 0 || $missedCount > 0);

                $priority = ($latest && self::band($latest['level']) === 'BE') || $score >= self::HIGH
                    ? 'high'
                    : ($score >= self::MEDIUM ? 'medium' : 'low');

                $parts = [];
                $aLevels = $assessed->filter(fn ($i) => in_array(self::band($i['level']), ['AE', 'BE'], true))->pluck('level')->all();
                $eLevels = $evid->filter(fn ($i) => in_array(self::band($i['level']), ['AE', 'BE'], true))->pluck('level')->all();

                if ($aLevels) {
                    $parts[] = 'Assessments below expectations: ' . implode(', ', $aLevels);
                }

                if ($eLevels) {
                    $parts[] = 'Evidence rated below expectations: ' . implode(', ', $eLevels);
                }

                if ($missedCount) {
                    $parts[] = 'Absent for ' . $missedCount . ' lesson' . ($missedCount === 1 ? '' : 's')
                        . ' flagged for follow-up (' . collect($missedDates)->map(fn ($d) => Carbon::parse($d)->format('d M'))->implode(', ') . ')';
                }

                $rows->push([
                    'sub'          => (int) $sub,
                    'student_id'   => (int) $sid,
                    'student'      => $student,
                    'assess'       => $assessed->pluck('level')->all(),
                    'evidence'     => $evid->pluck('level')->all(),
                    'missed'       => $missedCount,
                    'missed_dates' => $missedDates,
                    'score'        => $score,
                    'priority'     => $priority,
                    'latest'       => $latest['level'] ?? null,
                    'latest_src'   => $latest['src'] ?? null,
                    'latest_at'    => $latest['at'] ?? null,
                    'recovered'    => (bool) $recovered,
                    'flag'         => (bool) $flag,
                    'reason'       => Str::limit(implode('; ', $parts), 480, ''),
                ]);
            }
        }

        return ['rows' => $rows, 'students' => $students, 'lessons' => $lessons];
    }

    /* ================================================================
     |  Topics: each sub-strand with its performance and what needs doing
     * ================================================================ */

    /**
     * @return array{topics: Collection, signals: array}
     */
    public static function topics(int $classId, int $subjectId, int $year, ?int $term, ?array $scope): array
    {
        $signals = self::signals($classId, $subjectId, $year, $term);

        $f = ['year' => $year, 'term' => $term, 'class_id' => $classId, 'section_id' => null, 'subject_id' => $subjectId];

        $performance = Analysis::aggregate($f, $scope, ['sub' => 'a.sub_strand_id'])
            ->filter(fn ($g) => $g['sub'] !== null)
            ->keyBy(fn ($g) => (int) $g['sub']);

        $lessons = $signals['lessons']->groupBy('sub_strand_id');
        $flagged = $signals['rows']->where('flag', true)->groupBy('sub');

        $groups = RemedialGroup::whereIn('status', ['planned', 'active'])
            ->where('school_class_id', $classId)
            ->where('subject_id', $subjectId)
            ->get()
            ->groupBy('sub_strand_id');

        $strands = Strand::with('subStrands')
            ->where('subject_id', $subjectId)
            ->where(fn ($q) => $q->whereNull('school_class_id')->orWhere('school_class_id', $classId))
            ->orderBy('sort_order')
            ->get();

        $topics = collect();

        foreach ($strands as $strand) {
            foreach ($strand->subStrands as $sub) {
                $perf     = $performance->get($sub->id);
                $learners = $flagged->get($sub->id, collect());
                $taught   = $lessons->get($sub->id, collect());
                $status   = $perf['status'] ?? null;

                $topics->push([
                    'strand'          => $strand,
                    'sub'             => $sub,
                    'perf'            => $perf,
                    'status'          => $status,
                    'flagged_lessons' => $taught->count(),
                    'last_flagged'    => $taught->max('lesson_date'),
                    'learners'        => $learners->count(),
                    'high'            => $learners->where('priority', 'high')->count(),
                    'groups'          => $groups->get($sub->id, collect())->count(),
                    'relevant'        => $learners->isNotEmpty() || $taught->isNotEmpty() || in_array($status, ['concern', 'watch'], true),
                    'need'            => ($status === 'concern' ? 3000 : ($status === 'watch' ? 2000 : 0))
                        + $learners->count() * 10 + $taught->count(),
                ]);
            }
        }

        return ['topics' => $topics->sortByDesc('need')->values(), 'signals' => $signals];
    }

    /* ================================================================
     |  Progress of a group
     * ================================================================ */

    /**
     * Each member's latest level in the group's sub-strand since the group began.
     *
     * @return array<int, array{level: string, src: string, at: string}>
     */
    public static function standing(RemedialGroup $group, array $studentIds): array
    {
        if (! $group->sub_strand_id || ! $studentIds) {
            return [];
        }

        $since = ($group->start_date ?? $group->created_at)->toDateString();

        $assessed = DB::table('assessment_results as r')
            ->join('assessments as a', 'a.id', '=', 'r.assessment_id')
            ->where('a.subject_id', $group->subject_id)
            ->where('a.school_class_id', $group->school_class_id)
            ->where('a.sub_strand_id', $group->sub_strand_id)
            ->whereDate('a.assessed_on', '>=', $since)
            ->whereNotNull('r.level')
            ->whereIn('r.student_id', $studentIds)
            ->get(['r.student_id', 'r.level', 'a.assessed_on as dated']);

        $evidence = DB::table('evidence_student as es')
            ->join('evidence_items as ei', 'ei.id', '=', 'es.evidence_item_id')
            ->where('ei.subject_id', $group->subject_id)
            ->where('ei.school_class_id', $group->school_class_id)
            ->where('ei.sub_strand_id', $group->sub_strand_id)
            ->whereDate('ei.evidence_date', '>=', $since)
            ->whereNotNull('es.level')
            ->whereIn('es.student_id', $studentIds)
            ->get(['es.student_id', 'es.level', 'ei.evidence_date as dated']);

        $latest = [];

        $consider = function ($row, string $src) use (&$latest) {
            $at  = substr((string) $row->dated, 0, 10);
            $key = $at . ($src === 'assessment' ? 'b' : 'a');
            $sid = (int) $row->student_id;

            if (! isset($latest[$sid]) || $key >= $latest[$sid]['key']) {
                $latest[$sid] = ['level' => $row->level, 'src' => $src, 'at' => $at, 'key' => $key];
            }
        };

        foreach ($assessed as $row) {
            $consider($row, 'assessment');
        }

        foreach ($evidence as $row) {
            $consider($row, 'evidence');
        }

        return array_map(fn ($x) => ['level' => $x['level'], 'src' => $x['src'], 'at' => $x['at']], $latest);
    }

    /**
     * improved, same or needs_more, or null when nothing has been re-assessed.
     */
    public static function suggestOutcome(?string $baseline, ?array $standing): ?string
    {
        if (! $standing) {
            return null;
        }

        $now = self::rank($standing['level']);

        if ($now === null) {
            return null;
        }

        if ($now >= self::RANK['ME']) {
            return 'improved';
        }

        $before = self::rank($baseline);

        if ($before === null) {
            return 'same';
        }

        return $now > $before ? 'improved' : ($now === $before ? 'same' : 'needs_more');
    }

    /* ================================================================
     |  For the headteacher
     * ================================================================ */

    /**
     * Groups running now, and topics needing attention that nobody is supporting yet.
     */
    public static function overview(): array
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $open = RemedialGroup::whereIn('status', ['planned', 'active'])->get();

        $f       = ['year' => $year, 'term' => $term, 'class_id' => null, 'section_id' => null, 'subject_id' => null];
        $lookups = Analysis::lookups();
        $covered = $open->map(fn ($g) => $g->school_class_id . '-' . $g->sub_strand_id)->flip();

        $gaps = Analysis::topics($f, null)['concern']
            ->where('status', 'concern')
            ->filter(fn ($g) => ! $covered->has($g['class'] . '-' . $g['sub']))
            ->map(function ($g) use ($lookups) {
                $sub = $lookups['subs']->get($g['sub']);

                return $g + [
                    'sub_model'     => $sub,
                    'subject_model' => $sub?->strand?->subject_id ? $lookups['subjects']->get($sub->strand->subject_id) : null,
                    'class_model'   => $lookups['classes']->get($g['class']),
                ];
            })
            ->values();

        return [
            'term'      => $term,
            'year'      => $year,
            'running'   => $open->where('status', 'active')->count(),
            'planned'   => $open->where('status', 'planned')->count(),
            'supported' => RemedialMember::whereIn('remedial_group_id', $open->pluck('id'))->where('status', 'supported')->count(),
            'improved'  => RemedialMember::where('status', 'improved')
                ->whereHas('group', fn ($q) => $q->where('year', $year))->count(),
            'gaps'      => $gaps,
        ];
    }
}