<?php

namespace App\Http\Controllers;

use App\Models\FeeItem;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Support\FeeBilling;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status');

        $query = Invoice::with('student.section.schoolClass')
            ->when($request->year, fn ($q, $y) => $q->where('year', (int) $y))
            ->when($request->term, fn ($q, $t) => $q->where('term', (int) $t))
            ->when($request->school_class_id, function ($q, $classId) {
                $q->whereHas('student.section', fn ($s) => $s->where('school_class_id', $classId));
            })
            ->when($request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('number', 'like', "%{$search}%")
                      ->orWhereHas('student', function ($s) use ($search) {
                          $s->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('admission_no', 'like', "%{$search}%");
                      });
                });
            });

        if ($status === 'void') {
            $query->where('status', 'void');
        } else {
            $query->where('status', 'open');

            match ($status) {
                'paid'    => $query->whereColumn('paid', '>=', 'total'),
                'overdue' => $query->whereColumn('paid', '<', 'total')
                                   ->whereNotNull('due_date')->whereDate('due_date', '<', today()),
                'partial' => $query->where('paid', '>', 0)->whereColumn('paid', '<', 'total'),
                'unpaid'  => $query->where('paid', '<=', 0)->where('total', '>', 0),
                default   => null,
            };
        }

        $billed    = (float) (clone $query)->sum('total');
        $collected = (float) (clone $query)->sum('paid');

        $invoices = $query->orderByDesc('id')->paginate(20)->withQueryString();

        return view('fees.invoices.index', [
            'invoices' => $invoices,
            'classes'  => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'years'    => Invoice::select('year')->distinct()->orderByDesc('year')->pluck('year'),
            'stats' => [
                'count'       => $invoices->total(),
                'billed'      => $billed,
                'collected'   => $collected,
                'outstanding' => max(0, round($billed - $collected, 2)),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        [$defaultTerm, $defaultYear] = FeeBilling::defaultPeriod();

        $term = (int) $request->input('term', $defaultTerm);
        $year = (int) $request->input('year', $defaultYear);

        $student = $request->filled('student_id')
            ? Student::with('section.schoolClass')->where('status', 'active')->find($request->input('student_id'))
            : null;

        $search   = trim((string) $request->input('q', ''));
        $students = collect();
        $balances = collect();

        if (! $student) {
            $students = FeeBilling::searchStudents($search);
            $balances = FeeBilling::balances($students->pluck('id'));
        }

        $structure = null;
        $existing  = null;

        if ($student) {
            $structure = FeeStructure::with('items.feeItem')
                ->where('school_class_id', $student->section?->school_class_id)
                ->where('term', $term)
                ->where('year', $year)
                ->first();

            $existing = $structure
                ? Invoice::where('student_id', $student->id)->where('fee_structure_id', $structure->id)->first()
                : null;
        }

        return view('fees.invoices.create', compact(
            'student', 'students', 'balances', 'search', 'term', 'year', 'structure', 'existing'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'term'       => ['required', 'integer', 'between:1,3'],
            'year'       => ['required', 'integer', 'between:2020,2100'],
        ]);

        $student = Student::with('section')->findOrFail($data['student_id']);

        $structure = FeeStructure::with('items.feeItem')
            ->where('school_class_id', $student->section?->school_class_id)
            ->where('term', $data['term'])
            ->where('year', $data['year'])
            ->first();

        if (! $structure) {
            return back()->with('error', 'There is no fee structure for this learner\'s grade in that term. Create one first.');
        }

        if ($structure->items->where('is_optional', false)->isEmpty()) {
            return back()->with('error', 'That fee structure has no compulsory items.');
        }

        $existing = Invoice::where('student_id', $student->id)->where('fee_structure_id', $structure->id)->first();

        if ($existing) {
            return redirect()->route('invoices.show', $existing)
                ->with('error', 'This learner already has an invoice for that term. Here it is.');
        }

        $invoice = DB::transaction(fn () => FeeBilling::createInvoice(
            $student, $structure, Invoice::nextSequence($structure->year, $structure->term)
        ));

        return redirect()->route('invoices.show', $invoice)->with('success', 'Invoice created.');
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['student.section.schoolClass', 'items', 'allocations.payment', 'feeStructure.items.feeItem', 'creator']);

        $key = $invoice->year * 10 + $invoice->term;

        $previous = Invoice::where('student_id', $invoice->student_id)
            ->where('status', 'open')
            ->where('id', '!=', $invoice->id)
            ->get()
            ->filter(fn ($i) => ($i->year * 10 + $i->term) < $key && $i->balance > 0)
            ->sum('balance');

        return view('fees.invoices.show', [
            'invoice'  => $invoice,
            'previous' => round($previous, 2),
            'optional' => $invoice->feeStructure
                ? $invoice->feeStructure->items->where('is_optional', true)->values()
                : collect(),
            'feeItems' => FeeItem::where('is_active', true)->orderBy('name')->get(),
            'fees'     => round($invoice->items->where('amount', '>', 0)->sum(fn ($i) => (float) $i->amount), 2),
            'discounts' => round(abs($invoice->items->where('amount', '<', 0)->sum(fn ($i) => (float) $i->amount)), 2),
        ]);
    }

    public function void(Invoice $invoice): RedirectResponse
    {
        if ($invoice->status === 'void') {
            return back()->with('error', 'This invoice is already void.');
        }

        $hasPayments = $invoice->allocations()
            ->whereHas('payment', fn ($q) => $q->where('status', 'valid'))
            ->exists();

        if ($hasPayments) {
            return back()->with('error', 'This invoice has payments recorded against it. Void those payments first.');
        }

        $invoice->update(['status' => 'void']);

        return redirect()->route('invoices.show', $invoice)->with('success', 'Invoice voided.');
    }

    public function addItem(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_if($invoice->status === 'void', 403, 'This invoice is void.');

        $data = $request->validate([
            'type'        => ['required', 'in:fee,discount'],
            'fee_item_id' => ['nullable', 'exists:fee_items,id'],
            'description' => ['nullable', 'string', 'max:150'],
            'amount'      => ['required', 'numeric', 'min:0.01', 'max:100000000'],
        ]);

        $description = trim((string) ($data['description'] ?? ''));

        if ($description === '' && ! empty($data['fee_item_id'])) {
            $description = FeeItem::find($data['fee_item_id'])?->name ?? '';
        }

        if ($description === '') {
            return back()->withInput()->withErrors(['description' => 'Choose a fee item or type a description.']);
        }

        $amount = round(abs((float) $data['amount']), 2) * ($data['type'] === 'discount' ? -1 : 1);

        if (Money::cents($invoice->total) + Money::cents($amount) < Money::cents($invoice->paid)) {
            return back()->withInput()->withErrors([
                'amount' => 'That discount is larger than the unpaid balance. The invoice total cannot fall below what has already been paid.',
            ]);
        }

        $invoice->items()->create([
            'fee_item_id' => $data['fee_item_id'] ?? null,
            'description' => $description,
            'amount'      => $amount,
            'type'        => $data['type'],
        ]);

        $invoice->recalculate();

        FeeBilling::applyCredit($invoice->student_id);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', $data['type'] === 'discount' ? 'Discount applied.' : 'Charge added.');
    }

    public function removeItem(InvoiceItem $invoiceItem): RedirectResponse
    {
        $invoice = $invoiceItem->invoice;

        abort_if($invoice->status === 'void', 403, 'This invoice is void.');

        if (Money::cents($invoice->total) - Money::cents($invoiceItem->amount) < Money::cents($invoice->paid)) {
            return back()->with('error', 'Removing this line would drop the total below the amount already paid.');
        }

        $invoiceItem->delete();
        $invoice->recalculate();

        return redirect()->route('invoices.show', $invoice)->with('success', 'Line removed.');
    }
}