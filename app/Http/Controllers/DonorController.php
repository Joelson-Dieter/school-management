<?php

namespace App\Http\Controllers;

use App\Models\DonorCommunication;
use App\Models\Income;
use App\Models\IncomePayer;
use App\Models\IncomeReceipt;
use App\Models\Pledge;
use App\Models\Sponsorship;
use App\Models\User;
use App\Support\Donors\Documents;
use App\Support\Donors\Giving;
use App\Support\LearnerCsv;
use App\Support\Notify\Notifier;
use App\Support\OtherIncome;
use App\Models\NotificationMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DonorController extends Controller
{
    public function index(Request $request): View
    {
        $given = DB::table('income_receipts as r')->join('incomes as i', 'i.id', '=', 'r.income_id')->join('income_sources as s', 's.id', '=', 'i.income_source_id')
            ->where('r.status', 'valid')->whereIn('s.kind', ['donation', 'grant'])->whereColumn('i.income_payer_id', 'income_payers.id');

        $donors = IncomePayer::query()->where('is_donor', true)->with('manager')
            ->addSelect([
                'given'     => (clone $given)->selectRaw('coalesce(sum(r.amount), 0)'),
                'gifts'     => (clone $given)->selectRaw('count(*)'),
                'last_gift' => (clone $given)->selectRaw('max(r.received_on)'),
            ])
            ->when($request->input('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('contact_person', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when($request->input('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->input('tag'), fn ($q, $t) => $q->where('tags', 'like', "%{$t}%"))
            ->when($request->input('manager'), fn ($q, $m) => $q->where('manager_id', $m))
            ->when($request->boolean('lapsed'), fn ($q) => $q->whereIn('id', Giving::lapsedIds()))
            ->when($request->boolean('consent'), fn ($q) => $q->where('updates_consent', true))
            ->when($request->boolean('followups'), fn ($q) => $q->whereIn('id', DonorCommunication::where('follow_up_done', false)->whereNotNull('follow_up_on')->whereDate('follow_up_on', '<=', today())->select('income_payer_id')))
            ->when($request->input('show') !== 'all', fn ($q) => $q->where('active', true))
            ->orderBy($request->input('sort') === 'recent' ? 'last_gift' : ($request->input('sort') === 'name' ? 'name' : 'given'), $request->input('sort') === 'name' ? 'asc' : 'desc')
            ->paginate(20)->withQueryString();

        return view('donors.index', [
            'donors' => $donors, 'stats' => Giving::stats(), 'types' => IncomePayer::TYPES,
            'managers' => User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'bursar', 'fundraiser', 'headteacher']))->orderBy('name')->get(['id', 'name']),
            'followups' => DonorCommunication::where('follow_up_done', false)->whereNotNull('follow_up_on')->whereDate('follow_up_on', '<=', today())->count(),
            'existing' => IncomePayer::where('is_donor', false)->where('active', true)->orderBy('name')->get(['id', 'name']),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'fundraiser']),
        ]);
    }

    public function create(): View
    {
        return view('donors.form', $this->formData() + ['donor' => new IncomePayer(['type' => 'individual', 'preferred_contact' => 'email', 'recognition' => 'named', 'is_donor' => true, 'active' => true]), 'editing' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donor = IncomePayer::create($this->data($request) + ['is_donor' => true, 'active' => true]);

        return redirect()->route('donors.show', $donor)->with('success', "{$donor->name} added as a donor.");
    }

    public function edit(IncomePayer $donor): View
    {
        return view('donors.form', $this->formData() + ['donor' => $donor, 'editing' => true]);
    }

    public function update(Request $request, IncomePayer $donor): RedirectResponse
    {
        $donor->update($this->data($request, $donor));

        return redirect()->route('donors.show', $donor)->with('success', 'Donor updated.');
    }

    /** An existing donor or client becomes a donor */
    public function mark(Request $request): RedirectResponse
    {
        $d = $request->validate(['payer_id' => ['required', 'exists:income_payers,id']]);

        $payer = IncomePayer::findOrFail($d['payer_id']);
        $payer->update(['is_donor' => true, 'donor_since' => $payer->donor_since ?? today()]);

        return redirect()->route('donors.show', $payer)->with('success', "{$payer->name} is now in the donor list.");
    }

    public function show(Request $request, IncomePayer $donor): View
    {
        abort_unless($donor->is_donor, 404);

        $totals = Giving::totals($donor->id);

        return view('donors.show', [
            'donor'     => $donor->load('manager'),
            'totals'    => $totals,
            'gifts'     => IncomeReceipt::with('income')->where('status', 'valid')->whereHas('income', fn ($q) => $q->where('income_payer_id', $donor->id))->orderByDesc('received_on')->orderByDesc('id')->limit(15)->get(),
            'pledges'   => Pledge::with('campaign')->where('income_payer_id', $donor->id)->orderByDesc('id')->get(),
            'sponsored' => Sponsorship::with(['programme', 'student'])->whereHas('programme', fn ($q) => $q->where('income_payer_id', $donor->id))->whereIn('status', ['active', 'proposed'])->get(),
            'funds'     => Income::where('income_payer_id', $donor->id)->where('restricted', true)->where('in_kind', false)->where('status', '!=', 'cancelled')->get()->map(fn ($i) => ['income' => $i, 'left' => OtherIncome::fundBalance($i)]),
            'comms'     => $donor->communications()->with('creator')->orderByDesc('occurred_on')->orderByDesc('id')->limit(30)->get(),
            'types'     => IncomePayer::TYPES,
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'fundraiser']),
        ]);
    }

    /* ================================================================
     |  Conversations and follow-ups
     * ================================================================ */

    public function comm(Request $request, IncomePayer $donor): RedirectResponse
    {
        $d = $request->validate([
            'type'         => ['required', Rule::in(array_keys(DonorCommunication::TYPES))],
            'occurred_on'  => ['required', 'date', 'before_or_equal:today'],
            'summary'      => ['required', 'string', 'min:3', 'max:3000'],
            'follow_up_on' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $donor->communications()->create($d + ['created_by' => $request->user()->id]);

        return back()->with('success', 'Recorded.' . (! empty($d['follow_up_on']) ? ' You will be reminded on ' . \Carbon\Carbon::parse($d['follow_up_on'])->format('d M') . '.' : ''));
    }

    public function commDone(DonorCommunication $communication): RedirectResponse
    {
        $communication->update(['follow_up_done' => ! $communication->follow_up_done]);

        return back()->with('success', $communication->follow_up_done ? 'Follow-up done.' : 'Follow-up reopened.');
    }

    /** Email a thank-you for a gift, and log it */
    public function thanks(Request $request, IncomePayer $donor): RedirectResponse
    {
        $d = $request->validate(['receipt_id' => ['required', 'exists:income_receipts,id'], 'message' => ['required', 'string', 'max:2000']]);

        $receipt = IncomeReceipt::with('income')->findOrFail($d['receipt_id']);

        abort_unless((int) $receipt->income?->income_payer_id === (int) $donor->id, 404);

        if (! filter_var($donor->email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'This donor has no email address. Add one, or download a letter instead.');
        }

        $school = (string) config('notify.school_name');

        $message = NotificationMessage::create([
            'type' => 'income_receipt', 'channel' => 'email', 'recipient' => $donor->email, 'recipient_name' => $donor->contact_person ?: $donor->name,
            'subject' => "Thank you from {$school}", 'status' => 'queued', 'attempts' => 0, 'created_by' => $request->user()->id,
            'body' => trim($d['message']) . "\n\nReceipt {$receipt->number}: KES " . number_format((float) $receipt->amount, 2) . ' received on ' . $receipt->received_on->format('j F Y') . ".\n\n{$school}",
        ]);

        $sent = Notifier::deliver($message);

        $donor->communications()->create(['type' => 'thanks', 'occurred_on' => today(), 'summary' => "Thank-you email for receipt {$receipt->number}.", 'created_by' => $request->user()->id]);

        return back()->with($sent->status === 'sent' ? 'success' : 'error', $sent->status === 'sent' ? "Thank-you emailed to {$donor->email}." : 'The email could not be sent: ' . ($sent->error ?: 'unknown error') . '. See Notifications.');
    }

    /** A giving statement for a year, or a thank-you letter for one receipt, as a PDF */
    public function statement(Request $request, IncomePayer $donor)
    {
        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));

        try {
            $pdf = $request->filled('receipt')
                ? Documents::statement($donor, $year, (string) $request->input('letter', 'Thank you for your generous gift.'), [(int) $request->input('receipt')])
                : Documents::statement($donor, $year);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        \App\Support\Audit::note('export', "Made a giving statement PDF for {$donor->name}");

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="Giving-' . $year . '.pdf"']);
    }

    /* ================================================================
     |  Fundraising report
     * ================================================================ */

    public function report(Request $request): View
    {
        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));

        $byYear = Giving::receipts()->selectRaw('year(r.received_on) as y, sum(r.amount) as total, count(distinct i.income_payer_id) as donors')->groupBy('y')->orderByDesc('y')->limit(6)->get();

        $bySource = Giving::receipts()->whereYear('r.received_on', $year)->selectRaw('s.name, sum(r.amount) as total')->groupBy('s.id', 's.name')->orderByDesc('total')->get();

        $byCampaign = DB::table('income_receipts as r')->join('incomes as i', 'i.id', '=', 'r.income_id')->join('donor_campaigns as c', 'c.id', '=', 'i.campaign_id')
            ->where('r.status', 'valid')->whereYear('r.received_on', $year)->selectRaw('c.name, sum(r.amount) as total')->groupBy('c.id', 'c.name')->orderByDesc('total')->get();

        $top = Giving::receipts()->whereYear('r.received_on', $year)->whereNotNull('i.income_payer_id')->selectRaw('i.income_payer_id as pid, sum(r.amount) as total')->groupBy('i.income_payer_id')->orderByDesc('total')->limit(10)->get();
        $names = IncomePayer::whereIn('id', $top->pluck('pid'))->get()->keyBy('id');

        return view('donors.report', [
            'year' => $year, 'stats' => Giving::stats(), 'byYear' => $byYear, 'bySource' => $bySource, 'byCampaign' => $byCampaign,
            'top' => $top->map(fn ($t) => ['name' => Giving::display($names[$t->pid], ! $request->boolean('names')), 'total' => (float) $t->total])->all(),
            'showNames' => $request->boolean('names'),
        ]);
    }

    /* ---------------------------------------------------------------- */

    private function formData(): array
    {
        return ['types' => IncomePayer::TYPES, 'managers' => User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'bursar', 'fundraiser', 'headteacher']))->orderBy('name')->get(['id', 'name'])];
    }

    private function data(Request $request, ?IncomePayer $donor = null): array
    {
        $d = $request->validate([
            'name'              => ['required', 'string', 'max:150', Rule::unique('income_payers', 'name')->ignore($donor?->id)],
            'type'              => ['required', Rule::in(array_keys(IncomePayer::TYPES))],
            'contact_person'    => ['nullable', 'string', 'max:100'],
            'phone'             => ['nullable', 'string', 'max:30'],
            'email'             => ['nullable', 'email', 'max:150'],
            'address'           => ['nullable', 'string', 'max:200'],
            'town'              => ['nullable', 'string', 'max:80'],
            'preferred_contact' => ['required', 'in:email,sms,phone,none'],
            'recognition'       => ['required', 'in:named,anonymous'],
            'manager_id'        => ['nullable', 'exists:users,id'],
            'donor_since'       => ['nullable', 'date'],
            'tags'              => ['nullable', 'string', 'max:200'],
            'source'            => ['nullable', 'string', 'max:80'],
            'notes'             => ['nullable', 'string', 'max:3000'],
        ], ['name.unique' => 'Someone with that name already exists. Use "Add an existing person as a donor" instead.']);

        return collect($d)->map(fn ($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v))->all() + ['updates_consent' => $request->boolean('updates_consent')];
    }
}