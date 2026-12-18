<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\ExpenseFile;
use App\Models\FeeItem;
use App\Models\RemedialGroup;
use App\Models\Requisition;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Vendor;
use App\Support\EvidenceImages;
use App\Support\ExpenseNotices;
use App\Support\Finance;
use App\Support\FeeBilling;
use App\Support\LearnerCsv;
use App\Support\LessonKit;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    /* ================================================================
     |  The list
     * ================================================================ */

    public function index(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $query = $this->query($request);

        $listed = (clone $query)->whereNotIn('status', ['rejected', 'void'])->sum('amount');

        $thisTerm = Expense::where('term', $term)->where('year', $year);

        return view('expenses.index', [
            'expenses'   => $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'listed'     => round((float) $listed, 2),
            'categories' => ExpenseCategory::orderBy('sort_order')->get(),
            'vendors'    => Vendor::orderBy('name')->get(['id', 'name']),
            'classes'    => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'counts'     => Expense::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'stats'      => [
                'term'      => $term,
                'year'      => $year,
                'spent'     => round((float) (clone $thisTerm)->where('status', 'paid')->sum('amount'), 2),
                'committed' => round((float) (clone $thisTerm)->where('status', 'approved')->sum('amount'), 2),
                'pending'   => Expense::where('status', 'pending')->count(),
                'over'      => Finance::overBudget($term, $year)->count(),
            ],
            'canManage'  => $request->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->query($request)->with(['feeItem', 'subject', 'approver'])->orderBy('expense_date')->orderBy('id')->limit(10000)->get()
            ->map(fn ($e) => [
                $e->number, $e->expense_date->format('Y-m-d'), $e->category?->group, $e->category?->name, $e->payeeName(), $e->description,
                number_format((float) $e->amount, 2, '.', ''), $e->statusMeta()[0], Finance::METHODS[$e->method] ?? '', $e->reference,
                $e->paid_on?->format('Y-m-d'), $e->schoolClass?->name, $e->subject?->name, $e->feeItem?->name, $e->creator?->name, $e->approver?->name,
            ])->all();

        \App\Support\Audit::note('export', 'Exported the expenses list (' . count($rows) . ' expenses)');

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            LearnerCsv::write($handle, ['Number', 'Date', 'Group', 'Category', 'Paid to', 'Description', 'Amount (KES)', 'Status', 'Method', 'Reference',
                'Paid on', 'Grade', 'Learning area', 'Fee item', 'Recorded by', 'Approved by'], $rows);
            fclose($handle);
        }, 'expenses-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ================================================================
     |  Recording
     * ================================================================ */

    public function create(Request $request): View
    {
        $expense = new Expense(['expense_date' => today()]);
        $rows    = null;
        $req     = null;

        if ($request->filled('requisition')) {
            $req = Requisition::with('items')->where('status', 'approved')->find($request->input('requisition'));
        }

        if ($req) {
            $expense->fill([
                'description' => $req->title, 'school_class_id' => $req->school_class_id, 'subject_id' => $req->subject_id,
                'lesson_plan_id' => $req->lesson_plan_id, 'remedial_group_id' => $req->remedial_group_id, 'requisition_id' => $req->id,
            ]);
            $rows = $req->items->map(fn ($i) => ['description' => $i->description, 'quantity' => (float) $i->quantity, 'unit_price' => (float) $i->unit_price])->all();
        }

        foreach (['remedial_group' => 'remedial_group_id', 'lesson_plan' => 'lesson_plan_id', 'school_class_id' => 'school_class_id', 'subject_id' => 'subject_id', 'income' => 'income_id'] as $param => $column) {
            if (! $req && $request->filled($param)) {
                $expense->{$column} = (int) $request->input($param);
            }
        }

        return view('expenses.form', $this->formData() + [
            'expense' => $expense, 'editing' => false, 'rows' => $rows, 'requisition' => $req,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user  = $request->user();
        $lines = $this->lines($request);
        $data  = $this->validated($request, $lines);

        $amount = $lines ? round(array_sum(array_column($lines, 'amount')), 2) : round((float) $data['amount'], 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'The total must be more than zero.']);
        }

        $req = ! empty($data['requisition_id'])
            ? Requisition::where('status', 'approved')->find($data['requisition_id'])
            : null;

        $covered = $req && $amount <= (float) $req->estimated_total * (1 + (int) config('finance.requisition_tolerance', 10) / 100);
        $needs   = ! $covered && Finance::needsApproval($amount, $user);
        $payNow  = $request->boolean('pay_now');

        if ($needs && $payNow) {
            throw ValidationException::withMessages([
                'pay_now' => 'This is above KES ' . number_format(Finance::threshold()) . ', so it needs approval before it can be paid. Save it, and mark it paid once it is approved.',
            ]);
        }

        $this->checkDuplicate($request, $data, $amount, null);
        $this->checkFund($data, $amount, null);

        $date    = Carbon::parse($data['expense_date']);
        $isLead  = $user->hasAnyRole(['admin', 'headteacher']);
        $status  = $needs ? 'pending' : ($payNow ? 'paid' : 'approved');

        $expense = DB::transaction(function () use ($data, $lines, $amount, $date, $user, $status, $needs, $covered, $req, $isLead, $payNow, $request) {
            $expense = Expense::create($this->attributes($data, $date) + [
                'amount'      => $amount,
                'status'      => $status,
                'created_by'  => $user->id,
                'approved_by' => $needs ? null : ($covered ? $req->reviewed_by : ($isLead ? $user->id : null)),
                'approved_at' => $needs ? null : now(),
                'review_note' => $needs ? null : ($covered ? "Covered by requisition {$req->number}" : ($isLead ? null : 'Within the approval limit')),
                'method'      => $payNow ? $data['method'] : null,
                'reference'   => $payNow ? $this->reference($data) : null,
                'paid_on'     => $payNow ? ($data['paid_on'] ?? today()) : null,
                'paid_by'     => $payNow ? $user->id : null,
            ]);

            $expense->update(['number' => Finance::number($expense)]);

            foreach ($lines as $line) {
                $expense->items()->create($line);
            }

            $this->saveFiles($request, $expense);

            if ($req) {
                $req->update(['status' => 'purchased']);
            }

            return $expense;
        });

        if ($needs) {
            ExpenseNotices::email(Finance::approvers(), "Expense awaiting your approval: {$expense->number}",
                "{$user->name} recorded an expense of KES " . number_format($amount, 2) . " for \"{$expense->description}\" ({$expense->payeeName()}).\n\n"
                . 'It is above the approval limit of KES ' . number_format(Finance::threshold()) . ".\n\nReview it here:\n" . route('expenses.show', $expense));
        }

        if ($req) {
            ExpenseNotices::email(ExpenseNotices::to($req->requester), "Your request was bought: {$req->number}",
                "Your request \"{$req->title}\" has been purchased (KES " . number_format($amount, 2) . ').');
        }

        return redirect()->route('expenses.show', $expense)
            ->with('success', $this->savedMessage($expense, $needs, $payNow));
    }

    public function show(Request $request, Expense $expense): View
    {
        $expense->load(['category', 'vendor', 'schoolClass', 'subject', 'feeItem', 'teacher.user', 'remedialGroup', 'lessonPlan',
            'requisition.requester', 'creator', 'approver', 'payer', 'voider', 'items', 'files']);

        $user  = $request->user();
        $mine  = (int) $expense->created_by === (int) $user->id;
        $isAdmin = $user->hasRole('admin');

        return view('expenses.show', [
            'expense'    => $expense,
            'canManage'  => $user->hasAnyRole(['admin', 'bursar']),
            'canApprove' => $user->hasAnyRole(['admin', 'headteacher']) && ($isAdmin || ! $mine),
            'budget'     => Finance::budget($expense->expense_expense_category_id ?? $expense->expense_category_id, $expense->term, $expense->year),
            'history'    => $isAdmin
                ? DB::table('audit_logs')->where('auditable_type', 'Expense')->where('auditable_id', $expense->id)->orderByDesc('id')->limit(10)->get()
                : collect(),
            'threshold'  => Finance::threshold(),
        ]);
    }

    public function edit(Expense $expense): View|RedirectResponse
    {
        if (in_array($expense->source, ['payroll', 'stock'], true) && $expense->status !== 'pending') {
            return redirect()->route('expenses.show', $expense)->with('error', 'Payroll expenses are managed from the payroll run. You can still mark a statutory payment as paid here.');
        }
        if (in_array($expense->status, ['void'], true)) {
            return redirect()->route('expenses.show', $expense)->with('error', 'A void expense cannot be edited.');
        }

        $expense->load(['items', 'files']);

        return view('expenses.form', $this->formData() + [
            'expense' => $expense, 'editing' => true,
            'rows'    => $expense->items->map(fn ($i) => ['description' => $i->description, 'quantity' => (float) $i->quantity, 'unit_price' => (float) $i->unit_price])->all() ?: null,
            'requisition' => $expense->requisition,
        ]);
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        abort_if($expense->status === 'void', 403);
        abort_if(in_array($expense->source, ['payroll', 'stock'], true) && $expense->status !== 'pending', 403);

        $user  = $request->user();
        $paid  = $expense->status === 'paid';
        $lines = $paid ? [] : $this->lines($request);
        $data  = $this->validated($request, $lines, $expense, $paid);

        DB::transaction(function () use ($request, $expense, $data, $lines, $paid, $user) {
            if ($paid) {
                // What was paid is fixed. Void it and enter it again to change the amount, method or date.
                $expense->update(Arr_only($this->attributes($data, $expense->expense_date), ['vendor_id', 'payee', 'description', 'notes',
                    'school_class_id', 'subject_id', 'fee_item_id', 'teacher_id', 'remedial_group_id', 'lesson_plan_id']));
            } else {
                $date   = Carbon::parse($data['expense_date']);
                $amount = $lines ? round(array_sum(array_column($lines, 'amount')), 2) : round((float) $data['amount'], 2);

                if ($amount <= 0) {
                    throw ValidationException::withMessages(['amount' => 'The total must be more than zero.']);
                }
                $this->checkFund($data, $amount, $expense->id);
                $needs = Finance::needsApproval($amount, $user);

                $expense->update($this->attributes($data, $date) + [
                    'amount' => $amount,
                    'status' => $needs ? 'pending' : 'approved',
                    'approved_by' => $needs ? null : ($user->hasAnyRole(['admin', 'headteacher']) ? $user->id : $expense->approved_by),
                    'approved_at' => $needs ? null : ($expense->approved_at ?? now()),
                    'review_note' => $needs ? null : $expense->review_note,
                ]);

                $expense->items()->delete();

                foreach ($lines as $line) {
                    $expense->items()->create($line);
                }
            }

            foreach ($expense->files()->whereIn('id', array_map('intval', (array) $request->input('remove_files', [])))->get() as $old) {
                EvidenceImages::delete($old->path, $old->thumb_path);
                $old->delete();
            }

            $this->saveFiles($request, $expense);
        });

        return redirect()->route('expenses.show', $expense)->with('success', 'Expense updated.');
    }

    /* ================================================================
     |  Approval and payment
     * ================================================================ */

    public function approve(Request $request, Expense $expense): RedirectResponse
    {
        $user = $request->user();

        if ($expense->status !== 'pending') {
            return back()->with('error', 'This expense is not waiting for approval.');
        }

        if ((int) $expense->created_by === (int) $user->id && ! $user->hasRole('admin')) {
            return back()->with('error', 'Someone else must approve an expense you recorded.');
        }

        $expense->update([
            'status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now(),
            'review_note' => trim((string) $request->input('note', '')) ?: null,
        ]);

        ExpenseNotices::email(ExpenseNotices::to($expense->creator), "Expense approved: {$expense->number}",
            "{$user->name} approved \"{$expense->description}\" (KES " . number_format((float) $expense->amount, 2) . ").\n\nIt can now be paid:\n" . route('expenses.show', $expense));

        return back()->with('success', 'Approved. The bursar can now pay it.');
    }

    public function reject(Request $request, Expense $expense): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:300']], ['note.required' => 'Say why it is being rejected.']);

        if ($expense->status !== 'pending') {
            return back()->with('error', 'This expense is not waiting for approval.');
        }

        $expense->update(['status' => 'rejected', 'approved_by' => $request->user()->id, 'approved_at' => now(), 'review_note' => $data['note']]);

        ExpenseNotices::email(ExpenseNotices::to($expense->creator), "Expense rejected: {$expense->number}",
            "{$request->user()->name} rejected \"{$expense->description}\" with this reason:\n\n{$data['note']}\n\nYou can edit it and resubmit:\n" . route('expenses.edit', $expense));

        return back()->with('success', 'Rejected. The person who recorded it has been told.');
    }

    public function pay(Request $request, Expense $expense): RedirectResponse
    {
        if ($expense->status !== 'approved') {
            return back()->with('error', 'Only an approved expense can be paid.');
        }

        $data = $request->validate([
            'method'    => ['required', Rule::in(array_keys(Finance::METHODS))],
            'paid_on'   => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:40'],
        ]);

        $reference = $this->reference($data);

        $this->checkReference($data['method'], $reference, $expense->id);

        $expense->update([
            'status' => 'paid', 'method' => $data['method'], 'reference' => $reference,
            'paid_on' => $data['paid_on'], 'paid_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Marked as paid.');
    }

    public function void(Request $request, Expense $expense): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']], ['reason.required' => 'Say why it is being voided.']);

        if ($expense->status === 'void') {
            return back()->with('error', 'This expense is already void.');
        }
        if ($expense->source === 'payroll') {
            return back()->with('error', 'Payroll expenses cannot be voided here. Reopen the payroll run instead (an administrator can, until anything is paid).');
        }

        $expense->update(['status' => 'void', 'void_reason' => $data['reason'], 'voided_by' => $request->user()->id, 'voided_at' => now()]);

        if ($expense->requisition_id) {
            Requisition::where('id', $expense->requisition_id)->where('status', 'purchased')->update(['status' => 'approved']);
        }

        return back()->with('success', 'Voided. It no longer counts in any total.');
    }

    /* ================================================================
     |  Receipts
     * ================================================================ */

    public function file(Request $request, ExpenseFile $file)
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
        return Expense::query()
            ->with(['category', 'vendor', 'schoolClass', 'creator'])
            ->when($request->input('status'), fn ($q, $s) => $s === 'open' ? $q->whereIn('status', ['pending', 'approved']) : $q->where('status', $s))
            ->when($request->input('category'), fn ($q, $c) => $q->where('expense_category_id', $c))
            ->when($request->input('vendor'), fn ($q, $v) => $q->where('vendor_id', $v))
            ->when($request->input('method'), fn ($q, $m) => $q->where('method', $m))
            ->when($request->input('school_class_id'), fn ($q, $c) => $q->where('school_class_id', $c))
            ->when($request->input('term'), fn ($q, $t) => $q->where('term', $t))
            ->when($request->input('year'), fn ($q, $y) => $q->where('year', $y))
            ->when($request->input('from'), fn ($q, $d) => $q->whereDate('expense_date', '>=', $d))
            ->when($request->input('to'), fn ($q, $d) => $q->whereDate('expense_date', '<=', $d))
            ->when($request->input('q'), function ($q, $s) {
                $q->where(function ($w) use ($s) {
                    $w->where('description', 'like', "%{$s}%")->orWhere('payee', 'like', "%{$s}%")->orWhere('number', 'like', "%{$s}%")
                      ->orWhere('reference', 'like', "%{$s}%")->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', "%{$s}%"));
                });
            });
    }

    private function formData(): array
    {
        [, $year] = FeeBilling::defaultPeriod();

        $budgets = [];

        foreach (DB::table('expense_budgets')->where('year', $year)->get() as $b) {
            $budgets[$b->expense_category_id][$b->term]['budget'] = (float) $b->amount;
        }

        foreach (Finance::spendByCategory($year) as $cat => $terms) {
            foreach ($terms as $t => $row) {
                $budgets[$cat][$t]['used'] = $row['paid'] + $row['committed'];
            }
        }

        return [
            'categories'   => ExpenseCategory::where('active', true)->orderBy('sort_order')->get()->groupBy('group'),
            'vendors'      => Vendor::where('active', true)->orderBy('name')->get(['id', 'name']),
            'classes'      => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'subjects'     => Subject::orderBy('name')->get(),
            'feeItems'     => FeeItem::orderBy('name')->get(),
            'teachers'     => Teacher::with('user')->get()->sortBy(fn ($t) => $t->user?->name)->values(),
            'groups'       => RemedialGroup::whereIn('status', ['planned', 'active'])->orderBy('name')->get(['id', 'name']),
            'funds'        => \App\Models\Income::with('payer')->where('restricted', true)->where('in_kind', false)->whereIn('status', ['partial', 'received'])
                ->orderByDesc('income_date')->get()
                ->map(fn ($i) => ['id' => $i->id, 'label' => $i->number . ': ' . $i->title . ' (' . $i->payerName() . ')', 'balance' => \App\Support\OtherIncome::fundBalance($i)])->all(),
            'budgets'      => $budgets,
            'budgetYear'   => $year,
            'threshold'    => Finance::threshold(),
            'maxFiles'     => (int) config('finance.max_files'),
        ];
    }

    /**
     * The itemised lines from the form, without empty rows.
     */
    private function lines(Request $request): array
    {
        $lines = collect((array) $request->input('items', []))
            ->map(fn ($r) => [
                'description' => trim((string) ($r['description'] ?? '')),
                'quantity'    => (float) ($r['quantity'] ?? 1),
                'unit_price'  => (float) ($r['unit_price'] ?? 0),
            ])
            ->filter(fn ($r) => $r['description'] !== '' || $r['unit_price'] > 0)
            ->map(fn ($r) => $r + ['amount' => round($r['quantity'] * $r['unit_price'], 2)])
            ->values()
            ->all();

        foreach ($lines as $line) {
            if ($line['description'] === '') {
                throw ValidationException::withMessages(['items' => 'Every line needs a description.']);
            }
        }

        return $lines;
    }

    private function validated(Request $request, array $lines, ?Expense $expense = null, bool $paid = false): array
    {
        $data = $request->validate([
            'expense_date'        => [$paid ? 'nullable' : 'required', 'date', 'before_or_equal:today'],
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'vendor_id'           => ['nullable', 'exists:vendors,id'],
            'payee'               => ['nullable', 'string', 'max:150'],
            'description'         => ['required', 'string', 'max:255'],
            'notes'               => ['nullable', 'string', 'max:3000'],
            'amount'              => [$lines || $paid ? 'nullable' : 'required', 'numeric', 'min:1', 'max:100000000'],
            'school_class_id'     => ['nullable', 'exists:school_classes,id'],
            'subject_id'          => ['nullable', 'exists:subjects,id'],
            'fee_item_id'         => ['nullable', 'exists:fee_items,id'],
            'teacher_id'          => ['nullable', 'exists:teachers,id'],
            'remedial_group_id'   => ['nullable', 'exists:remedial_groups,id'],
            'income_id'           => ['nullable', 'exists:incomes,id'],
            'lesson_plan_id'      => ['nullable', 'exists:lesson_plans,id'],
            'requisition_id'      => ['nullable', 'integer'],
            'pay_now'             => ['nullable', 'boolean'],
            'method'              => ['nullable', Rule::in(array_keys(Finance::METHODS))],
            'paid_on'             => ['nullable', 'date', 'before_or_equal:today'],
            'reference'           => ['nullable', 'string', 'max:40'],
            'files'               => ['nullable', 'array', 'max:' . (int) config('finance.max_files')],
            'files.*'             => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:' . ((int) config('finance.max_file_mb') * 1024)],
        ], [
            'files.*.mimes' => 'Receipts must be photos (JPG, PNG, WebP) or PDFs.',
            'files.*.max'   => 'Each receipt can be at most ' . config('finance.max_file_mb') . ' MB.',
        ]);

        if (blank($data['vendor_id'] ?? null) && blank($data['payee'] ?? null)) {
            throw ValidationException::withMessages(['vendor_id' => 'Choose the vendor, or write who was paid.']);
        }

        if ($request->boolean('pay_now') && ! $expense) {
            if (blank($data['method'] ?? null)) {
                throw ValidationException::withMessages(['method' => 'Choose how it was paid.']);
            }

            $reference = $this->reference($data);
            $this->checkReference($data['method'], $reference, null);
        }

        return $data;
    }

    private function attributes(array $data, $date): array
    {
        $date = $date instanceof Carbon ? $date : Carbon::parse($date);

        return [
            'expense_date'        => $date,
            'term'                => LessonKit::term($date),
            'year'                => $date->year,
            'expense_category_id' => $data['expense_category_id'],
            'vendor_id'           => $data['vendor_id'] ?? null,
            'payee'               => filled($data['payee'] ?? null) ? trim($data['payee']) : null,
            'description'         => trim($data['description']),
            'notes'               => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            'school_class_id'     => $data['school_class_id'] ?? null,
            'subject_id'          => $data['subject_id'] ?? null,
            'fee_item_id'         => $data['fee_item_id'] ?? null,
            'teacher_id'          => $data['teacher_id'] ?? null,
            'remedial_group_id'   => $data['remedial_group_id'] ?? null,
            'income_id'           => $data['income_id'] ?? null,
            'lesson_plan_id'      => $data['lesson_plan_id'] ?? null,
            'requisition_id'      => $data['requisition_id'] ?? null,
        ];
    }

    private function reference(array $data): ?string
    {
        $reference = strtoupper(trim((string) ($data['reference'] ?? '')));

        if (in_array($data['method'] ?? null, Finance::NEEDS_REFERENCE, true) && $reference === '') {
            throw ValidationException::withMessages(['reference' => 'Enter the transaction code or cheque number for this payment.']);
        }

        return $reference !== '' ? $reference : null;
    }

    /**
     * The same M-Pesa or bank reference is never paid out twice.
     */
    private function checkReference(?string $method, ?string $reference, ?int $ignore): void
    {
        if (! $reference || ! in_array($method, Finance::NEEDS_REFERENCE, true)) {
            return;
        }

        $other = Expense::where('status', 'paid')->where('method', $method)->whereRaw('upper(reference) = ?', [$reference])
            ->when($ignore, fn ($q, $id) => $q->where('id', '!=', $id))->first();

        if ($other) {
            throw ValidationException::withMessages([
                'reference' => "That reference was already used for {$other->number} ({$other->description}). Check you are not recording the same payment twice.",
            ]);
        }
    }
    /**
     * Spending from a restricted fund cannot be more than the fund holds.
     */
    private function checkFund(array $data, float $amount, ?int $ignore): void
    {
        if (empty($data['income_id'])) {
            return;
        }

        $income = \App\Models\Income::find($data['income_id']);

        if (! $income || ! $income->restricted || $income->in_kind) {
            throw ValidationException::withMessages(['income_id' => 'That is not a restricted cash fund.']);
        }

        $left = \App\Support\OtherIncome::fundBalance($income, $ignore);

        if ($amount > $left + 0.004) {
            throw ValidationException::withMessages([
                'income_id' => "{$income->number} has only KES " . number_format(max(0, $left), 2) . ' left. Spend less, or choose another source of funds.',
            ]);
        }
    }
    private function checkDuplicate(Request $request, array $data, float $amount, ?int $ignore): void
    {
        if (empty($data['vendor_id']) || $request->boolean('confirm_duplicate')) {
            return;
        }

        $same = Expense::whereNotIn('status', ['void', 'rejected'])->where('vendor_id', $data['vendor_id'])
            ->whereDate('expense_date', $data['expense_date'])->where('amount', $amount)
            ->when($ignore, fn ($q, $id) => $q->where('id', '!=', $id))->first();

        if ($same) {
            throw ValidationException::withMessages([
                'duplicate' => "This looks like a duplicate of {$same->number}: the same vendor, date and amount. Tick the box to record it anyway.",
            ]);
        }
    }

    private function saveFiles(Request $request, Expense $expense): void
    {
        foreach (array_values(array_filter((array) $request->file('files', []))) as $upload) {
            $expense->files()->create(EvidenceImages::store($upload, 'expenses/' . $expense->year . '/' . $expense->id));
        }
    }

    private function savedMessage(Expense $expense, bool $needs, bool $payNow): string
    {
        $message = $needs
            ? "Saved as {$expense->number}. It is above the approval limit, so it is waiting for the headteacher."
            : ($payNow ? "Recorded as paid: {$expense->number}." : "Saved as {$expense->number}. It is approved and ready to pay.");

        $budget = Finance::budget($expense->expense_category_id, $expense->term, $expense->year);

        if ($budget['budget'] > 0 && $budget['used'] > $budget['budget']) {
            $message .= ' Note: ' . $expense->category?->name . ' is now over its Term ' . $expense->term . ' budget (KES '
                . number_format($budget['used']) . ' of KES ' . number_format($budget['budget']) . ').';
        }

        return $message;
    }
}