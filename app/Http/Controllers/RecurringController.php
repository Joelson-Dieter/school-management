<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use App\Models\FeeItem;
use App\Models\IncomePayer;
use App\Models\IncomeSource;
use App\Models\RecurringOccurrence;
use App\Models\RecurringTemplate;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Vendor;
use App\Support\Finance;
use App\Support\Notify\NotifySettings;
use App\Support\Recurring;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class RecurringController extends Controller
{
    /* ================================================================
     |  The queue: items to confirm
     * ================================================================ */

    public function index(Request $request): View
    {
        $history = $request->input('tab') === 'history';

        $base = RecurringOccurrence::with(['template.category', 'template.vendor', 'template.source', 'template.payer', 'expense', 'income', 'confirmer']);

        return view('recurring.index', [
            'history'   => $history,
            'due'       => $history ? collect() : (clone $base)->where('status', 'pending')->whereDate('due_date', '<=', today())->orderBy('due_date')->get(),
            'upcoming'  => $history ? collect() : (clone $base)->where('status', 'pending')->whereDate('due_date', '>', today())->orderBy('due_date')->get(),
            'done'      => $history ? (clone $base)->whereIn('status', ['confirmed', 'skipped'])->orderByDesc('confirmed_at')->orderByDesc('id')->paginate(20)->withQueryString() : null,
            'counts'    => Recurring::counts(),
            'templates' => RecurringTemplate::where('active', true)->count(),
            'methods'   => Finance::METHODS,
            'alive'     => NotifySettings::schedulerAlive(),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function confirm(Request $request, RecurringOccurrence $occurrence): RedirectResponse
    {
        $occurrence->load('template');
        $isExpense = $occurrence->template?->isExpense();

        $d = $request->validate([
            'amount'      => ['required', 'numeric', 'min:0.01', 'max:1000000000'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes'       => ['nullable', 'string', 'max:1000'],
            'expense_date' => [$isExpense ? 'required' : 'nullable', 'date', 'before_or_equal:today'],
            'income_date' => [$isExpense ? 'nullable' : 'required', 'date'],
            'method'      => ['nullable', Rule::in(array_keys(Finance::METHODS))],
            'paid_on'     => ['nullable', 'date', 'before_or_equal:today'],
            'received_on' => ['nullable', 'date', 'before_or_equal:today'],
            'reference'   => ['nullable', 'string', 'max:40'],
            'files'       => ['nullable', 'array', 'max:' . (int) config('finance.max_files', 6)],
            'files.*'     => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:' . ((int) config('finance.max_file_mb', 5) * 1024)],
        ], [
            'files.*.mimes' => 'Documents must be photos (JPG, PNG, WebP) or PDFs.',
            'expense_date.before_or_equal' => 'The expense date cannot be in the future.',
        ]);

        $d += [
            'pay_now' => $request->boolean('pay_now'), 'receive_now' => $request->boolean('receive_now'),
            'confirm_duplicate' => $request->boolean('confirm_duplicate'), 'confirm_conflict' => $request->boolean('confirm_conflict'),
        ];

        $files = array_values(array_filter((array) $request->file('files', [])));

        try {
            if ($isExpense) {
                $expense = Recurring::confirmExpense($occurrence, $d, $request->user(), $files);
                $message = "Confirmed as {$expense->number}." . match ($expense->status) {
                    'pending' => ' It is above the approval limit, so it is waiting for the headteacher.',
                    'paid'    => ' Recorded as paid.',
                    default   => ' It is approved and ready to pay from Expenses.',
                };

                $budget = Finance::budget($expense->expense_category_id, $expense->term, $expense->year);

                if ($budget['budget'] > 0 && $budget['used'] > $budget['budget']) {
                    $message .= ' Note: ' . $expense->category?->name . ' is now over its Term ' . $expense->term . ' budget.';
                }
            } else {
                $income  = Recurring::confirmIncome($occurrence, $d, $request->user(), $files);
                $message = "Confirmed as {$income->number}." . ($income->status === 'received' ? ' Money received and a receipt issued.' : ' Record the money when it arrives.');
            }
        } catch (RuntimeException $e) {
            $text = $e->getMessage();
            $kind = str_starts_with($text, 'DUPLICATE:') ? 'duplicate' : (str_starts_with($text, 'CONFLICT:') ? 'conflict' : null);

            return back()->withInput()->with('error', preg_replace('/^(DUPLICATE|CONFLICT): /', '', $text))
                ->with('confirm_for', $occurrence->id)->with('confirm_kind', $kind);
        }

        return redirect()->route('recurring.index')->with('success', $message);
    }

    public function skip(Request $request, RecurringOccurrence $occurrence): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Say why it is being skipped.']);

        try {
            Recurring::skip($occurrence, $data['reason'], $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Skipped. It stays in the history.');
    }

    public function confirmAll(Request $request): RedirectResponse
    {
        $result = Recurring::confirmAllFixed($request->user());

        $message = $result['done'] . ($result['done'] === 1 ? ' item' : ' items') . ' confirmed. They are approved or expected, not paid or received yet.';

        if ($result['failed']) {
            return back()->with('success', $message)->with('error', 'Needs a look: ' . collect($result['failed'])->map(fn ($f) => "{$f[0]}: {$f[1]}")->implode(' | '));
        }

        return back()->with($result['done'] ? 'success' : 'error', $result['done'] ? $message : 'No fixed-amount items are due.');
    }

    /** "Check for new items" without waiting for the morning run */
    public function check(): RedirectResponse
    {
        $created = Recurring::generate(null, false);

        return back()->with('success', $created->isEmpty() ? 'Nothing new is due.' : $created->count() . ' new ' . ($created->count() === 1 ? 'item is' : 'items are') . ' ready to confirm.');
    }

    /* ================================================================
     |  Templates
     * ================================================================ */

    public function templates(Request $request): View
    {
        return view('recurring.templates', [
            'templates' => RecurringTemplate::with(['category', 'vendor', 'source', 'payer'])->withCount(['occurrences as pending_count' => fn ($q) => $q->where('status', 'pending')])
                ->orderByDesc('active')->orderBy('name')->get(),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function create(Request $request): View
    {
        $template = new RecurringTemplate(['kind' => 'expense', 'frequency' => 'monthly', 'day_of_month' => 5, 'amount_mode' => 'variable', 'lead_days' => 7,
            'term_offset' => 0, 'hire_days' => 1, 'start_date' => today(), 'active' => true]);

        $preset = $this->presets()[$request->input('preset')] ?? null;

        if ($preset) {
            $category = isset($preset['category']) ? ExpenseCategory::where('name', $preset['category'])->first() : null;
            $source   = isset($preset['source']) ? IncomeSource::where('name', $preset['source'])->first() : null;

            $template->fill(array_diff_key($preset, array_flip(['category', 'source'])));
            $template->expense_category_id = $category?->id;
            $template->income_source_id    = $source?->id;
        }

        return view('recurring.form', $this->formData() + ['template' => $template, 'editing' => false, 'preview' => [], 'presets' => $this->presets()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $template = RecurringTemplate::create($data + ['created_by' => $request->user()->id, 'active' => true]);
        $template->update(['next_due' => Recurring::firstDue($template, $template->start_date->gt(today()) ? $template->start_date : today())->toDateString()]);

        $created = Recurring::generate($template, false);

        return redirect()->route('recurring.templates')->with('success', "Recurring item \"{$template->name}\" saved."
            . ($created->isNotEmpty() ? " {$created->count()} " . ($created->count() === 1 ? 'item is' : 'items are') . ' ready to confirm.' : ' The first item appears ' . $template->lead_days . ' days before it is due.'));
    }

    public function edit(RecurringTemplate $template): View
    {
        return view('recurring.form', $this->formData() + [
            'template' => $template, 'editing' => true, 'presets' => [],
            'preview'  => collect(Recurring::dates($template, today(), today()->addYear(), 8))->map(fn ($d) => $d->format('D j M Y'))->all(),
        ]);
    }

    public function update(Request $request, RecurringTemplate $template): RedirectResponse
    {
        $data = $this->validated($request, $template);

        // Items not confirmed yet are replaced, because the schedule may have changed
        $template->occurrences()->where('status', 'pending')->whereDate('due_date', '>=', today())->delete();

        $template->update($data);
        $template->update(['next_due' => Recurring::firstDue($template, $template->start_date->gt(today()) ? $template->start_date : today())->toDateString()]);

        Recurring::generate($template, false);

        return redirect()->route('recurring.templates')->with('success', 'Saved. Items you had not confirmed yet were recreated from the new settings.');
    }

    public function toggle(RecurringTemplate $template): RedirectResponse
    {
        $template->update(['active' => ! $template->active]);

        if ($template->active) {
            $template->update(['next_due' => Recurring::firstDue($template, today())->toDateString()]);
            Recurring::generate($template, false);
        }

        return back()->with('success', $template->active ? 'Switched on. New items will appear as they fall due.' : 'Switched off. No new items will be created. Items already waiting stay in the queue.');
    }

    public function destroy(RecurringTemplate $template): RedirectResponse
    {
        if ($template->occurrences()->whereIn('status', ['confirmed'])->exists()) {
            return back()->with('error', 'This has history, so it cannot be deleted. Switch it off instead.');
        }

        $template->delete();

        return back()->with('success', 'Deleted.');
    }

    public function run(RecurringTemplate $template): RedirectResponse
    {
        $created = Recurring::generate($template, false);

        return back()->with('success', $created->isEmpty() ? 'Nothing new is due for this one yet.' : $created->count() . ' new ' . ($created->count() === 1 ? 'item is' : 'items are') . ' ready to confirm.');
    }

    /* ================================================================
     |  Planning the year
     * ================================================================ */

    public function plan(Request $request): View
    {
        $year = max(2024, min(2100, (int) $request->input('year', now()->year)));

        return view('recurring.plan', [
            'year'      => $year,
            'plan'      => Recurring::planned($year),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function fillBudget(Request $request): RedirectResponse
    {
        $data = $request->validate(['year' => ['required', 'integer', 'between:2024,2100']]);

        $filled = Recurring::fillBudgets((int) $data['year']);

        return redirect()->route('budgets.index', ['year' => $data['year']])
            ->with($filled ? 'success' : 'error', $filled
                ? "Filled {$filled} empty budget " . ($filled === 1 ? 'cell' : 'cells') . ' from the recurring bills. Figures you had already entered were not changed.'
                : 'Nothing to fill: the budget already has figures wherever recurring bills apply, or there are no recurring bills.');
    }

    /* ---------------------------------------------------------------- */

    private function formData(): array
    {
        return [
            'categories' => ExpenseCategory::where('active', true)->orderBy('sort_order')->get()->groupBy('group'),
            'vendors'    => Vendor::where('active', true)->orderBy('name')->get(['id', 'name']),
            'sources'    => IncomeSource::where('active', true)->orderBy('sort_order')->get()->groupBy('group'),
            'kinds'      => IncomeSource::pluck('kind', 'id')->all(),
            'payers'     => IncomePayer::where('active', true)->orderBy('name')->get(['id', 'name']),
            'classes'    => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'subjects'   => Subject::orderBy('name')->get(),
            'feeItems'   => FeeItem::orderBy('name')->get(),
            'methods'    => Finance::METHODS,
        ];
    }

    /** Starting points shown on the new-item form */
    private function presets(): array
    {
        return [
            'rent'        => ['name' => 'Monthly rent', 'kind' => 'expense', 'frequency' => 'monthly', 'day_of_month' => 1, 'amount_mode' => 'fixed', 'description_template' => 'Rent for {period}'],
            'electricity' => ['name' => 'Electricity bill', 'kind' => 'expense', 'frequency' => 'monthly', 'day_of_month' => 5, 'amount_mode' => 'variable', 'category' => 'Electricity', 'description_template' => 'Electricity for {period}'],
            'water'       => ['name' => 'Water bill', 'kind' => 'expense', 'frequency' => 'monthly', 'day_of_month' => 5, 'amount_mode' => 'variable', 'category' => 'Water', 'description_template' => 'Water for {period}'],
            'internet'    => ['name' => 'Internet', 'kind' => 'expense', 'frequency' => 'monthly', 'day_of_month' => 1, 'amount_mode' => 'fixed', 'category' => 'Internet and phone', 'description_template' => 'Internet for {period}'],
            'hall'        => ['name' => 'Weekly hall hire', 'kind' => 'income', 'frequency' => 'weekly', 'weekday' => 0, 'amount_mode' => 'fixed', 'source' => 'Hire of facilities', 'facility' => 'School hall', 'description_template' => 'Hall hire, {period}'],
        ];
    }

    private function validated(Request $request, ?RecurringTemplate $template = null): array
    {
        $d = $request->validate([
            'kind'                 => ['required', 'in:expense,income'],
            'name'                 => ['required', 'string', 'max:150'],
            'description_template' => ['nullable', 'string', 'max:200'],
            'frequency'            => ['required', Rule::in(array_keys(Recurring::FREQUENCIES))],
            'weekday'              => ['nullable', 'integer', 'between:0,6'],
            'day_of_month'         => ['nullable', 'integer', 'between:1,31'],
            'term_offset'          => ['nullable', 'integer', 'between:0,60'],
            'start_date'           => ['required', 'date'],
            'end_date'             => ['nullable', 'date', 'after_or_equal:start_date'],
            'lead_days'            => ['required', 'integer', 'between:0,30'],
            'amount_mode'          => ['required', 'in:fixed,variable'],
            'amount'               => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'expense_category_id'  => ['nullable', 'exists:expense_categories,id'],
            'vendor_id'            => ['nullable', 'exists:vendors,id'],
            'payee'                => ['nullable', 'string', 'max:150'],
            'income_source_id'     => ['nullable', 'exists:income_sources,id'],
            'income_payer_id'      => ['nullable', 'exists:income_payers,id'],
            'payer_name'           => ['nullable', 'string', 'max:150'],
            'facility'             => ['nullable', 'string', 'max:100'],
            'hire_days'            => ['nullable', 'integer', 'between:1,31'],
            'school_class_id'      => ['nullable', 'exists:school_classes,id'],
            'subject_id'           => ['nullable', 'exists:subjects,id'],
            'fee_item_id'          => ['nullable', 'exists:fee_items,id'],
            'default_method'       => ['nullable', Rule::in(array_keys(Finance::METHODS))],
            'notes'                => ['nullable', 'string', 'max:2000'],
        ], ['end_date.after_or_equal' => 'The end date cannot be before the start date.']);

        $errors = [];

        if (in_array($d['frequency'], ['weekly', 'fortnightly'], true) && ! isset($d['weekday'])) {
            $errors['weekday'] = 'Choose the day of the week.';
        }

        if (in_array($d['frequency'], ['monthly', 'bimonthly', 'quarterly'], true) && empty($d['day_of_month'])) {
            $errors['day_of_month'] = 'Choose the day of the month.';
        }

        if ($d['amount_mode'] === 'fixed' && (float) ($d['amount'] ?? 0) <= 0) {
            $errors['amount'] = 'Enter the fixed amount, or choose "varies each time".';
        }

        if ($d['kind'] === 'expense') {
            if (empty($d['expense_category_id'])) {
                $errors['expense_category_id'] = 'Choose a category.';
            }

            if (empty($d['vendor_id']) && blank($d['payee'] ?? null)) {
                $errors['vendor_id'] = 'Choose the vendor, or write who is paid.';
            }
        } else {
            if (empty($d['income_source_id'])) {
                $errors['income_source_id'] = 'Choose a source.';
            }

            if (empty($d['income_payer_id']) && blank($d['payer_name'] ?? null)) {
                $errors['income_payer_id'] = 'Choose who pays, or write their name.';
            }

            if (($d['income_source_id'] ?? null) && IncomeSource::whereKey($d['income_source_id'])->value('kind') === 'hire' && blank($d['facility'] ?? null)) {
                $errors['facility'] = 'Say which facility is hired.';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $isExpense = $d['kind'] === 'expense';

        return [
            'kind' => $d['kind'], 'name' => trim($d['name']), 'description_template' => $d['description_template'] ?? null,
            'frequency' => $d['frequency'], 'weekday' => in_array($d['frequency'], ['weekly', 'fortnightly'], true) ? (int) $d['weekday'] : null,
            'day_of_month' => in_array($d['frequency'], ['monthly', 'bimonthly', 'quarterly', 'yearly'], true) ? (int) ($d['day_of_month'] ?? Carbon::parse($d['start_date'])->day) : null,
            'term_offset' => (int) ($d['term_offset'] ?? 0), 'start_date' => $d['start_date'], 'end_date' => $d['end_date'] ?? null,
            'lead_days' => (int) $d['lead_days'], 'amount_mode' => $d['amount_mode'], 'amount' => round((float) ($d['amount'] ?? 0), 2),
            'expense_category_id' => $isExpense ? $d['expense_category_id'] : null, 'vendor_id' => $isExpense ? ($d['vendor_id'] ?? null) : null,
            'payee' => $isExpense && filled($d['payee'] ?? null) ? trim($d['payee']) : null,
            'income_source_id' => $isExpense ? null : $d['income_source_id'], 'income_payer_id' => $isExpense ? null : ($d['income_payer_id'] ?? null),
            'payer_name' => ! $isExpense && filled($d['payer_name'] ?? null) ? trim($d['payer_name']) : null,
            'facility' => ! $isExpense && filled($d['facility'] ?? null) ? trim($d['facility']) : null, 'hire_days' => (int) ($d['hire_days'] ?? 1) ?: 1,
            'school_class_id' => $d['school_class_id'] ?? null, 'subject_id' => $d['subject_id'] ?? null, 'fee_item_id' => $isExpense ? ($d['fee_item_id'] ?? null) : null,
            'default_method' => $d['default_method'] ?? null, 'notes' => $d['notes'] ?? null,
        ];
    }
}