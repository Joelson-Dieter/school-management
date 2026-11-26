<?php

namespace App\Support;

use App\Models\Assessment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\SubStrand;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Analysis
{
    /** Fewest results before a topic or learner is judged */
    public const MIN_RESULTS = 3;

    /** % of results at ME or above: below this a topic "needs attention" */
    public const CONCERN = 50;

    /** Below this a topic is on "watch" */
    public const WATCH = 70;

    public const BANDS = [
        'EE' => 'Exceeding',
        'ME' => 'Meeting',
        'AE' => 'Approaching',
        'BE' => 'Below',
    ];

    /** status => [label, badge class] */
    public const STATUS = [
        'concern' => ['Needs attention', 'sm-badge-active'],
        'watch'   => ['Watch', 'sm-badge-transferred'],
        'ontrack' => ['On track', 'sm-badge-graduated'],
        'low'     => ['Too few results', 'sm-badge-suspended'],
    ];

    /* ================================================================
     |  Access and filters
     * ================================================================ */

    /**
     * null means the whole school. For a teacher: the grade and learning area
     * pairs they teach, plus every learning area in grades where they are class teacher.
     */
    public static function scopeFor(User $user): ?array
    {
        if ($user->hasAnyRole(['admin', 'headteacher'])) {
            return null;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();
        abort_unless($teacher, 403, 'Your account has no teacher profile.');

        return [
            'pairs' => TeacherAssignment::where('teacher_id', $teacher->id)
                ->get(['school_class_id', 'subject_id'])
                ->map(fn ($a) => [(int) $a->school_class_id, (int) $a->subject_id])
                ->unique(fn ($p) => $p[0] . '-' . $p[1])
                ->values()
                ->all(),
            'classes' => Section::where('class_teacher_id', $teacher->id)
                ->pluck('school_class_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all(),
        ];
    }

    public static function allows(?array $scope, int $classId, int $subjectId): bool
    {
        if ($scope === null || in_array($classId, $scope['classes'], true)) {
            return true;
        }

        foreach ($scope['pairs'] as [$class, $subject]) {
            if ($class === $classId && $subject === $subjectId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Grades this user may analyse, with their sections loaded.
     */
    public static function classesFor(?array $scope): Collection
    {
        $query = SchoolClass::with('sections');

        if ($scope !== null) {
            $ids = collect($scope['pairs'])->pluck(0)->merge($scope['classes'])->unique()->values();
            $query->whereIn('id', $ids);
        }

        return $query->get()->sortBy('name', SORT_NATURAL)->values();
    }

    /**
     * Read year, term, grade and section from the request.
     * No term in the URL means the current term; an empty term means all terms.
     */
    public static function filters(Request $request, Collection $classes): array
    {
        [$defaultTerm, $defaultYear] = FeeBilling::defaultPeriod();

        $term = $request->has('term')
            ? ($request->filled('term') ? max(1, min(3, (int) $request->input('term'))) : null)
            : $defaultTerm;

        $year = $request->filled('year')
            ? max(2020, min(2100, (int) $request->input('year')))
            : $defaultYear;

        $class = $request->filled('school_class_id')
            ? $classes->firstWhere('id', (int) $request->input('school_class_id'))
            : null;

        $section = ($class && $request->filled('section_id'))
            ? $class->sections->firstWhere('id', (int) $request->input('section_id'))
            : null;

        return [
            'year'       => $year,
            'term'       => $term,
            'class_id'   => $class?->id,
            'section_id' => $section?->id,
            'subject_id' => null,
        ];
    }

    /**
     * The filters as URL query values (empty string = "all").
     */
    public static function query(array $f): array
    {
        return [
            'year'            => $f['year'],
            'term'            => $f['term'] ?? '',
            'school_class_id' => $f['class_id'] ?? '',
            'section_id'      => $f['section_id'] ?? '',
        ];
    }

    public static function years(): Collection
    {
        return Assessment::select('year')->distinct()->pluck('year')
            ->push(now()->year)
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();
    }

    /**
     * Records to turn ids into names.
     */
    public static function lookups(): array
    {
        return [
            'subjects' => Subject::get()->keyBy('id'),
            'classes'  => SchoolClass::get()->keyBy('id'),
            'sections' => Section::with('schoolClass')->get()->keyBy('id'),
            'subs'     => SubStrand::with('strand')->get()->keyBy('id'),
        ];
    }

    /* ================================================================
     |  Aggregation
     * ================================================================ */

    /**
     * Level counts grouped by the given columns, as ['alias' => 'table.column'].
     * With no grouping the whole selection is returned as a single group.
     *
     * Each group holds: n, bands (EE/ME/AE/BE counts), learners, assessments,
     * meeting (% at ME or above), below (% at BE) and status.
     */
    public static function aggregate(array $f, ?array $scope, array $groupBy = []): Collection
    {
        $aliases = array_keys($groupBy);
        $columns = array_values($groupBy);

        $select = [];
        foreach ($groupBy as $alias => $column) {
            $select[] = "{$column} as {$alias}";
        }

        $levels = self::base($f, $scope)
            ->select(array_merge($select, ['r.level as level', DB::raw('count(*) as total')]))
            ->groupBy(array_merge($columns, ['r.level']))
            ->get();

        $distinct = self::base($f, $scope)
            ->select(array_merge($select, [
                DB::raw('count(distinct r.student_id) as learners'),
                DB::raw('count(distinct r.assessment_id) as assessments'),
            ]))
            ->when($columns, fn ($q) => $q->groupBy($columns))
            ->get()
            ->keyBy(fn ($row) => self::key($row, $aliases));

        $groups = [];

        foreach ($levels as $row) {
            $key = self::key($row, $aliases);

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'key'         => $key,
                    'n'           => 0,
                    'bands'       => ['EE' => 0, 'ME' => 0, 'AE' => 0, 'BE' => 0],
                    'learners'    => 0,
                    'assessments' => 0,
                ];

                foreach ($aliases as $alias) {
                    $groups[$key][$alias] = $row->{$alias};
                }
            }

            $band = substr((string) $row->level, 0, 2);

            if (isset($groups[$key]['bands'][$band])) {
                $groups[$key]['bands'][$band] += (int) $row->total;
                $groups[$key]['n']            += (int) $row->total;
            }
        }

        return collect($groups)->map(function ($g, $key) use ($distinct) {
            $d = $distinct->get($key);

            $g['learners']    = (int) ($d->learners ?? 0);
            $g['assessments'] = (int) ($d->assessments ?? 0);

            return self::finish($g);
        })->values();
    }

    /**
     * Sub-strand topics, per grade, split into those needing attention and the strongest.
     *
     * @return array{concern: Collection, strong: Collection}
     */
    public static function topics(array $f, ?array $scope): array
    {
        $all = self::aggregate($f, $scope, ['sub' => 'a.sub_strand_id', 'class' => 'a.school_class_id'])
            ->filter(fn ($g) => $g['sub'] !== null && $g['n'] >= self::MIN_RESULTS);

        return [
            'concern' => $all->whereIn('status', ['concern', 'watch'])
                ->sortBy([['meeting', 'asc'], ['n', 'desc']])->values(),
            'strong'  => $all->where('status', 'ontrack')
                ->sortBy([['meeting', 'desc'], ['n', 'desc']])->values(),
        ];
    }

    /**
     * Active learners with at least MIN_RESULTS results where fewer than half
     * are at ME or above. Weakest first.
     */
    public static function learnersNeedingSupport(array $f, ?array $scope): Collection
    {
        $rows = self::base($f, $scope)
            ->where('s.status', 'active')
            ->select('r.student_id as student', 'r.level as level', DB::raw('count(*) as total'))
            ->groupBy('r.student_id', 'r.level')
            ->get()
            ->groupBy('student');

        $found = $rows->map(function ($levels, $studentId) {
            $bands = ['EE' => 0, 'ME' => 0, 'AE' => 0, 'BE' => 0];

            foreach ($levels as $row) {
                $band = substr((string) $row->level, 0, 2);

                if (isset($bands[$band])) {
                    $bands[$band] += (int) $row->total;
                }
            }

            $n = array_sum($bands);

            return [
                'student_id' => (int) $studentId,
                'n'          => $n,
                'bands'      => $bands,
                'meeting'    => $n ? (int) round(($bands['EE'] + $bands['ME']) / $n * 100) : 0,
                'below'      => $n ? (int) round($bands['BE'] / $n * 100) : 0,
            ];
        })
            ->filter(fn ($l) => $l['n'] >= self::MIN_RESULTS && $l['meeting'] < self::CONCERN)
            ->sortBy([['meeting', 'asc'], ['below', 'desc']])
            ->values();

        if ($found->isEmpty()) {
            return $found;
        }

        $students = Student::with('section.schoolClass')
            ->whereIn('id', $found->pluck('student_id'))
            ->get()
            ->keyBy('id');

        return $found
            ->map(function ($l) use ($students) {
                $l['student'] = $students->get($l['student_id']);

                return $l;
            })
            ->filter(fn ($l) => $l['student'])
            ->values();
    }

    /**
     * Performance in each term of the selected year.
     */
    public static function termTrend(array $f, ?array $scope): Collection
    {
        return self::aggregate(array_merge($f, ['term' => null]), $scope, ['term' => 'a.term'])
            ->sortBy('term')
            ->values();
    }

    public static function status(?int $meeting, int $n): string
    {
        if ($meeting === null || $n < self::MIN_RESULTS) {
            return 'low';
        }

        if ($meeting < self::CONCERN) {
            return 'concern';
        }

        return $meeting < self::WATCH ? 'watch' : 'ontrack';
    }

    /* ================================================================
     |  Internals
     * ================================================================ */

    private static function base(array $f, ?array $scope): Builder
    {
        $q = DB::table('assessment_results as r')
            ->join('assessments as a', 'a.id', '=', 'r.assessment_id')
            ->join('students as s', 's.id', '=', 'r.student_id')
            ->whereNotNull('r.level')
            ->where('a.year', $f['year']);

        if (! empty($f['term'])) {
            $q->where('a.term', $f['term']);
        }
        if (! empty($f['class_id'])) {
            $q->where('a.school_class_id', $f['class_id']);
        }
        if (! empty($f['section_id'])) {
            $q->where('s.section_id', $f['section_id']);
        }
        if (! empty($f['subject_id'])) {
            $q->where('a.subject_id', $f['subject_id']);
        }

        if ($scope !== null) {
            $q->where(function ($w) use ($scope) {
                $any = false;

                foreach ($scope['pairs'] as [$class, $subject]) {
                    $w->orWhere(fn ($x) => $x->where('a.school_class_id', $class)->where('a.subject_id', $subject));
                    $any = true;
                }

                if ($scope['classes']) {
                    $w->orWhereIn('a.school_class_id', $scope['classes']);
                    $any = true;
                }

                if (! $any) {
                    $w->whereRaw('1 = 0');
                }
            });
        }

        return $q;
    }

    private static function key(object $row, array $aliases): string
    {
        return implode('|', array_map(fn ($alias) => (string) ($row->{$alias} ?? ''), $aliases));
    }

    private static function finish(array $g): array
    {
        $n = $g['n'];

        $g['meeting'] = $n > 0 ? (int) round(($g['bands']['EE'] + $g['bands']['ME']) / $n * 100) : null;
        $g['below']   = $n > 0 ? (int) round($g['bands']['BE'] / $n * 100) : null;
        $g['status']  = self::status($g['meeting'], $n);

        return $g;
    }
}