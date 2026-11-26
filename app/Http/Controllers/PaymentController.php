<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Student;
use App\Support\FeeBilling;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Support\Notify\Notifier;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Payment::with(['student.section.schoolClass', 'allocations.invoice'])
            ->when($request->method, fn ($q, $m) => $q->where('method', $m))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->from, fn ($q, $d) => $q->whereDate('paid_on', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('paid_on', '<=', $d))
            ->when($request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('receipt_number', 'like', "%{$search}%")
                      ->orWhere('reference', 'like', "%{$search}%")
                      ->orWhereHas('student', function ($s) use ($search) {
                          $s->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('admission_no', 'like', "%{$search}%");
                      });
                });
            });

        $valid = (clone $query)->where('status', 'valid');

        $stats = [
            'collected' => (float) (clone $valid)->sum('amount'),
            'receipts'  => (clone $valid)->count(),
            'mpesa'     => (float) (clone $valid)->where('method', 'mpesa')->sum('amount'),
            'voided'    => (clone $query)->where('status', 'void')->count(),
        ];

        return view('fees.payments.index', [
            'payments' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'stats'    => $stats,
        ]);
    }

    public function create(Request $request): View
    {
        $student = $request->filled('student_id')
            ? Student::with('section.schoolClass')->find($request->input('student_id'))
            : null;

        $search   = trim((string) $request->input('q', ''));
        $students = collect();
        $balances = collect();
        $invoices = collect();

        if ($student) {
            $invoices = FeeBilling::outstanding($student->id);
        } else {
            $students = FeeBilling::searchStudents($search);
            $balances = FeeBilling::balances($students->pluck('id'));
        }

        return view('fees.payments.create', [
            'student'  => $student,
            'students' => $students,
            'balances' => $balances,
            'search'   => $search,
            'invoices' => $invoices,
            'owed'     => round($invoices->sum('balance'), 2),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id'  => ['required', 'exists:students,id'],
            'invoice_id'  => ['nullable', 'integer'],
            'amount'      => ['required', 'numeric', 'min:0.01', 'max:100000000'],
            'method'      => ['required', Rule::in(array_keys(Payment::METHODS))],
            'reference'   => ['nullable', 'string', 'max:50'],
            'payer_name'  => ['nullable', 'string', 'max:100'],
            'payer_phone' => ['nullable', 'string', 'max:20'],
            'paid_on'     => ['required', 'date', 'before_or_equal:today'],
            'notes'       => ['nullable', 'string', 'max:500'],
        ]);

        $method    = $data['method'];
        $reference = isset($data['reference']) ? strtoupper(trim($data['reference'])) : null;
        $reference = $reference === '' ? null : $reference;

        if (in_array($method, Payment::NEEDS_REFERENCE, true) && $reference === null) {
            throw ValidationException::withMessages([
                'reference' => 'Enter the ' . ($method === 'mpesa' ? 'M-Pesa transaction code' : 'reference number') . ' for this payment.',
            ]);
        }

        if ($method === 'mpesa' && ! preg_match('/^[A-Z0-9]{10}$/', (string) $reference)) {
            throw ValidationException::withMessages([
                'reference' => 'An M-Pesa transaction code has 10 letters and digits, for example QGH7K2L9MN.',
            ]);
        }

        if ($reference !== null) {
            $duplicate = Payment::with('student')
                ->where('status', 'valid')
                ->where('method', $method)
                ->whereRaw('upper(reference) = ?', [$reference])
                ->first();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'reference' => "This reference was already recorded on receipt {$duplicate->receipt_number} for "
                        . ($duplicate->student?->full_name ?? 'another learner') . '.',
                ]);
            }
        }

        $payment = DB::transaction(function () use ($data, $method, $reference) {
            $invoices = Invoice::where('student_id', $data['student_id'])
                ->where('status', 'open')
                ->when(! empty($data['invoice_id']), fn ($q) => $q->where('id', $data['invoice_id']))
                ->orderBy('year')->orderBy('term')->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->filter(fn ($invoice) => $invoice->balance > 0)
                ->values();

            if ($invoices->isEmpty()) {
                throw ValidationException::withMessages([
                    'amount' => 'This learner has no outstanding balance to pay against.',
                ]);
            }

            $remaining = Money::cents($data['amount']);
            $owed      = $invoices->sum(fn ($i) => Money::cents($i->total) - Money::cents($i->paid));

            if ($remaining > $owed) {
                throw ValidationException::withMessages([
                    'amount' => 'That is more than the outstanding balance of ' . Money::format($owed / 100)
                        . '. Enter the exact amount owed or less.',
                ]);
            }

            $payment = Payment::create([
                'student_id'  => $data['student_id'],
                'amount'      => $data['amount'],
                'method'      => $method,
                'reference'   => $reference,
                'payer_name'  => $data['payer_name'] ?? null,
                'payer_phone' => $data['payer_phone'] ?? null,
                'paid_on'     => $data['paid_on'],
                'notes'       => $data['notes'] ?? null,
                'status'      => 'valid',
                'received_by' => auth()->id(),
            ]);

            $payment->update([
                'receipt_number' => 'RCT-' . Carbon::parse($data['paid_on'])->format('Y')
                    . '-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
            ]);

            // Oldest invoice first
            foreach ($invoices as $invoice) {
                if ($remaining <= 0) {
                    break;
                }

                $take = min($remaining, Money::cents($invoice->total) - Money::cents($invoice->paid));

                if ($take > 0) {
                    PaymentAllocation::create([
                        'payment_id' => $payment->id,
                        'invoice_id' => $invoice->id,
                        'amount'     => Money::fromCents($take),
                    ]);

                    $invoice->recalculate();
                    $remaining -= $take;
                }
            }

            return $payment;
        });
        try {
            Notifier::paymentReceived($payment, ['created_by' => auth()->id()]);
        } catch (\Throwable $e) {
            report($e);
        }
        return redirect()->route('payments.show', $payment)
            ->with('success', "Payment recorded. Receipt {$payment->receipt_number} is ready to print.");
    }

    public function show(Payment $payment): View
    {
        $payment->load(['student.section.schoolClass', 'allocations.invoice', 'receiver', 'voider']);

        return view('fees.payments.show', [
            'payment' => $payment,
            'balance' => round(FeeBilling::outstanding($payment->student_id)->sum('balance'), 2),
        ]);
    }

    public function void(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate([
            'void_reason' => ['required', 'string', 'max:255'],
        ], [
            'void_reason.required' => 'Give a reason for voiding this payment.',
        ]);

        if ($payment->isVoid()) {
            return back()->with('error', 'This payment is already void.');
        }

        DB::transaction(function () use ($payment, $data) {
            $payment->update([
                'status'      => 'void',
                'void_reason' => $data['void_reason'],
                'voided_at'   => now(),
                'voided_by'   => auth()->id(),
            ]);

            foreach ($payment->allocations()->with('invoice')->get() as $allocation) {
                $allocation->invoice?->recalculate();
            }
        });

        return redirect()->route('payments.show', $payment)
            ->with('success', 'Payment voided. The invoice balances have been restored.');
    }
}