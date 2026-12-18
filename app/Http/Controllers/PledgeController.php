<?php

namespace App\Http\Controllers;

use App\Models\DonorCampaign;
use App\Models\IncomePayer;
use App\Models\IncomeSource;
use App\Models\NotificationMessage;
use App\Models\Pledge;
use App\Support\Donors\Pledges;
use App\Support\Notify\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class PledgeController extends Controller
{
    public function index(Request $request): View
    {
        $pledges = Pledge::with(['payer', 'campaign'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('campaign'), fn ($q, $c) => $q->where('campaign_id', $c))
            ->when($request->boolean('overdue'), fn ($q) => $q->whereHas('incomes', fn ($i) => $i->whereIn('status', ['expected', 'partial'])->whereDate('due_date', '<', today())))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        $summaries = $pledges->mapWithKeys(fn ($p) => [$p->id => Pledges::summary($p)]);

        return view('pledges.index', ['pledges' => $pledges, 'summaries' => $summaries, 'campaigns' => DonorCampaign::orderBy('name')->get(), 'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'fundraiser'])]);
    }

    public function create(Request $request): View
    {
        return view('pledges.form', [
            'donors' => IncomePayer::where('is_donor', true)->where('active', true)->orderBy('name')->get(['id', 'name']),
            'campaigns' => DonorCampaign::whereIn('status', ['planned', 'active'])->orderBy('name')->get(),
            'sources' => IncomeSource::where('active', true)->whereIn('kind', ['donation', 'grant'])->orderBy('sort_order')->get(),
            'donorId' => (int) $request->input('donor'), 'campaignId' => (int) $request->input('campaign'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'income_payer_id'  => ['required', 'exists:income_payers,id'],
            'campaign_id'      => ['nullable', 'exists:donor_campaigns,id'],
            'income_source_id' => ['required', 'exists:income_sources,id'],
            'title'            => ['required', 'string', 'max:200'],
            'total'            => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'instalments'      => ['required', 'integer', 'min:1', 'max:60'],
            'frequency'        => ['required', Rule::in(array_keys(Pledge::FREQUENCIES))],
            'first_due'        => ['required', 'date', 'after_or_equal:today'],
            'restricted'       => ['nullable', 'boolean'],
            'purpose'          => ['nullable', 'string', 'max:255'],
            'notes'            => ['nullable', 'string', 'max:2000'],
        ], ['first_due.after_or_equal' => 'The first payment cannot be due in the past.']);

        if ($request->boolean('restricted') && blank($d['purpose'] ?? null)) {
            throw ValidationException::withMessages(['purpose' => 'Say what the money is restricted for.']);
        }

        $pledge = Pledges::create(IncomePayer::findOrFail($d['income_payer_id']), $d + ['restricted' => $request->boolean('restricted')], $request->user());

        return redirect()->route('pledges.show', $pledge)->with('success', "Pledge {$pledge->number} recorded. {$pledge->instalments} expected " . ($pledge->instalments === 1 ? 'payment was' : 'payments were') . ' added to Other Income.');
    }

    public function show(Request $request, Pledge $pledge): View
    {
        $pledge->load(['payer', 'campaign', 'source', 'creator']);

        return view('pledges.show', ['pledge' => $pledge, 's' => Pledges::summary($pledge), 'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'fundraiser']),
            'canReceive' => $request->user()->hasAnyRole(['admin', 'bursar'])]);
    }

    public function cancel(Request $request, Pledge $pledge): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:300']], ['reason.required' => 'Say why the pledge is being cancelled.']);

        try {
            $n = Pledges::cancel($pledge, $d['reason']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pledge cancelled. {$n} unreceived " . ($n === 1 ? 'payment was' : 'payments were') . ' cancelled. Money already received is kept.');
    }

    /** A gentle reminder to the donor about what is overdue */
    public function remind(Request $request, Pledge $pledge): RedirectResponse
    {
        $payer = $pledge->payer;
        $s     = Pledges::summary($pledge);

        if (! filter_var($payer->email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'This donor has no email address.');
        }

        if ($s['outstanding'] <= 0) {
            return back()->with('error', 'Nothing is outstanding on this pledge.');
        }

        $school = (string) config('notify.school_name');

        $message = NotificationMessage::create([
            'type' => 'income_receipt', 'channel' => 'email', 'recipient' => $payer->email, 'recipient_name' => $payer->contact_person ?: $payer->name,
            'subject' => "A gentle reminder about your pledge to {$school}", 'status' => 'queued', 'attempts' => 0, 'created_by' => $request->user()->id,
            'body' => 'Dear ' . ($payer->contact_person ?: $payer->name) . ",\n\nThank you again for your generous pledge: {$pledge->title}. "
                . 'So far we have received KES ' . number_format($s['received'], 2) . ' of KES ' . number_format($s['promised'], 2) . ", leaving KES " . number_format($s['outstanding'], 2)
                . ".\n\nIf you have already sent a payment, please ignore this note and accept our thanks. If you would like to change the schedule, just reply and we will be glad to help.\n\n{$school}",
        ]);

        $sent = Notifier::deliver($message);

        $payer->communications()->create(['type' => 'email', 'occurred_on' => today(), 'summary' => "Reminder sent about pledge {$pledge->number}.", 'created_by' => $request->user()->id]);

        return back()->with($sent->status === 'sent' ? 'success' : 'error', $sent->status === 'sent' ? 'Reminder emailed.' : 'The email could not be sent: ' . ($sent->error ?: 'unknown error'));
    }
}