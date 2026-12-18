<?php

namespace App\Http\Controllers;

use App\Models\IncomePayer;
use App\Models\LearnerWelfareProfile;
use App\Models\Sponsorship;
use App\Models\SponsorshipProgramme;
use App\Models\SponsorshipTerm;
use App\Models\SponsorshipUpdate;
use App\Models\Student;
use App\Models\User;
use App\Support\Donors\Documents;
use App\Support\Donors\Sponsors;
use App\Support\ExpenseNotices;
use App\Support\FeeBilling;
use App\Support\Finance;
use App\Support\Welfare\Access;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class SponsorshipController extends Controller
{
    /* ================================================================
     |  Overview and programmes
     * ================================================================ */

    public function index(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        return view('sponsorships.index', [
            'programmes'  => SponsorshipProgramme::with('sponsor')->withCount(['sponsorships as active_count' => fn ($q) => $q->where('status', 'active')])->orderByRaw("field(status, 'active', 'closed')")->orderBy('name')->get(),
            'sponsorships' => Sponsorship::with(['student.section.schoolClass', 'programme.sponsor'])
                ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->whereIn('status', ['proposed', 'active', 'suspended']))
                ->when($request->input('q'), fn ($q, $s) => $q->whereHas('student', fn ($st) => $st->where('first_name', 'like', "%{$s}%")->orWhere('last_name', 'like', "%{$s}%")->orWhere('admission_no', 'like', "%{$s}%")))
                ->orderByRaw("field(status, 'proposed', 'active', 'suspended', 'ended', 'declined')")->latest('id')->paginate(20)->withQueryString(),
            'stats' => Sponsors::snapshot(), 'term' => $term, 'year' => $year,
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'fundraiser']), 'canPay' => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function programmeForm(?SponsorshipProgramme $programme = null): View
    {
        return view('sponsorships.programme_form', [
            'programme' => $programme ?? new SponsorshipProgramme(['status' => 'active', 'reporting' => 'termly', 'starts_on' => today()]), 'editing' => (bool) $programme,
            'sponsors' => IncomePayer::where('active', true)->orderBy('name')->get(['id', 'name', 'is_donor']),
        ]);
    }

    public function programmeStore(Request $request): RedirectResponse
    {
        $p = SponsorshipProgramme::create($this->programmeData($request) + ['created_by' => $request->user()->id]);

        IncomePayer::whereKey($p->income_payer_id)->where('is_donor', false)->update(['is_donor' => true]);

        return redirect()->route('sponsor.programmes.show', $p)->with('success', "Programme \"{$p->name}\" created. Propose learners to sponsor.");
    }

    public function programmeUpdate(Request $request, SponsorshipProgramme $programme): RedirectResponse
    {
        $programme->update($this->programmeData($request, $programme));

        return redirect()->route('sponsor.programmes.show', $programme)->with('success', 'Programme updated.');
    }

    public function programmeShow(Request $request, SponsorshipProgramme $programme): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $programme->load('sponsor');

        $all = SponsorshipTerm::whereHas('sponsorship', fn ($q) => $q->where('programme_id', $programme->id))->get();

        return view('sponsorships.programme', [
            'programme' => $programme, 'term' => $term, 'year' => $year,
            'sponsorships' => $programme->sponsorships()->with('student.section.schoolClass')->orderByRaw("field(status, 'proposed', 'active', 'suspended', 'ended', 'declined')")->get(),
            'totals' => ['due' => round((float) $all->sum('due'), 2), 'paid' => round((float) $all->sum('applied'), 2)],
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'fundraiser']),
        ]);
    }

    /* ================================================================
     |  A learner's sponsorship
     * ================================================================ */

    public function create(Request $request): View
    {
        $user = $request->user();

        // The welfare team (only) sees which vulnerable children have no sponsor yet, and no reason is shown to anyone else
        $candidates = Access::team($user)
            ? Student::with('section.schoolClass')->where('status', 'active')->whereIn('id', LearnerWelfareProfile::where('vulnerable', true)->select('student_id'))
                ->whereNotIn('id', Sponsorship::whereIn('status', ['proposed', 'active'])->select('student_id'))->orderBy('first_name')->limit(30)->get()
            : collect();

        [$term, $year] = FeeBilling::defaultPeriod();

        return view('sponsorships.form', [
            'programmes' => SponsorshipProgramme::with('sponsor')->where('status', 'active')->orderBy('name')->get(), 'candidates' => $candidates,
            'student' => $request->filled('student') ? Student::with('section.schoolClass')->find($request->input('student')) : null,
            'programmeId' => (int) $request->input('programme'), 'term' => $term, 'year' => $year,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'programme_id'    => ['required', 'exists:sponsorship_programmes,id'],
            'student_id'      => ['required', 'exists:students,id'],
            'amount_per_term' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'fee_percent'     => ['nullable', 'numeric', 'min:0', 'max:100'],
            'covers'          => ['nullable', 'array'],
            'covers.*'        => [Rule::in(array_keys(SponsorshipProgramme::COVERS))],
            'from_year'       => ['required', 'integer', 'between:2020,2100'],
            'from_term'       => ['required', 'integer', 'between:1,3'],
            'to_year'         => ['nullable', 'integer', 'between:2020,2100', 'required_with:to_term'],
            'to_term'         => ['nullable', 'integer', 'between:1,3', 'required_with:to_year'],
            'selection_note'  => ['nullable', 'string', 'max:3000'],
            'consent_given'   => ['nullable', 'boolean'],
            'consent_on'      => ['nullable', 'date', 'before_or_equal:today', 'required_if:consent_given,1'],
            'consent_by'      => ['nullable', 'string', 'max:120', 'required_if:consent_given,1'],
            'share_progress'  => ['nullable', 'boolean'],
            'identity'        => ['required', 'in:code,initials,first_name'],
        ], ['consent_on.required_if' => 'Enter the date the family agreed.', 'consent_by.required_if' => 'Enter who agreed (the parent or guardian).']);

        $programme = SponsorshipProgramme::findOrFail($d['programme_id']);

        if (Sponsorship::where('student_id', $d['student_id'])->where('programme_id', $programme->id)->whereIn('status', ['proposed', 'active', 'suspended'])->exists()) {
            throw ValidationException::withMessages(['student_id' => 'That learner already has a sponsorship in this programme.']);
        }

        $amount = (float) ($d['amount_per_term'] ?? 0) > 0 ? (float) $d['amount_per_term'] : (float) $programme->amount_per_learner;

        if ($amount <= 0 && (float) ($d['fee_percent'] ?? 0) <= 0) {
            throw ValidationException::withMessages(['amount_per_term' => 'Enter an amount per term, or a percentage of fees.']);
        }

        // Sharing a child's progress or name needs the family's agreement
        if (! $request->boolean('consent_given') && ($request->boolean('share_progress') || $d['identity'] !== 'code')) {
            throw ValidationException::withMessages(['share_progress' => 'Progress or names can only be shared once the family\'s agreement is recorded.']);
        }

        $s = Sponsorship::create([
            'programme_id' => $programme->id, 'student_id' => $d['student_id'], 'amount_per_term' => $amount, 'fee_percent' => ! empty($d['fee_percent']) ? $d['fee_percent'] : null,
            'covers' => ! empty($d['covers']) ? implode(',', $d['covers']) : null, 'from_year' => $d['from_year'], 'from_term' => $d['from_term'],
            'to_year' => $d['to_year'] ?? null, 'to_term' => $d['to_term'] ?? null, 'selection_note' => $d['selection_note'] ?? null,
            'consent_given' => $request->boolean('consent_given'), 'consent_on' => $d['consent_on'] ?? null, 'consent_by' => $d['consent_by'] ?? null,
            'share_progress' => $request->boolean('share_progress'), 'identity' => $d['identity'], 'status' => 'proposed', 'proposed_by' => $request->user()->id,
        ]);

        $s->update(['number' => 'SPN-' . now()->year . '-' . str_pad((string) $s->id, 5, '0', STR_PAD_LEFT)]);

        ExpenseNotices::email(Finance::approvers(), 'A sponsorship is waiting for approval', "A sponsorship has been proposed and needs approving:\n" . route('sponsor.show', $s));

        return redirect()->route('sponsor.show', $s)->with('success', "Proposed as {$s->number}. The headteacher has been asked to approve it.");
    }

    public function show(Request $request, Sponsorship $sponsorship): View
    {
        $sponsorship->load(['programme.sponsor', 'student.section.schoolClass', 'proposer', 'approver', 'terms', 'updates.writer']);

        $user = $request->user();

        return view('sponsorships.show', [
            's' => $sponsorship, 'balance' => Sponsors::feeBalance($sponsorship->student_id),
            'canApprove' => $user->hasAnyRole(['admin', 'headteacher']) && $sponsorship->status === 'proposed',
            'canManage' => $user->hasAnyRole(['admin', 'bursar', 'fundraiser']),
        ]);
    }

    public function update(Request $request, Sponsorship $sponsorship): RedirectResponse
    {
        $d = $request->validate([
            'consent_given'  => ['nullable', 'boolean'],
            'consent_on'     => ['nullable', 'date', 'before_or_equal:today', 'required_if:consent_given,1'],
            'consent_by'     => ['nullable', 'string', 'max:120', 'required_if:consent_given,1'],
            'share_progress' => ['nullable', 'boolean'],
            'identity'       => ['required', 'in:code,initials,first_name'],
            'amount_per_term' => ['nullable', 'numeric', 'min:0'],
            'fee_percent'    => ['nullable', 'numeric', 'min:0', 'max:100'],
            'to_year'        => ['nullable', 'integer', 'between:2020,2100', 'required_with:to_term'],
            'to_term'        => ['nullable', 'integer', 'between:1,3', 'required_with:to_year'],
        ]);

        if (! $request->boolean('consent_given') && ($request->boolean('share_progress') || $d['identity'] !== 'code')) {
            throw ValidationException::withMessages(['share_progress' => 'Progress or names can only be shared once the family\'s agreement is recorded.']);
        }

        $sponsorship->update([
            'consent_given' => $request->boolean('consent_given'), 'consent_on' => $d['consent_on'] ?? null, 'consent_by' => $d['consent_by'] ?? null,
            'share_progress' => $request->boolean('share_progress'), 'identity' => $d['identity'],
            'amount_per_term' => $d['amount_per_term'] ?? $sponsorship->amount_per_term, 'fee_percent' => ! empty($d['fee_percent']) ? $d['fee_percent'] : null,
            'to_year' => $d['to_year'] ?? null, 'to_term' => $d['to_term'] ?? null,
        ]);

        return back()->with('success', 'Sponsorship updated.');
    }

    public function approve(Request $request, Sponsorship $sponsorship): RedirectResponse
    {
        try {
            Sponsors::approve($sponsorship, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        ExpenseNotices::email($sponsorship->proposer ? collect([$sponsorship->proposer]) : collect(), 'Sponsorship approved', "The sponsorship you proposed was approved:\n" . route('sponsor.show', $sponsorship));

        return back()->with('success', 'Approved. Generate this term\'s dues so the sponsor can pay.');
    }

    public function decline(Request $request, Sponsorship $sponsorship): RedirectResponse
    {
        abort_unless($sponsorship->status === 'proposed', 403);

        $d = $request->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Say why it is being declined.']);

        $sponsorship->update(['status' => 'declined', 'end_reason' => $d['reason'], 'ended_on' => today()]);

        return redirect()->route('sponsor.index')->with('success', 'Declined.');
    }

    public function suspend(Sponsorship $sponsorship): RedirectResponse
    {
        abort_unless(in_array($sponsorship->status, ['active', 'suspended'], true), 403);

        $sponsorship->update(['status' => $sponsorship->status === 'active' ? 'suspended' : 'active']);

        return back()->with('success', $sponsorship->status === 'active' ? 'Sponsorship resumed.' : 'Sponsorship suspended. No new dues are created while it is suspended.');
    }

    public function end(Request $request, Sponsorship $sponsorship): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Say why it is ending.']);

        Sponsors::end($sponsorship, $d['reason']);

        return back()->with('success', 'Sponsorship ended.');
    }

    public function updateSave(Request $request, Sponsorship $sponsorship): RedirectResponse
    {
        $d = $request->validate(['year' => ['required', 'integer', 'between:2020,2100'], 'term' => ['required', 'integer', 'between:1,3'], 'note' => ['required', 'string', 'min:5', 'max:1500']]);

        SponsorshipUpdate::updateOrCreate(['sponsorship_id' => $sponsorship->id, 'year' => $d['year'], 'term' => $d['term']], ['note' => trim($d['note']), 'written_by' => $request->user()->id]);

        return back()->with('success', 'Note saved. It appears in the sponsor report only if the family agreed to share progress.');
    }

    /* ================================================================
     |  Dues and sponsor payments
     * ================================================================ */

    public function dues(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $term = max(1, min(3, (int) $request->input('term', $term)));
        $year = max(2020, min(2100, (int) $request->input('year', $year)));

        $rows = SponsorshipTerm::with(['sponsorship.student.section.schoolClass', 'sponsorship.programme.sponsor'])->where('year', $year)->where('term', $term)->get()
            ->sortBy(fn ($t) => $t->sponsorship->programme->sponsor?->name . $t->sponsorship->student->first_name)->values();

        return view('sponsorships.dues', [
            'rows' => $rows, 'term' => $term, 'year' => $year, 'canPay' => $request->user()->hasAnyRole(['admin', 'bursar']),
            'totals' => ['due' => round((float) $rows->sum('due'), 2), 'paid' => round((float) $rows->sum('applied'), 2)],
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $d = $request->validate(['year' => ['required', 'integer', 'between:2020,2100'], 'term' => ['required', 'integer', 'between:1,3']]);

        $r = Sponsors::generateDues((int) $d['year'], (int) $d['term']);

        $message = "{$r['created']} " . ($r['created'] === 1 ? 'due was' : 'dues were') . ' created for Term ' . $d['term'] . '.';

        return back()->with('success', $message)->with($r['skipped'] ? 'error' : 'noop', $r['skipped'] ? 'Skipped: ' . implode(' | ', array_slice($r['skipped'], 0, 6)) : null);
    }

    public function paymentForm(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $sponsorId = (int) $request->input('sponsor');
        $sponsor   = $sponsorId ? IncomePayer::find($sponsorId) : null;

        $rows = $sponsor
            ? SponsorshipTerm::with(['sponsorship.student.section.schoolClass', 'sponsorship.programme'])->whereIn('status', ['due', 'partial'])
                ->whereHas('sponsorship.programme', fn ($q) => $q->where('income_payer_id', $sponsor->id))->orderBy('year')->orderBy('term')->get()
                ->map(fn ($t) => ['term' => $t, 'balance' => Sponsors::feeBalance($t->sponsorship->student_id)])->sortBy(fn ($r) => $r['term']->sponsorship->student->first_name)->values()
            : collect();

        return view('sponsorships.payment', [
            'sponsors' => IncomePayer::whereIn('id', SponsorshipProgramme::select('income_payer_id'))->orderBy('name')->get(['id', 'name']),
            'sponsor' => $sponsor, 'rows' => $rows, 'methods' => Finance::METHODS,
        ]);
    }

    public function paymentStore(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'sponsor_id' => ['required', 'exists:income_payers,id'],
            'total'      => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'method'     => ['required', Rule::in(array_keys(Finance::METHODS))],
            'paid_on'    => ['required', 'date', 'before_or_equal:today'],
            'reference'  => ['nullable', 'string', 'max:40'],
            'rows'       => ['required', 'array'],
            'rows.*'     => ['nullable', 'numeric', 'min:0'],
        ], ['paid_on.before_or_equal' => 'The date received cannot be in the future.']);

        try {
            $payments = Sponsors::applyPayment(IncomePayer::findOrFail($d['sponsor_id']), $d, $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sponsor.dues')->with('success', 'Recorded KES ' . number_format((float) $d['total'], 2) . ' and applied it to ' . $payments->count() . ' ' . ($payments->count() === 1 ? 'learner\'s fee account' : 'learners\' fee accounts') . '. Each has its own fee receipt.');
    }

    /** A progress report for the sponsor, as a PDF */
    public function report(Request $request, SponsorshipProgramme $programme)
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $term = max(1, min(3, (int) $request->input('term', $term)));
        $year = max(2020, min(2100, (int) $request->input('year', $year)));

        try {
            $pdf = Documents::sponsorReport($programme, $year, $term);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        \App\Support\Audit::note('export', "Made a sponsor report PDF for {$programme->name}, term {$term} {$year}");

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="Sponsor-report-T' . $term . '-' . $year . '.pdf"']);
    }
    /** The search box on the sponsorship form */
    public function learners(Request $request)
    {
        $q = trim((string) $request->input('q'));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Student::with('section.schoolClass')->where('status', 'active')
                ->where(fn ($w) => $w->where('first_name', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%")->orWhere('admission_no', 'like', "%{$q}%")
                    ->orWhereRaw("concat(first_name, ' ', last_name) like ?", ["%{$q}%"]))
                ->orderBy('first_name')->limit(12)->get()
                ->map(fn ($s) => ['id' => $s->id, 'label' => $s->full_name . ' (' . $s->admission_no . ') · ' . trim(($s->section?->schoolClass?->name ?? '') . ' ' . ($s->section?->name ?? ''))])
        );
    }
    /* ---------------------------------------------------------------- */

    private function programmeData(Request $request, ?SponsorshipProgramme $p = null): array
    {
        $d = $request->validate([
            'name'               => ['required', 'string', 'max:150', Rule::unique('sponsorship_programmes', 'name')->ignore($p?->id)],
            'income_payer_id'    => ['required', 'exists:income_payers,id'],
            'description'        => ['nullable', 'string', 'max:3000'],
            'covers'             => ['nullable', 'array'],
            'covers.*'           => [Rule::in(array_keys(SponsorshipProgramme::COVERS))],
            'amount_per_learner' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'max_learners'       => ['nullable', 'integer', 'min:1', 'max:10000'],
            'starts_on'          => ['nullable', 'date'],
            'ends_on'            => ['nullable', 'date', 'after_or_equal:starts_on'],
            'status'             => ['required', 'in:active,closed'],
            'reporting'          => ['required', 'in:none,termly,yearly'],
            'notes'              => ['nullable', 'string', 'max:2000'],
        ], ['name.unique' => 'A programme with that name already exists.']);

        return [
            'name' => trim($d['name']), 'income_payer_id' => $d['income_payer_id'], 'description' => $d['description'] ?? null, 'covers' => ! empty($d['covers']) ? implode(',', $d['covers']) : null,
            'amount_per_learner' => (float) ($d['amount_per_learner'] ?? 0), 'max_learners' => $d['max_learners'] ?? null, 'starts_on' => $d['starts_on'] ?? null, 'ends_on' => $d['ends_on'] ?? null,
            'status' => $d['status'], 'reporting' => $d['reporting'], 'notes' => $d['notes'] ?? null,
        ];
    }
}