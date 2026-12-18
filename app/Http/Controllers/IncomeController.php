<?php

namespace App\Http\Controllers;

use App\Models\Income;
use App\Models\IncomeFile;
use App\Models\IncomePayer;
use App\Models\IncomeSource;
use App\Models\MpesaTransaction;
use App\Models\RemedialGroup;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Support\EvidenceImages;
use App\Support\FeeBilling;
use App\Support\Finance;
use App\Support\LearnerCsv;
use App\Support\LessonKit;
use App\Support\OtherIncome;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\Expense;

class IncomeController extends Controller
{
    /* ================================================================
     |  List
     * ================================================================ */

    public function index(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        return view('income.index', [
            'incomes'    => $this->query($request)->orderByDesc('income_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'sources'    => IncomeSource::orderBy('sort_order')->get(),
            'payers'     => IncomePayer::orderBy('name')->get(['id', 'name']),
            'counts'     => Income::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'stats'      => OtherIncome::stats($term, $year),
            'capitation' => OtherIncome::capitation($term, $year),
            'bookings'   => OtherIncome::upcomingHires(),
            'term'       => $term,
            'year'       => $year,
            'canManage'  => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->query($request)->orderBy('income_date')->orderBy('id')->limit(10000)->get()->map(fn ($i) => [
            $i->number, $i->income_date->format('Y-m-d'), $i->source?->group, $i->source?->name, $i->payerName(), $i->title,
            number_format((float) $i->amount, 2, '.', ''), number_format((float) ($i->in_kind ? $i->amount : $i->received), 2, '.', ''),
            $i->statusMeta()[0], $i->in_kind ? 'In kind' : 'Cash', $i->due_date?->format('Y-m-d'), $i->restricted ? $i->purpose : '',
        ])->all();

        \App\Support\Audit::note('export', 'Exported the other income list (' . count($rows) . ' records)');

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            LearnerCsv::write($handle, ['Number', 'Date', 'Group', 'Source', 'From', 'Description', 'Amount (KES)', 'Received (KES)', 'Status', 'Cash or in kind', 'Due', 'Restricted for'], $rows);
            fclose($handle);
        }, 'other-income-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ================================================================
     |  Recording
     * ================================================================ */

    public function create(Request $request): View
    {
        $income  = new Income(['income_date' => today(), 'in_kind' => false, 'restricted' => false]);
        $receive = null;
        $tx      = null;

        // An unmatched M-Pesa payment that is really a donation or hire deposit
        if ($request->filled('mpesa')) {
            $tx = MpesaTransaction::where('status', 'unmatched')->find($request->input('mpesa'));

            if ($tx) {
                $income->payer_name  = $tx->payer_name ?: null;
                $income->amount      = $tx->amount;
                $income->income_date = $tx->trans_time->copy()->startOfDay();
                $receive = [
                    'amount' => (float) $tx->amount, 'method' => 'mpesa', 'reference' => $tx->trans_id,
                    'received_on' => $tx->trans_time->format('Y-m-d'),
                ];
            }
        }

        foreach (['source' => 'income_source_id', 'payer' => 'income_payer_id'] as $param => $column) {
            if ($request->filled($param)) {
                $income->{$column} = (int) $request->input($param);
            }
        }

        return view('income.form', $this->formData() + [
            'income' => $income, 'editing' => false, 'receive' => $receive, 'tx' => $tx,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user   = $request->user();
        $data   = $this->validated($request);
        $source = IncomeSource::findOrFail($data['income_source_id']);
        $inKind = $request->boolean('in_kind');
        $now    = ! $inKind && $request->boolean('receive_now');
        $amount = round((float) $data['amount'], 2);

        $this->checkHire($request, $source, $data, null);

        $received = null;

        if ($now) {
            $received = round((float) ($data['received_amount'] ?? $amount), 2);

            if (blank($data['method'] ?? null)) {
                throw ValidationException::withMessages(['method' => 'Choose how the money was received.']);
            }

            if ($received > $amount + 0.004) {
                throw ValidationException::withMessages(['received_amount' => 'The amount received cannot be more than the amount agreed.']);
            }

            $reference = strtoupper(trim((string) ($data['reference'] ?? '')));

            if (in_array($data['method'], Finance::NEEDS_REFERENCE, true) && $reference === '') {
                throw ValidationException::withMessages(['reference' => 'Enter the transaction code or cheque number.']);
            }

            OtherIncome::checkReference($data['method'], $reference, $data['mpesa_transaction_id'] ?? null);
        }

        if ($inKind && Carbon::parse($data['income_date'])->isFuture()) {
            throw ValidationException::withMessages(['income_date' => 'An in-kind gift is recorded on the day it was received.']);
        }

        $date = Carbon::parse($data['income_date']);

        $income = DB::transaction(function () use ($request, $data, $inKind, $now, $received, $date, $user, $amount) {
            $income = Income::create($this->attributes($data, $request) + [
                'term'       => LessonKit::term($date),
                'year'       => $date->year,
                'amount'     => $amount,
                'in_kind'    => $inKind,
                'status'     => $inKind ? 'received' : 'expected',
                'created_by' => $user->id,
                 'campaign_id' => $data['campaign_id'] ?? null,
            ]);

            $income->update(['number' => OtherIncome::number($income)]);

            foreach (array_values(array_filter((array) $request->file('files', []))) as $upload) {
                $income->files()->create(EvidenceImages::store($upload, 'income/' . $income->year . '/' . $income->id));
            }

            if ($now) {
                OtherIncome::receive($income, [
                    'amount' => $received, 'method' => $data['method'], 'reference' => $data['reference'] ?? null,
                    'received_on' => $data['received_on'] ?? today()->toDateString(), 'mpesa_transaction_id' => $data['mpesa_transaction_id'] ?? null,
                ], $user->id);
            }

            return $income;
        });

        return redirect()->route('income.show', $income)->with('success', $inKind
            ? "Recorded {$income->number}. It is an in-kind gift, so it is not counted as cash."
            : ($now ? "Recorded {$income->number} and issued a receipt." : "Recorded {$income->number} as expected income. Record the money when it arrives."));
    }

    public function show(Request $request, Income $income): View
    {
        $income->load(['source', 'payer', 'schoolClass', 'subject', 'remedialGroup', 'creator', 'canceller', 'files',
            'receipts' => fn ($q) => $q->with(['receiver', 'voider'])->orderBy('received_on')->orderBy('id')]);

        $user = $request->user();
        $fund = null;

        if ($income->restricted && ! $income->in_kind) {
            $spent = Expense::query()->where('income_id', $income->id)->whereIn('status', ['approved', 'paid'])->orderByDesc('expense_date')->get();
            $fund  = ['received' => $income->receivedTotal(), 'spent' => round((float) $spent->sum('amount'), 2), 'left' => OtherIncome::fundBalance($income), 'expenses' => $spent];
        }

        return view('income.show', [
            'income'    => $income,
            'received'  => $income->receivedTotal(),
            'balance'   => $income->balance(),
            'fund'      => $fund,
            'conflicts' => $income->facility && $income->hire_from ? OtherIncome::conflicts($income->facility, $income->hire_from, $income->hire_to, $income->id) : collect(),
            'canManage' => $user->hasAnyRole(['admin', 'bursar']),
            'history'   => $user->hasRole('admin')
                ? DB::table('audit_logs')->where('auditable_type', 'Income')->where('auditable_id', $income->id)->orderByDesc('id')->limit(10)->get()
                : collect(),
        ]);
    }

    public function edit(Income $income): View|RedirectResponse
    {
        if ($income->status === 'cancelled') {
            return redirect()->route('income.show', $income)->with('error', 'A cancelled record cannot be edited.');
        }

        $income->load('files');

        return view('income.form', $this->formData() + ['income' => $income, 'editing' => true, 'receive' => null, 'tx' => null]);
    }

    public function update(Request $request, Income $income): RedirectResponse
    {
        abort_if($income->status === 'cancelled', 403);

        $data   = $this->validated($request, $income);
        $source = IncomeSource::findOrFail($data['income_source_id']);
        $amount = round((float) $data['amount'], 2);

        if (! $income->in_kind && $amount + 0.004 < $income->receivedTotal()) {
            throw ValidationException::withMessages(['amount' => 'KES ' . number_format($income->receivedTotal(), 2) . ' has already been received, so the amount cannot be lower than that.']);
        }

        $this->checkHire($request, $source, $data, $income->id);

        $date = Carbon::parse($data['income_date']);

        DB::transaction(function () use ($request, $income, $data, $amount, $date) {
            $income->update($this->attributes($data, $request) + ['term' => LessonKit::term($date), 'year' => $date->year, 'amount' => $amount]);

            foreach ($income->files()->whereIn('id', array_map('intval', (array) $request->input('remove_files', [])))->get() as $old) {
                EvidenceImages::delete($old->path, $old->thumb_path);
                $old->delete();
            }

            foreach (array_values(array_filter((array) $request->file('files', []))) as $upload) {
                $income->files()->create(EvidenceImages::store($upload, 'income/' . $income->year . '/' . $income->id));
            }

            OtherIncome::sync($income->refresh());
        });

        return redirect()->route('income.show', $income)->with('success', 'Income updated.');
    }

    public function cancel(Request $request, Income $income): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']], ['reason.required' => 'Say why it is being cancelled.']);

        if ($income->status === 'cancelled') {
            return back()->with('error', 'This is already cancelled.');
        }

        if (! $income->in_kind && $income->receipts()->where('status', 'valid')->exists()) {
            return back()->with('error', 'Money has been received against this. Void the receipts first.');
        }

        $income->update(['status' => 'cancelled', 'cancel_reason' => $data['reason'], 'cancelled_by' => $request->user()->id, 'cancelled_at' => now()]);

        return back()->with('success', 'Cancelled. It no longer counts as expected income.');
    }

    public function file(IncomeFile $file, Request $request)
    {
        $path = $request->boolean('thumb') && $file->thumb_path ? $file->thumb_path : $file->path;
        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $file->original_name, [
            'Content-Type'           => $request->boolean('thumb') && $file->thumb_path ? 'image/jpeg' : $file->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=3600',
        ]);
    }

    /* ---------------------------------------------------------------- */

    private function query(Request $request)
    {
        return Income::query()
            ->with(['source', 'payer'])
            ->withSum(['receipts as received' => fn ($q) => $q->where('status', 'valid')], 'amount')
            ->when($request->input('kind'), fn ($q, $k) => $q->whereHas('source', fn ($s) => $s->where('kind', $k)))
            ->when($request->input('source'), fn ($q, $s) => $q->where('income_source_id', $s))
            ->when($request->input('payer'), fn ($q, $p) => $q->where('income_payer_id', $p))
            ->when($request->input('status'), fn ($q, $s) => $s === 'open' ? $q->whereIn('status', ['expected', 'partial']) : $q->where('status', $s))
            ->when($request->boolean('overdue'), fn ($q) => $q->whereIn('status', ['expected', 'partial'])->whereDate('due_date', '<', today()))
            ->when($request->input('from'), fn ($q, $d) => $q->whereDate('income_date', '>=', $d))
            ->when($request->input('to'), fn ($q, $d) => $q->whereDate('income_date', '<=', $d))
            ->when($request->input('q'), function ($q, $s) {
                $q->where(function ($w) use ($s) {
                    $w->where('title', 'like', "%{$s}%")->orWhere('number', 'like', "%{$s}%")->orWhere('payer_name', 'like', "%{$s}%")
                      ->orWhereHas('payer', fn ($p) => $p->where('name', 'like', "%{$s}%"));
                });
            });
    }

    private function formData(): array
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        return [
            'sources'    => IncomeSource::where('active', true)->orderBy('sort_order')->get()->groupBy('group'),
            'kinds'      => IncomeSource::pluck('kind', 'id')->all(),
            'payers'     => IncomePayer::where('active', true)->orderBy('name')->get(['id', 'name']),
            'classes'    => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'subjects'   => Subject::orderBy('name')->get(),
            'groups'     => RemedialGroup::whereIn('status', ['planned', 'active'])->orderBy('name')->get(['id', 'name']),
            'capitation' => OtherIncome::capitation($term, $year),
            'term'       => $term,
            'year'       => $year,
            'maxFiles'   => (int) config('finance.max_files', 6),
        ];
    }

    private function validated(Request $request, ?Income $income = null): array
    {
        $source = IncomeSource::find($request->input('income_source_id'));

        $data = $request->validate([
            'income_source_id'     => ['required', 'exists:income_sources,id'],
            'income_payer_id'      => ['nullable', 'exists:income_payers,id'],
            'payer_name'           => ['nullable', 'string', 'max:150'],
            'title'                => ['required', 'string', 'max:200'],
            'description'          => ['nullable', 'string', 'max:3000'],
            'income_date'          => ['required', 'date'],
            'due_date'             => ['nullable', 'date', 'after_or_equal:income_date'],
            'amount'               => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'restricted'           => ['nullable', 'boolean'],
            'purpose'              => ['nullable', 'string', 'max:255'],
            'campaign_id'      => ['nullable', 'exists:donor_campaigns,id'],
            'school_class_id'      => ['nullable', 'exists:school_classes,id'],
            'subject_id'           => ['nullable', 'exists:subjects,id'],
            'remedial_group_id'    => ['nullable', 'exists:remedial_groups,id'],
            'facility'             => ['nullable', 'string', 'max:100'],
            'hire_from'            => ['nullable', 'date'],
            'hire_to'              => ['nullable', 'date', 'after_or_equal:hire_from'],
            'notes'                => ['nullable', 'string', 'max:3000'],
            'received_amount'      => ['nullable', 'numeric', 'min:1'],
            'method'               => ['nullable', Rule::in(array_keys(Finance::METHODS))],
            'received_on'          => ['nullable', 'date', 'before_or_equal:today'],
            'reference'            => ['nullable', 'string', 'max:40'],
            'mpesa_transaction_id' => ['nullable', 'integer'],
            'files'                => ['nullable', 'array', 'max:' . (int) config('finance.max_files', 6)],
            'files.*'              => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:' . ((int) config('finance.max_file_mb', 5) * 1024)],
        ], [
            'due_date.after_or_equal'  => 'The expected date cannot be before the date of the agreement.',
            'hire_to.after_or_equal'   => 'The hire cannot end before it starts.',
            'files.*.mimes'            => 'Documents must be photos (JPG, PNG, WebP) or PDFs.',
        ]);

        if (blank($data['income_payer_id'] ?? null) && blank($data['payer_name'] ?? null)) {
            throw ValidationException::withMessages(['income_payer_id' => 'Choose who it is from, or write their name.']);
        }

        if ($request->boolean('restricted') && blank($data['purpose'] ?? null)) {
            throw ValidationException::withMessages(['purpose' => 'Say what the money is restricted for.']);
        }

        if ($source?->kind === 'hire' && (blank($data['facility'] ?? null) || blank($data['hire_from'] ?? null))) {
            throw ValidationException::withMessages(['facility' => 'Say which facility is hired, and the date it starts.']);
        }

        return $data;
    }

    private function attributes(array $data, Request $request): array
    {
        return [
            'income_source_id'  => $data['income_source_id'],
            'income_payer_id'   => $data['income_payer_id'] ?? null,
            'payer_name'        => filled($data['payer_name'] ?? null) ? trim($data['payer_name']) : null,
            'title'             => trim($data['title']),
            'description'       => $data['description'] ?? null,
            'income_date'       => Carbon::parse($data['income_date']),
            'due_date'          => $data['due_date'] ?? null,
            'restricted'        => $request->boolean('restricted'),
            'purpose'           => $request->boolean('restricted') ? trim((string) $data['purpose']) : null,
            'school_class_id'   => $data['school_class_id'] ?? null,
            'subject_id'        => $data['subject_id'] ?? null,
            'remedial_group_id' => $data['remedial_group_id'] ?? null,
            'facility'          => filled($data['facility'] ?? null) ? trim($data['facility']) : null,
            'hire_from'         => $data['hire_from'] ?? null,
            'hire_to'           => $data['hire_to'] ?? null,
            'notes'             => $data['notes'] ?? null,
        ];
    }

    private function checkHire(Request $request, IncomeSource $source, array $data, ?int $ignore): void
    {
        if ($source->kind !== 'hire' || $request->boolean('confirm_conflict')) {
            return;
        }

        $clash = OtherIncome::conflicts($data['facility'], $data['hire_from'], $data['hire_to'] ?? null, $ignore);

        if ($clash->isNotEmpty()) {
            throw ValidationException::withMessages([
                'conflict' => $data['facility'] . ' is already booked on those dates: '
                    . $clash->map(fn ($b) => $b->payerName() . ' (' . $b->hire_from->format('d M') . ($b->hire_to ? ' to ' . $b->hire_to->format('d M') : '') . ')')->implode(', ')
                    . '. Tick the box to book it anyway.',
            ]);
        }
    }
}