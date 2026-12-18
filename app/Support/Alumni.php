<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentExit;
use App\Models\StudentPromotion;
use App\Support\Mpesa\Ingest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Alumni
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'graduated'   => ['Graduated', 'sm-badge-graduated'],
        'transferred' => ['Transferred', 'sm-badge-transferred'],
    ];

    /** The year a learner left: a recorded date, else the promotion that moved them out, else the last edit */
    private const LEFT_YEAR = 'coalesce(year(ex.left_on), pr.year, year(students.updated_at))';

    /* ================================================================
     |  The list
     * ================================================================ */

    /**
     * Graduates and transferred learners with their balance, credit and year left.
     *
     * @param array $f q, status, year, class, fees (owing|credit|clear), sort
     */
    public static function query(array $f): Builder
    {
        $q = self::base();

        if (! empty($f['status'])) {
            $q->where('students.status', $f['status']);
        }

        if (($f['q'] ?? '') !== '') {
            $term = $f['q'];
            $norm = Ingest::normalize($term);

            $q->where(function ($w) use ($term, $norm) {
                $w->where('students.first_name', 'like', "%{$term}%")
                    ->orWhere('students.last_name', 'like', "%{$term}%")
                    ->orWhereRaw("concat(students.first_name, ' ', students.last_name) like ?", ["%{$term}%"])
                    ->orWhere('students.admission_no', 'like', "%{$term}%")
                    ->orWhere('students.guardian_name', 'like', "%{$term}%")
                    ->orWhere('students.guardian_phone', 'like', "%{$term}%");

                if (strlen($norm) >= 3) {
                    $w->orWhereRaw(Ingest::NORMALIZED_SQL . ' like ?', ["%{$norm}%"]);
                }
            });
        }

        if (! empty($f['year'])) {
            $q->whereRaw(self::LEFT_YEAR . ' = ?', [(int) $f['year']]);
        }

        if (! empty($f['class'])) {
            $q->whereHas('section', fn ($s) => $s->where('school_class_id', (int) $f['class']));
        }

        match ($f['fees'] ?? null) {
            'owing'  => $q->whereRaw('coalesce(bal.balance, 0) > 0'),
            'credit' => $q->whereRaw('coalesce(cr.credit, 0) > 0'),
            'clear'  => $q->whereRaw('coalesce(bal.balance, 0) = 0 and coalesce(cr.credit, 0) = 0'),
            default  => null,
        };

        match ($f['sort'] ?? 'name') {
            'left'      => $q->orderByRaw(self::LEFT_YEAR . ' desc')->orderBy('students.first_name'),
            'balance'   => $q->orderByDesc('balance')->orderBy('students.first_name'),
            'admission' => $q->orderBy('students.admission_no'),
            default     => $q->orderBy('students.first_name')->orderBy('students.last_name'),
        };

        return $q;
    }

    /**
     * Counts and money across all graduates and transferred learners.
     */
    public static function stats(): array
    {
        $row = DB::table('students')
            ->leftJoinSub(self::balances(), 'bal', 'bal.student_id', '=', 'students.id')
            ->leftJoinSub(self::credits(), 'cr', 'cr.student_id', '=', 'students.id')
            ->whereIn('students.status', array_keys(self::STATUSES))
            ->selectRaw("count(*) as total,
                coalesce(sum(students.status = 'graduated'), 0) as graduated,
                coalesce(sum(students.status = 'transferred'), 0) as transferred,
                coalesce(sum(coalesce(bal.balance, 0) > 0), 0) as owing,
                coalesce(sum(coalesce(bal.balance, 0)), 0) as owed,
                coalesce(sum(coalesce(cr.credit, 0) > 0), 0) as with_credit,
                coalesce(sum(coalesce(cr.credit, 0)), 0) as credit")
            ->first();

        return [
            'total'       => (int) $row->total,
            'graduated'   => (int) $row->graduated,
            'transferred' => (int) $row->transferred,
            'owing'       => (int) $row->owing,
            'owed'        => round((float) $row->owed, 2),
            'with_credit' => (int) $row->with_credit,
            'credit'      => round((float) $row->credit, 2),
        ];
    }

    /**
     * Years learners left, newest first.
     */
    public static function years(): Collection
    {
        return DB::table('students')
            ->leftJoinSub(self::lastPromotion(), 'pr', 'pr.student_id', '=', 'students.id')
            ->leftJoin('student_exits as ex', 'ex.student_id', '=', 'students.id')
            ->whereIn('students.status', array_keys(self::STATUSES))
            ->selectRaw('distinct ' . self::LEFT_YEAR . ' as y')
            ->orderByDesc('y')
            ->pluck('y')
            ->filter()
            ->values();
    }

    /**
     * How many terms of results each learner has, and the most recent one.
     *
     * @param  array<int,int> $ids
     * @return Collection keyed by learner id: {terms, last_term, last_year}
     */
    public static function termSummary(array $ids): Collection
    {
        if (! $ids) {
            return collect();
        }

        return DB::table('assessment_results as r')
            ->join('assessments as a', 'a.id', '=', 'r.assessment_id')
            ->whereIn('r.student_id', $ids)
            ->whereNotNull('r.level')
            ->selectRaw("r.student_id, count(distinct concat(a.year, '-', a.term)) as terms, max(a.year * 10 + a.term) as latest")
            ->groupBy('r.student_id')
            ->get()
            ->mapWithKeys(fn ($r) => [(int) $r->student_id => [
                'terms'     => (int) $r->terms,
                'last_year' => intdiv((int) $r->latest, 10),
                'last_term' => (int) $r->latest % 10,
            ]]);
    }

    /* ================================================================
     |  One learner's record
     * ================================================================ */

    /**
     * @return array{exit: ?StudentExit, left: array, fees: array, history: Collection, timeline: Collection}
     */
    public static function record(Student $student): array
    {
        return [
            'exit'     => StudentExit::with('recorder')->where('student_id', $student->id)->first(),
            'left'     => self::leftInfo($student),
            'fees'     => self::fees($student),
            'history'  => self::history($student),
            'timeline' => self::timeline($student),
        ];
    }

    /**
     * When the learner left, and how we know.
     */
    public static function leftInfo(Student $student): array
    {
        $exit  = StudentExit::where('student_id', $student->id)->first();
        $promo = StudentPromotion::where('student_id', $student->id)
            ->whereIn('action', ['graduate', 'leave'])
            ->orderByDesc('year')
            ->first();

        if ($exit?->left_on) {
            return ['source' => 'recorded', 'date' => $exit->left_on, 'year' => $exit->left_on->year, 'balance_then' => $promo?->balance];
        }

        if ($promo) {
            return ['source' => 'promotion', 'date' => null, 'year' => (int) $promo->year, 'balance_then' => $promo->balance];
        }

        return ['source' => 'estimated', 'date' => $student->updated_at, 'year' => $student->updated_at?->year, 'balance_then' => null];
    }

    /**
     * What the learner owes or is owed.
     */
    public static function fees(Student $student): array
    {
        $invoices = Invoice::where('student_id', $student->id)
            ->where('status', 'open')
            ->orderBy('year')->orderBy('term')->orderBy('id')
            ->get();

        $owing = $invoices
            ->map(fn ($i) => ['invoice' => $i, 'balance' => round((float) $i->total - (float) $i->paid, 2)])
            ->filter(fn ($row) => $row['balance'] > 0)
            ->values();

        $payments = Payment::withSum('allocations as allocated', 'amount')
            ->where('student_id', $student->id)
            ->where('status', 'valid')
            ->get();

        return [
            'owing'        => $owing,
            'balance'      => round($owing->sum('balance'), 2),
            'credit'       => round($payments->sum(fn ($p) => max(0, (float) $p->amount - (float) ($p->allocated ?? 0))), 2),
            'billed'       => round($invoices->sum(fn ($i) => (float) $i->total), 2),
            'paid'         => round($payments->sum(fn ($p) => (float) $p->amount), 2),
            'last_payment' => $payments->sortByDesc('paid_on')->first(),
        ];
    }

    /**
     * Every term the learner has results for, newest first.
     */
    public static function history(Student $student): Collection
    {
        $classes = SchoolClass::pluck('name', 'id');

        return DB::table('assessment_results as r')
            ->join('assessments as a', 'a.id', '=', 'r.assessment_id')
            ->where('r.student_id', $student->id)
            ->whereNotNull('r.level')
            ->groupBy('a.year', 'a.term', 'a.school_class_id')
            ->selectRaw("a.year, a.term, a.school_class_id as class_id, count(*) as results, count(distinct a.subject_id) as areas,
                sum(case when substr(r.level, 1, 2) in ('EE', 'ME') then 1 else 0 end) as meeting")
            ->orderByDesc('a.year')->orderByDesc('a.term')
            ->get()
            ->map(fn ($r) => [
                'year'    => (int) $r->year,
                'term'    => (int) $r->term,
                'class'   => $classes[$r->class_id] ?? 'Unknown class',
                'results' => (int) $r->results,
                'areas'   => (int) $r->areas,
                'meeting' => $r->results > 0 ? (int) round($r->meeting / $r->results * 100) : 0,
            ]);
    }

    /**
     * Moves between classes recorded by promotion.
     */
    public static function timeline(Student $student): Collection
    {
        $classes  = SchoolClass::pluck('name', 'id');
        $sections = Section::pluck('name', 'id');

        $label = fn ($classId, $sectionId) => trim(($classes[$classId] ?? '') . ' ' . ($sections[$sectionId] ?? ''));

        return StudentPromotion::where('student_id', $student->id)
            ->orderBy('year')
            ->get()
            ->map(fn ($p) => [
                'year'   => (int) $p->year,
                'action' => $p->action,
                'from'   => $label($p->from_class_id, $p->from_section_id),
                'to'     => match ($p->action) {
                    'graduate' => 'Graduated',
                    'leave'    => 'Left the school',
                    'repeat'   => 'Repeated the class',
                    default    => $label($p->to_class_id, $p->to_section_id),
                },
                'balance' => (float) $p->balance,
            ]);
    }

    /* ================================================================
     |  Internals
     * ================================================================ */

    private static function base(): Builder
    {
        return Student::query()
            ->leftJoinSub(self::balances(), 'bal', 'bal.student_id', '=', 'students.id')
            ->leftJoinSub(self::credits(), 'cr', 'cr.student_id', '=', 'students.id')
            ->leftJoinSub(self::lastPromotion(), 'pr', 'pr.student_id', '=', 'students.id')
            ->leftJoin('student_exits as ex', 'ex.student_id', '=', 'students.id')
            ->whereIn('students.status', array_keys(self::STATUSES))
            ->select('students.*')
            ->selectRaw('coalesce(bal.balance, 0) as balance')
            ->selectRaw('coalesce(cr.credit, 0) as credit')
            ->selectRaw(self::LEFT_YEAR . ' as left_year')
            ->selectRaw("case when ex.left_on is not null then 'recorded' when pr.year is not null then 'promotion' else 'estimated' end as left_source");
    }

    /** Unpaid amount on open invoices, per learner */
    private static function balances(): QueryBuilder
    {
        return DB::table('invoices')
            ->where('status', 'open')
            ->selectRaw('student_id, sum(greatest(total - paid, 0)) as balance')
            ->groupBy('student_id');
    }

    /** Money received but not applied to an invoice, per learner */
    private static function credits(): QueryBuilder
    {
        return DB::table('payments as p')
            ->leftJoinSub(
                DB::table('payment_allocations')->selectRaw('payment_id, sum(amount) as allocated')->groupBy('payment_id'),
                'al',
                'al.payment_id',
                '=',
                'p.id'
            )
            ->where('p.status', 'valid')
            ->selectRaw('p.student_id, sum(greatest(p.amount - coalesce(al.allocated, 0), 0)) as credit')
            ->groupBy('p.student_id');
    }

    /** The year each learner was moved out by a promotion */
    private static function lastPromotion(): QueryBuilder
    {
        return DB::table('student_promotions')
            ->whereIn('action', ['graduate', 'leave'])
            ->selectRaw('student_id, max(year) as year')
            ->groupBy('student_id');
    }
}