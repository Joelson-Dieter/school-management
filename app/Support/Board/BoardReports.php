<?php

namespace App\Support\Board;

use App\Models\AssetLocation;
use App\Models\Expense;
use App\Models\FeedingEnrolment;
use App\Models\IncomePayer;
use App\Models\MaintenanceJob;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Support\Analysis;
use App\Support\Assets\Assets;
use App\Support\Donors\Giving;
use App\Support\Donors\Sponsors;
use App\Support\ReportCard;
use App\Support\Stores\Feeding;
use App\Support\Welfare\Welfare;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Board reports are totals only. They never carry a learner's name, and anonymous donors stay anonymous.
 * Each report is: title, subtitle, kpis, sections (a heading and a table) and notes.
 */
class BoardReports
{
    public const TYPES = [
        'enrolment'   => 'Enrolment and attendance',
        'academic'    => 'Academic performance',
        'welfare'     => 'Learner welfare (summary)',
        'fundraising' => 'Fundraising and sponsorship',
        'assets'      => 'Assets and maintenance',
        'feeding'     => 'Feeding programme',
    ];

    public static function build(string $type, int $term, int $year): array
    {
        return match ($type) {
            'enrolment'   => self::enrolment($term, $year),
            'academic'    => self::academic($term, $year),
            'welfare'     => self::welfare($term, $year),
            'fundraising' => self::fundraising($term, $year),
            'assets'      => self::assets($term, $year),
            'feeding'     => self::feeding($term, $year),
            default       => throw new InvalidArgumentException('Unknown report.'),
        };
    }

    private static function m($v): string { return number_format((float) $v, 2); }
    private static function pct($v): string { return $v === null ? '-' : $v . '%'; }
    private static function kpi(string $label, $value, ?string $sub = null): array { return ['label' => $label, 'value' => (string) $value, 'sub' => $sub]; }

    private static function section(string $heading, array $columns, array $rows, ?string $note = null, ?array $total = null): array
    {
        return ['heading' => $heading, 'columns' => $columns, 'rows' => $rows, 'note' => $note, 'total' => $total];
    }

    private static function head(string $title, int $term, int $year): array
    {
        return ['title' => $title, 'subtitle' => "Term {$term}, {$year}", 'kpis' => [], 'sections' => [], 'notes' => []];
    }

    /* ================================================================ */

    private static function enrolment(int $term, int $year): array
    {
        [$from, $to] = ReportCard::termDates($term, $year);

        $until = $to->isFuture() ? today() : $to->copy()->startOfDay();

        $rows = DB::table('students as s')->join('sections as sc', 'sc.id', '=', 's.section_id')->join('school_classes as c', 'c.id', '=', 'sc.school_class_id')->where('s.status', 'active')
            ->selectRaw("c.id as cid, c.name as name, count(*) as n, sum(s.gender = 'female') as girls, sum(s.gender = 'male') as boys")->groupBy('c.id', 'c.name')->get()
            ->sortBy('name', SORT_NATURAL)->values();

        $att = DB::table('attendance_records as ar')->join('attendances as a', 'a.id', '=', 'ar.attendance_id')->join('sections as sc', 'sc.id', '=', 'a.section_id')
            ->whereBetween('a.date', [$from->toDateString(), $until->toDateString()])
            ->selectRaw("sc.school_class_id as cid, count(*) as total, sum(ar.status in ('present', 'late')) as here")->groupBy('sc.school_class_id')->get()->keyBy('cid');

        $rate = fn ($r) => $r && (int) $r->total > 0 ? (int) round($r->here / $r->total * 100) : null;

        $all   = (int) $rows->sum('n');
        $girls = (int) $rows->sum('girls');
        $total = (int) $att->sum('total');

        $d = self::head('Enrolment and attendance', $term, $year);

        $d['kpis'] = [
            self::kpi('Active learners', number_format($all)),
            self::kpi('Girls', $all > 0 ? round($girls / $all * 100) . '%' : '-', number_format($girls) . ' girls, ' . number_format($all - $girls) . ' boys'),
            self::kpi('Average attendance', self::pct($total > 0 ? (int) round($att->sum('here') / $total * 100) : null), 'this term'),
            self::kpi('Grades', $rows->count()),
        ];

        $d['sections'][] = self::section('Learners and attendance by grade', [['Grade', 'l'], ['Learners', 'n'], ['Girls', 'n'], ['Boys', 'n'], ['Attendance', 'n']],
            $rows->map(fn ($r) => [$r->name, number_format($r->n), number_format($r->girls), number_format($r->boys), self::pct($rate($att->get($r->cid)))])->all(),
            null, ['Total', number_format($all), number_format($girls), number_format($all - $girls), self::pct($total > 0 ? (int) round($att->sum('here') / $total * 100) : null)]);

        $d['notes'] = ['Learner counts are as at the day this report was prepared. Attendance is the share of marked days present or late, from the start of the term to ' . $until->format('j F Y') . '.'];

        return $d;
    }

    private static function academic(int $term, int $year): array
    {
        $f = ['year' => $year, 'term' => $term, 'class_id' => null, 'section_id' => null, 'subject_id' => null];

        $overall = Analysis::aggregate($f, null)->first();
        $grades  = Analysis::aggregate($f, null, ['class' => 'a.school_class_id']);
        $areas   = Analysis::aggregate($f, null, ['subject' => 'a.subject_id']);

        $classes  = SchoolClass::pluck('name', 'id');
        $subjects = Subject::pluck('name', 'id');

        $band = fn ($g, $code) => number_format((int) ($g['bands'][$code] ?? 0));
        $line = fn ($g, $name) => [$name, number_format((int) $g['n']), self::pct($g['meeting']), self::pct($g['below']), $band($g, 'EE'), $band($g, 'ME'), $band($g, 'AE'), $band($g, 'BE')];

        $cols = [['', 'l'], ['Results', 'n'], ['Meeting or above', 'n'], ['Below', 'n'], ['EE', 'n'], ['ME', 'n'], ['AE', 'n'], ['BE', 'n']];

        $d = self::head('Academic performance', $term, $year);

        $d['kpis'] = [
            self::kpi('Results recorded', $overall ? number_format((int) $overall['n']) : '-'),
            self::kpi('Meeting or above expectation', $overall ? self::pct($overall['meeting']) : '-', 'EE and ME'),
            self::kpi('Below expectation', $overall ? self::pct($overall['below']) : '-', 'BE'),
            self::kpi('Learning areas', $areas->count()),
        ];

        $d['sections'][] = self::section('By grade', array_merge([['Grade', 'l']], array_slice($cols, 1)),
            $grades->sortBy(fn ($g) => $classes[$g['class']] ?? '', SORT_NATURAL)->map(fn ($g) => $line($g, $classes[$g['class']] ?? 'Grade'))->values()->all());

        $d['sections'][] = self::section('By learning area, weakest first', array_merge([['Learning area', 'l']], array_slice($cols, 1)),
            $areas->sortBy('meeting')->map(fn ($g) => $line($g, $subjects[$g['subject']] ?? 'Learning area'))->values()->all());

        $d['notes'] = ['Levels follow the Competency Based Curriculum: EE exceeding expectation, ME meeting expectation, AE approaching expectation, BE below expectation.',
            'Figures count assessment results recorded this term. No individual learner is shown.'];

        return $d;
    }

    private static function welfare(int $term, int $year): array
    {
        $r    = Welfare::report(true);
        $show = $r['show'];

        $d = self::head('Learner welfare (summary)', $term, $year);

        $d['kpis'] = [
            self::kpi('Open cases', $show($r['open'])),
            self::kpi('Learners supported now', $show($r['learners'])),
            self::kpi('Reviews overdue', $show($r['overdue'])),
            self::kpi('Cases ever opened', $show($r['total'])),
        ];

        $d['sections'][] = self::section('Cases by kind', [['Kind', 'l'], ['Cases', 'n']], collect($r['category'])->map(fn ($c) => [$c['label'], $show($c['n'])])->values()->all());
        $d['sections'][] = self::section('Cases by confidentiality level', [['Level', 'l'], ['Cases', 'n']], collect($r['level'])->map(fn ($n, $k) => [ucfirst($k), $show((int) $n)])->values()->all());
        $d['sections'][] = self::section('Cases by priority', [['Priority', 'l'], ['Cases', 'n']], collect($r['priority'])->map(fn ($n, $k) => [ucfirst($k), $show((int) $n)])->values()->all());
        $d['sections'][] = self::section('Term by term', [['Term', 'l'], ['Concerns raised', 'n'], ['Cases opened', 'n'], ['Cases closed', 'n']],
            collect($r['terms'])->map(fn ($t) => [$t['label'], $show($t['concerns']), $show($t['opened']), $show($t['closed'])])->all());
        $d['sections'][] = self::section('How quickly', [['Measure', 'l'], ['Average', 'n']], [
            ['Time for a concern to be reviewed', $r['avg_triage'] !== null ? $r['avg_triage'] . ' hours' : 'No data yet'],
            ['Length of a closed case', $r['avg_close'] !== null ? $r['avg_close'] . ' days' : 'No data yet'],
        ]);

        $d['notes'] = ['This summary contains numbers only. No learner, family or member of staff is named, and nothing about an individual case is shown.',
            'To protect learners, any number of one or two is shown as "<3".'];

        return $d;
    }

    private static function fundraising(int $term, int $year): array
    {
        $sum = fn (int $y) => round((float) Giving::receipts()->whereYear('r.received_on', $y)->sum('r.amount'), 2);

        $bySource = Giving::receipts()->whereYear('r.received_on', $year)->selectRaw('s.name, sum(r.amount) as total')->groupBy('s.id', 's.name')->orderByDesc('total')->get();

        $byCampaign = DB::table('income_receipts as r')->join('incomes as i', 'i.id', '=', 'r.income_id')->join('donor_campaigns as c', 'c.id', '=', 'i.campaign_id')
            ->where('r.status', 'valid')->whereYear('r.received_on', $year)->selectRaw('c.name, sum(r.amount) as total')->groupBy('c.id', 'c.name')->orderByDesc('total')->get();

        $top   = Giving::receipts()->whereYear('r.received_on', $year)->whereNotNull('i.income_payer_id')->selectRaw('i.income_payer_id as pid, sum(r.amount) as total')->groupBy('i.income_payer_id')->orderByDesc('total')->limit(10)->get();
        $names = IncomePayer::whereIn('id', $top->pluck('pid'))->get()->keyBy('id');

        $stats = Giving::stats();
        $snap  = Sponsors::snapshot();

        $thisYear = $sum($year);
        $lastYear = $sum($year - 1);

        $programmes = DB::table('sponsorship_programmes as p')->join('income_payers as py', 'py.id', '=', 'p.income_payer_id')
            ->leftJoin('sponsorships as s', fn ($j) => $j->on('s.programme_id', '=', 'p.id')->where('s.status', 'active'))
            ->selectRaw('p.id, p.name, py.name as sponsor, py.recognition, count(s.id) as learners')->groupBy('p.id', 'p.name', 'py.name', 'py.recognition')->orderBy('p.name')->get();

        $terms = DB::table('sponsorship_terms as t')->join('sponsorships as s', 's.id', '=', 't.sponsorship_id')->where('t.year', $year)->where('t.term', $term)
            ->selectRaw('s.programme_id as pid, sum(t.due) as due, sum(t.applied) as applied')->groupBy('s.programme_id')->get()->keyBy('pid');

        $d = self::head('Fundraising and sponsorship', $term, $year);
        $d['subtitle'] = "Year {$year}, with sponsorship for Term {$term}";

        $d['kpis'] = [
            self::kpi("Raised in {$year} (KES)", self::m($thisYear), 'last year ' . self::m($lastYear)),
            self::kpi('Donors', $stats['donors'], $stats['new'] . ' new, ' . $stats['repeat'] . ' repeat'),
            self::kpi('Pledged, still to arrive (KES)', self::m($stats['pledged']), $stats['overdue'] . ' overdue'),
            self::kpi('Learners sponsored', $snap['active'], 'KES ' . self::m($snap['owed']) . ' owed by sponsors'),
        ];

        $d['sections'][] = self::section("Raised in {$year}, by source", [['Source', 'l'], ['KES', 'n']], $bySource->map(fn ($s) => [$s->name, self::m($s->total)])->all(), null, ['Total', self::m($thisYear)]);

        if ($byCampaign->isNotEmpty()) {
            $d['sections'][] = self::section('By campaign', [['Campaign', 'l'], ['KES', 'n']], $byCampaign->map(fn ($c) => [$c->name, self::m($c->total)])->all());
        }

        $d['sections'][] = self::section('Largest donors', [['Donor', 'l'], ['KES', 'n']], $top->map(fn ($t) => [isset($names[$t->pid]) ? Giving::display($names[$t->pid], true) : 'Donor', self::m($t->total)])->all(),
            'Donors who asked to be anonymous are shown as "Anonymous donor".');

        if ($programmes->isNotEmpty()) {
            $d['sections'][] = self::section("Sponsorship programmes, Term {$term}", [['Programme', 'l'], ['Sponsor', 'l'], ['Learners', 'n'], ['Due (KES)', 'n'], ['Paid (KES)', 'n']],
                $programmes->map(fn ($p) => [$p->name, $p->recognition === 'anonymous' ? 'Anonymous donor' : $p->sponsor, number_format($p->learners), self::m($terms[$p->id]->due ?? 0), self::m($terms[$p->id]->applied ?? 0)])->all());
        }

        $d['notes'] = ['Gifts and grants only. School fees and other income are in the financial statement. Sponsored learners are never named here.'];

        return $d;
    }

    private static function assets(int $term, int $year): array
    {
        [$from, $to] = ReportCard::termDates($term, $year);

        $sum  = Assets::summary();
        $snap = Assets::snapshot();

        $repairs = round((float) Expense::whereIn('status', ['approved', 'paid'])->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('category', fn ($q) => $q->where('name', 'Repairs and maintenance'))->sum('amount'), 2);

        $jobs = MaintenanceJob::where('status', 'done')->whereBetween('completed_on', [$from->toDateString(), $to->toDateString()]);

        $rooms    = AssetLocation::where('active', true)->withCount(['assets as live' => fn ($q) => $q->where('status', '!=', 'disposed')])->get()->filter(fn ($l) => $l->live > 0);
        $verified = DB::table('asset_verifications')->where('taken_on', '>=', now()->subMonths((int) config('assets.verify_months', 12))->toDateString())->distinct()->pluck('location_id');

        $d = self::head('Assets and maintenance', $term, $year);

        $d['kpis'] = [
            self::kpi('Items owned', number_format($sum['count'])),
            self::kpi('Net book value (KES)', self::m($sum['nbv']), 'cost ' . self::m($sum['cost'])),
            self::kpi('In poor or broken condition', $snap['poor']),
            self::kpi('Repairs this term (KES)', self::m($repairs), (clone $jobs)->count() . ' jobs completed'),
        ];

        $d['sections'][] = self::section('Assets by category', [['Category', 'l'], ['Items', 'n'], ['Cost', 'n'], ['Depreciation', 'n'], ['Net value', 'n']],
            collect($sum['by_category'])->map(fn ($c) => [$c['name'], number_format($c['count']), self::m($c['cost']), self::m($c['accum']), self::m($c['nbv'])])->all(),
            null, ['Total', number_format($sum['count']), self::m($sum['cost']), self::m($sum['accum']), self::m($sum['nbv'])]);

        $d['sections'][] = self::section('Condition', [['Condition', 'l'], ['Items', 'n']], collect(config('assets.conditions'))->map(fn ($c, $k) => [$c[0], number_format((int) ($sum['by_condition'][$k] ?? 0))])->values()->all());

        $d['sections'][] = self::section('Maintenance', [['Measure', 'l'], ['Number', 'n']], [
            ['Jobs reported this term', number_format(MaintenanceJob::whereBetween('reported_on', [$from->toDateString(), $to->toDateString()])->count())],
            ['Jobs completed this term', number_format((clone $jobs)->count())],
            ['Jobs open now', number_format($snap['jobs_open'])],
            ['Spent on repairs and maintenance (KES)', self::m($repairs)],
            ['Warranties ending soon', number_format($snap['warranty'])],
            ['Rooms checked against the register in the last year', $verified->intersect($rooms->pluck('id'))->count() . ' of ' . $rooms->count()],
        ]);

        $d['notes'] = ['Depreciation is a management estimate, straight-line over each category\'s useful life. It is not a tax allowance.'];

        return $d;
    }

    private static function feeding(int $term, int $year): array
    {
        $r = Feeding::report($term, $year);

        $status = FeedingEnrolment::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $d = self::head('Feeding programme', $term, $year);

        $d['kpis'] = [
            self::kpi('Learners on meals', number_format((int) $r['enrolled']), ($status['paying'] ?? 0) . ' paying, ' . ($status['free'] ?? 0) . ' free, ' . ($status['sponsored'] ?? 0) . ' sponsored'),
            self::kpi('Servings', number_format((int) $r['servings']), $r['days'] . ' days'),
            self::kpi('Cost per serving (KES)', $r['per_serving'] !== null ? number_format($r['per_serving'], 2) : '-'),
            self::kpi('Stock in stores (KES)', self::m($r['stock_value'])),
        ];

        $d['sections'][] = self::section('Does the programme pay for itself?', [['', 'l'], ['KES', 'n']], [
            ['Cost of meals served', self::m($r['cost'])],
            [$r['fees_billed'] !== null ? 'Feeding fees billed (' . $r['fee_item'] . ')' : 'Feeding fees billed', $r['fees_billed'] !== null ? self::m($r['fees_billed']) : 'Not linked to a fee item'],
            ['Wastage written off', self::m($r['wastage_value'])],
        ], 'Free and sponsored learners are fed but not billed, so a gap is expected where there are many.');

        if (! empty($r['by_month'])) {
            $d['sections'][] = self::section('By month', [['Month', 'l'], ['Servings', 'n'], ['Cost (KES)', 'n']], collect($r['by_month'])->map(fn ($m) => [$m['label'], number_format($m['servings']), self::m($m['cost'])])->all());
        }

        if (! empty($r['by_meal'])) {
            $d['sections'][] = self::section('By meal', [['Meal', 'l'], ['Servings', 'n'], ['Cost (KES)', 'n']], collect($r['by_meal'])->map(fn ($m) => [$m['name'], number_format($m['servings']), self::m($m['cost'])])->all());
        }

        $d['notes'] = ['Learners are counted, never named. Dietary and medical information is not shown.'];

        return $d;
    }
}