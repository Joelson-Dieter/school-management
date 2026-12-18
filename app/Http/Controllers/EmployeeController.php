<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PayItem;
use App\Models\Teacher;
use App\Models\User;
use App\Support\Finance;
use App\Support\Payroll\PayrollExport;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::query()
            ->when($request->input('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('staff_no', 'like', "%{$s}%")->orWhere('job_title', 'like', "%{$s}%")))
            ->when($request->input('status') !== 'all', fn ($q) => $q->where('status', $request->input('status', 'active')))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('payroll.employees.index', [
            'employees' => $employees,
            'stats'     => [
                'active'   => Employee::where('status', 'active')->count(),
                'monthly'  => round((float) Employee::where('status', 'active')->sum('basic_salary'), 2),
                'no_pay'   => Employee::where('status', 'active')->where('basic_salary', '<=', 0)->count(),
                'no_pin'   => Employee::where('status', 'active')->get()->filter(fn ($e) => blank($e->kra_pin))->count(),
            ],
            'teachers'  => Teacher::with('user')->whereNotIn('id', Employee::whereNotNull('teacher_id')->pluck('teacher_id'))->get()->sortBy(fn ($t) => $t->user?->name)->values(),
        ]);
    }

    public function create(): View
    {
        return view('payroll.employees.form', $this->formData() + ['employee' => new Employee(['status' => 'active', 'pay_method' => 'bank', 'employment_type' => 'permanent']), 'editing' => false, 'applied' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $employee = DB::transaction(function () use ($data, $request) {
            $employee = Employee::create($this->attributes($data) + ['status' => 'active']);
            $this->syncItems($employee, (array) $request->input('items', []));

            return $employee;
        });

        return redirect()->route('employees.show', $employee)->with('success', "{$employee->name} added.");
    }

    public function show(Employee $employee): View
    {
        $employee->load(['payItems', 'user', 'teacher', 'advances' => fn ($q) => $q->orderByDesc('id')]);

        return view('payroll.employees.show', [
            'employee' => $employee,
            'slips'    => $employee->payslips()->with('run')->whereHas('run', fn ($q) => $q->whereIn('status', ['approved', 'paid']))->get()
                ->sortByDesc(fn ($s) => $s->run->year * 100 + $s->run->month)->take(12)->values(),
            'methods'  => Finance::METHODS,
        ]);
    }

    public function edit(Employee $employee): View
    {
        $employee->load('payItems');

        return view('payroll.employees.form', $this->formData() + [
            'employee' => $employee, 'editing' => true, 'applied' => $employee->payItems->pluck('amount', 'pay_item_id')->all(),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validated($request, $employee);

        DB::transaction(function () use ($employee, $data, $request) {
            $employee->update($this->attributes($data));
            $this->syncItems($employee, (array) $request->input('items', []));
        });

        return redirect()->route('employees.show', $employee)->with('success', 'Employee updated.');
    }

    public function leave(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate(['end_date' => ['required', 'date']]);

        $employee->update(['end_date' => $data['end_date'], 'status' => Carbon::parse($data['end_date'])->isPast() ? 'inactive' : 'active']);

        return back()->with('success', 'Last day recorded. They are paid up to that day in the payroll for that month.');
    }

    public function rejoin(Employee $employee): RedirectResponse
    {
        $employee->update(['end_date' => null, 'status' => 'active']);

        return back()->with('success', "{$employee->name} is active again.");
    }

    /**
     * Add teachers (school-paid ones) as employees in one go.
     */
    public function import(Request $request): RedirectResponse
    {
        $ids = array_map('intval', (array) $request->input('teachers', []));

        $made = 0;

        foreach (Teacher::with('user')->whereIn('id', $ids)->get() as $teacher) {
            if (Employee::where('teacher_id', $teacher->id)->exists() || ! $teacher->user) {
                continue;
            }

            Employee::create([
                'name' => $teacher->user->name, 'email' => $teacher->user->email, 'teacher_id' => $teacher->id, 'user_id' => $teacher->user_id,
                'job_title' => 'Teacher', 'status' => 'active', 'basic_salary' => 0, 'pay_method' => 'bank', 'employment_type' => 'permanent',
            ]);

            $made++;
        }

        return back()->with($made ? 'success' : 'error', $made
            ? "{$made} added. Open each one and set the salary and statutory numbers. They are not paid until a salary is set."
            : 'Nobody was added.');
    }

    /* ================================================================
     |  Salary advances
     * ================================================================ */

    public function advance(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'amount'      => ['required', 'numeric', 'min:1', 'max:10000000'],
            'installment' => ['required', 'numeric', 'min:1', 'lte:amount'],
            'issued_on'   => ['required', 'date', 'before_or_equal:today'],
            'method'      => ['required', Rule::in(array_keys(Finance::METHODS))],
            'reference'   => ['nullable', 'string', 'max:40'],
            'reason'      => ['nullable', 'string', 'max:200'],
        ], ['installment.lte' => 'The monthly recovery cannot be more than the advance.']);

        DB::transaction(function () use ($data, $employee, $request) {
            $user    = $request->user();
            $advance = EmployeeAdvance::create([
                'employee_id' => $employee->id, 'amount' => $data['amount'], 'installment' => $data['installment'], 'balance' => $data['amount'],
                'issued_on' => $data['issued_on'], 'reason' => $data['reason'] ?? null, 'status' => 'active', 'created_by' => $user->id,
            ]);

            $category = ExpenseCategory::firstOrCreate(['name' => 'Allowances and reimbursements'], ['group' => 'Staff', 'kind' => 'operating', 'sort_order' => 81, 'active' => true]);
            $date     = Carbon::parse($data['issued_on']);

            // The cash leaves now, so it is an expense now. Recoveries reduce the salary paid later.
            $expense = Expense::create([
                'expense_date' => $date, 'term' => \App\Support\LessonKit::term($date), 'year' => $date->year, 'expense_category_id' => $category->id,
                'payee' => $employee->name, 'description' => 'Salary advance: ' . $employee->name, 'notes' => $data['reason'] ?? null,
                'amount' => $data['amount'], 'status' => 'paid', 'method' => $data['method'], 'reference' => filled($data['reference'] ?? null) ? strtoupper(trim($data['reference'])) : null,
                'paid_on' => $date, 'paid_by' => $user->id, 'created_by' => $user->id, 'approved_by' => $user->id, 'approved_at' => now(),
                'review_note' => 'Salary advance', 'teacher_id' => $employee->teacher_id, 'source' => 'advance', 'source_key' => 'adv' . $advance->id,
            ]);

            $expense->update(['number' => Finance::number($expense)]);
            $advance->update(['expense_id' => $expense->id]);
        });

        return back()->with('success', 'Advance recorded and added to Expenses. It will be recovered from salary at the monthly amount.');
    }

    public function cancelAdvance(Request $request, Employee $employee, EmployeeAdvance $advance): RedirectResponse
    {
        abort_unless((int) $advance->employee_id === (int) $employee->id, 404);

        if ($advance->status !== 'active' || round((float) $advance->balance, 2) !== round((float) $advance->amount, 2)) {
            return back()->with('error', 'Part of this advance has already been recovered, so it cannot be cancelled.');
        }

        DB::transaction(function () use ($advance, $request) {
            $advance->update(['status' => 'cancelled']);
            $advance->expense?->update(['status' => 'void', 'void_reason' => 'Advance cancelled', 'voided_by' => $request->user()->id, 'voided_at' => now()]);
        });

        return back()->with('success', 'Advance cancelled, and its expense voided.');
    }

    /* ================================================================
     |  A year's pay, month by month
     * ================================================================ */

    public function annual(Request $request, Employee $employee): View
    {
        $year = max(2024, min(2100, (int) $request->input('year', now()->year)));

        return view('payroll.employees.annual', ['employee' => $employee, 'year' => $year, 'a' => PayrollExport::annual($employee, $year)]);
    }

    /* ---------------------------------------------------------------- */

    private function formData(): array
    {
        return [
            'items'    => PayItem::where('active', true)->orderBy('sort_order')->get(),
            'teachers' => Teacher::with('user')->get()->sortBy(fn ($t) => $t->user?->name)->values(),
            'users'    => User::role(['admin', 'headteacher', 'bursar', 'teacher'])->orderBy('name')->get(['id', 'name', 'email']),
            'methods'  => ['bank' => 'Bank transfer', 'mpesa' => 'M-Pesa', 'cash' => 'Cash', 'cheque' => 'Cheque'],
        ];
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
            'name'              => ['required', 'string', 'max:150'],
            'staff_no'          => ['nullable', 'string', 'max:30', Rule::unique('employees', 'staff_no')->ignore($employee?->id)],
            'national_id'       => ['nullable', 'string', 'max:20'],
            'kra_pin'           => ['nullable', 'regex:/^[A-Za-z][0-9]{9}[A-Za-z]$/'],
            'nssf_no'           => ['nullable', 'string', 'max:30'],
            'sha_no'            => ['nullable', 'string', 'max:30'],
            'job_title'         => ['nullable', 'string', 'max:100'],
            'department'        => ['nullable', 'string', 'max:100'],
            'employment_type'   => ['required', 'in:permanent,contract,part_time'],
            'start_date'        => ['nullable', 'date'],
            'end_date'          => ['nullable', 'date', 'after_or_equal:start_date'],
            'basic_salary'      => ['required', 'numeric', 'min:0', 'max:100000000'],
            'pay_method'        => ['required', 'in:bank,mpesa,cash,cheque'],
            'bank_name'         => ['nullable', 'string', 'max:80'],
            'bank_account'      => ['nullable', 'string', 'max:40'],
            'mpesa_phone'       => ['nullable', 'string', 'max:30'],
            'email'             => ['nullable', 'email', 'max:150'],
            'phone'             => ['nullable', 'string', 'max:30'],
            'teacher_id'        => ['nullable', 'exists:teachers,id'],
            'user_id'           => ['nullable', 'exists:users,id', Rule::unique('employees', 'user_id')->ignore($employee?->id)],
            'disability_exempt' => ['nullable', 'boolean'],
            'pension'           => ['nullable', 'numeric', 'min:0'],
            'insurance_premium' => ['nullable', 'numeric', 'min:0'],
            'mortgage_interest' => ['nullable', 'numeric', 'min:0'],
            'prmf'              => ['nullable', 'numeric', 'min:0'],
            'notes'             => ['nullable', 'string', 'max:2000'],
        ], [
            'kra_pin.regex'  => 'A KRA PIN looks like A123456789B: a letter, nine digits, a letter.',
            'user_id.unique' => 'That login is already linked to another employee.',
        ]);
    }

    private function attributes(array $d): array
    {
        return [
            'name' => trim($d['name']), 'staff_no' => $d['staff_no'] ?? null, 'national_id' => $d['national_id'] ?? null,
            'kra_pin' => filled($d['kra_pin'] ?? null) ? strtoupper($d['kra_pin']) : null, 'nssf_no' => $d['nssf_no'] ?? null, 'sha_no' => $d['sha_no'] ?? null,
            'job_title' => $d['job_title'] ?? null, 'department' => $d['department'] ?? null, 'employment_type' => $d['employment_type'],
            'start_date' => $d['start_date'] ?? null, 'end_date' => $d['end_date'] ?? null, 'basic_salary' => round((float) $d['basic_salary'], 2),
            'pay_method' => $d['pay_method'], 'bank_name' => $d['bank_name'] ?? null, 'bank_account' => $d['bank_account'] ?? null, 'mpesa_phone' => $d['mpesa_phone'] ?? null,
            'email' => $d['email'] ?? null, 'phone' => $d['phone'] ?? null, 'teacher_id' => $d['teacher_id'] ?? null, 'user_id' => $d['user_id'] ?? null,
            'disability_exempt' => (bool) ($d['disability_exempt'] ?? false),
            'pension' => round((float) ($d['pension'] ?? 0), 2), 'insurance_premium' => round((float) ($d['insurance_premium'] ?? 0), 2),
            'mortgage_interest' => round((float) ($d['mortgage_interest'] ?? 0), 2), 'prmf' => round((float) ($d['prmf'] ?? 0), 2),
            'notes' => $d['notes'] ?? null,
        ];
    }

    private function syncItems(Employee $employee, array $items): void
    {
        $valid = PayItem::pluck('id')->all();

        $employee->payItems()->delete();

        foreach ($items as $itemId => $amount) {
            if (in_array((int) $itemId, $valid, true) && is_numeric($amount) && (float) $amount > 0) {
                $employee->payItems()->create(['pay_item_id' => (int) $itemId, 'amount' => round((float) $amount, 2)]);
            }
        }
    }
}