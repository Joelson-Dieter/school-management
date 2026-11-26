<?php

namespace App\Support;

use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FeeBilling
{
    /**
     * Kenyan school terms: Jan-Apr, May-Aug, Sep-Dec.
     *
     * @return array{0:int, 1:int} [term, year]
     */
    public static function defaultPeriod(): array
    {
        $month = now()->month;

        return [$month <= 4 ? 1 : ($month <= 8 ? 2 : 3), now()->year];
    }

    /**
     * Create an invoice for a learner from a fee structure (compulsory lines only).
     * Any credit the learner already has is applied straight away.
     */
    public static function createInvoice(Student $student, FeeStructure $structure, int $sequence): Invoice
    {
        $structure->loadMissing('items.feeItem');

        $invoice = Invoice::create([
            'number'           => Invoice::prefix($structure->year, $structure->term)
                                  . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'student_id'       => $student->id,
            'fee_structure_id' => $structure->id,
            'term'             => $structure->term,
            'year'             => $structure->year,
            'issue_date'       => today(),
            'due_date'         => $structure->due_date,
            'total'            => 0,
            'paid'             => 0,
            'status'           => 'open',
            'created_by'       => auth()->id(),
        ]);

        foreach ($structure->items->where('is_optional', false) as $line) {
            $invoice->items()->create([
                'fee_item_id' => $line->fee_item_id,
                'description' => $line->feeItem?->name ?? 'Fee',
                'amount'      => $line->amount,
                'type'        => 'fee',
            ]);
        }

        $invoice->recalculate();

        self::applyCredit($student->id);

        return $invoice->refresh();
    }

    /**
     * A learner's open invoices that still have a balance, oldest first.
     */
    public static function outstanding(int $studentId): Collection
    {
        return Invoice::where('student_id', $studentId)
            ->where('status', 'open')
            ->orderBy('year')->orderBy('term')->orderBy('id')
            ->get()
            ->filter(fn ($invoice) => $invoice->balance > 0)
            ->values();
    }

    public static function searchStudents(?string $search, int $limit = 12): Collection
    {
        return Student::with('section.schoolClass')
            ->where(function ($status) {
                // Active learners, plus anyone who has left but still owes fees
                $status->where('status', 'active')
                    ->orWhereIn('id', DB::table('invoices')
                        ->where('status', 'open')
                        ->whereColumn('paid', '<', 'total')
                        ->select('student_id'));
            })
            ->when($search, function ($query, $term) {
                $query->where(function ($w) use ($term) {
                    $w->where('first_name', 'like', "%{$term}%")
                      ->orWhere('last_name', 'like', "%{$term}%")
                      ->orWhere('admission_no', 'like', "%{$term}%")
                      ->orWhereRaw("concat(first_name, ' ', last_name) like ?", ["%{$term}%"]);
                });
            })
            ->orderBy('first_name')->orderBy('last_name')
            ->limit($limit)
            ->get();
    }

    /**
     * Outstanding balance per learner id.
     */
    public static function balances($studentIds): Collection
    {
        return Invoice::whereIn('student_id', $studentIds)
            ->where('status', 'open')
            ->get()
            ->groupBy('student_id')
            ->map(fn ($group) => round($group->sum('balance'), 2));
    }

    /**
     * Spread up to $cents of a payment over the learner's oldest unpaid invoices.
     *
     * @return int cents actually applied
     */
    public static function allocatePayment(Payment $payment, int $cents): int
    {
        if ($cents <= 0) {
            return 0;
        }

        $invoices = Invoice::where('student_id', $payment->student_id)
            ->where('status', 'open')
            ->orderBy('year')->orderBy('term')->orderBy('id')
            ->lockForUpdate()
            ->get();

        $applied = 0;

        foreach ($invoices as $invoice) {
            if ($cents <= 0) {
                break;
            }

            $due = Money::cents($invoice->total) - Money::cents($invoice->paid);

            if ($due <= 0) {
                continue;
            }

            $take = min($cents, $due);

            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'invoice_id' => $invoice->id,
                'amount'     => Money::fromCents($take),
            ]);

            $invoice->recalculate();

            $cents   -= $take;
            $applied += $take;
        }

        return $applied;
    }

    /**
     * Put any unapplied money (overpayments) towards invoices that now have a balance.
     *
     * @return int cents applied
     */
    public static function applyCredit(int $studentId): int
    {
        return DB::transaction(function () use ($studentId) {
            $applied = 0;

            $payments = Payment::withSum('allocations as allocated', 'amount')
                ->where('student_id', $studentId)
                ->where('status', 'valid')
                ->orderBy('paid_on')->orderBy('id')
                ->get();

            foreach ($payments as $payment) {
                $free = Money::cents($payment->amount) - Money::cents($payment->allocated ?? 0);

                if ($free > 0) {
                    $applied += self::allocatePayment($payment, $free);
                }
            }

            return $applied;
        });
    }
}