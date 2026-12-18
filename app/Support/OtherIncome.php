<?php

namespace App\Support;

use App\Models\CapitationRate;
use App\Models\Expense;
use App\Models\Income;
use App\Models\IncomeReceipt;
use App\Models\MpesaTransaction;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OtherIncome
{
    /** kind => label (the kind decides what the form asks for) */
    public const KINDS = [
        'capitation' => 'Government capitation',
        'grant'      => 'Grant',
        'donation'   => 'Donation',
        'hire'       => 'Hire of facilities',
        'sales'      => 'Sales and projects',
        'other'      => 'Other',
    ];

    public static function number(Income $income): string
    {
        return 'INC-' . $income->income_date->year . '-' . str_pad((string) $income->id, 5, '0', STR_PAD_LEFT);
    }

    public static function receiptNumber(IncomeReceipt $receipt): string
    {
        return 'RCV-' . $receipt->received_on->year . '-' . str_pad((string) $receipt->id, 5, '0', STR_PAD_LEFT);
    }

    /* ================================================================
     |  Receiving money
     * ================================================================ */

    /**
     * Work out whether an income is expected, part received or received.
     */
    public static function sync(Income $income): Income
    {
        if ($income->in_kind || $income->status === 'cancelled') {
            return $income;
        }

        $paid   = (float) $income->receipts()->where('status', 'valid')->sum('amount');
        $status = $paid <= 0 ? 'expected' : ($paid + 0.004 >= (float) $income->amount ? 'received' : 'partial');

        if ($income->status !== $status) {
            $income->update(['status' => $status]);
        }

        return $income;
    }

    /**
     * Record money received against an income. Checks are done by the caller.
     */
    public static function receive(Income $income, array $d, int $userId): IncomeReceipt
    {
        $reference = isset($d['reference']) && trim((string) $d['reference']) !== '' ? strtoupper(trim((string) $d['reference'])) : null;

        return DB::transaction(function () use ($income, $d, $userId, $reference) {
            $tx = null;

            if (! empty($d['mpesa_transaction_id'])) {
                $tx = MpesaTransaction::lockForUpdate()->find($d['mpesa_transaction_id']);
            } elseif (($d['method'] ?? null) === 'mpesa' && $reference) {
                $tx = MpesaTransaction::lockForUpdate()->whereRaw('upper(trans_id) = ?', [$reference])->first();
            }

            $receipt = IncomeReceipt::create([
                'income_id'            => $income->id,
                'amount'               => round((float) $d['amount'], 2),
                'received_on'          => $d['received_on'],
                'method'               => $d['method'],
                'reference'            => $reference,
                'note'                 => filled($d['note'] ?? null) ? trim((string) $d['note']) : null,
                'status'               => 'valid',
                'received_by'          => $userId,
                'mpesa_transaction_id' => $tx?->id,
            ]);

            $receipt->update(['number' => self::receiptNumber($receipt)]);

            self::sync($income->refresh());

            // The M-Pesa payment is now accounted for, so it must not also be credited to a learner
            if ($tx && $tx->status === 'unmatched') {
                $tx->update([
                    'status' => 'ignored', 'note' => "Recorded as other income, receipt {$receipt->number}.",
                    'resolved_by' => $userId, 'resolved_at' => now(),
                ]);
            }

            return $receipt;
        });
    }

    /**
     * The same M-Pesa, bank or cheque reference is never recorded twice, in other income or in fees.
     */
    public static function checkReference(?string $method, ?string $reference, ?int $mpesaTxId = null): void
    {
        if (! $reference || ! in_array($method, Finance::NEEDS_REFERENCE, true)) {
            return;
        }

        $ref = strtoupper(trim($reference));

        $used = IncomeReceipt::where('status', 'valid')->where('method', $method)->whereRaw('upper(reference) = ?', [$ref])->first();

        if ($used) {
            throw ValidationException::withMessages(['reference' => "That reference was already used for receipt {$used->number}."]);
        }

        if ($method === 'mpesa') {
            $fee = Payment::where('status', 'valid')->where('method', 'mpesa')->whereRaw('upper(reference) = ?', [$ref])->first();

            if ($fee) {
                throw ValidationException::withMessages(['reference' => "That M-Pesa code is already a fee receipt ({$fee->receipt_number})."]);
            }

            $tx = MpesaTransaction::whereRaw('upper(trans_id) = ?', [$ref])->first();

            if ($tx && (int) $tx->id !== (int) $mpesaTxId && $tx->status === 'matched') {
                throw ValidationException::withMessages(['reference' => 'That M-Pesa payment has already been matched to a learner.']);
            }
        }
    }

    /* ================================================================
     |  Restricted funds
     * ================================================================ */

    /**
     * Cash received for a restricted income, less what has been spent from it.
     */
    public static function fundBalance(Income $income, ?int $ignoreExpense = null): float
    {
        $spent = (float) Expense::where('income_id', $income->id)->whereIn('status', ['approved', 'paid'])
            ->when($ignoreExpense, fn ($q, $id) => $q->where('id', '!=', $id))->sum('amount');

        return round($income->receivedTotal() - $spent, 2);
    }

    /* ================================================================
     |  Hire bookings
     * ================================================================ */

    /**
     * Existing bookings of the same facility that overlap these dates.
     */
    public static function conflicts(string $facility, $from, $to = null, ?int $ignore = null): Collection
    {
        $from = \Carbon\Carbon::parse($from)->toDateString();
        $to   = $to ? \Carbon\Carbon::parse($to)->toDateString() : $from;

        return Income::with('payer')
            ->whereHas('source', fn ($q) => $q->where('kind', 'hire'))
            ->whereNotNull('hire_from')
            ->where('status', '!=', 'cancelled')
            ->whereRaw('lower(facility) = ?', [mb_strtolower(trim($facility))])
            ->whereDate('hire_from', '<=', $to)
            ->whereRaw('coalesce(hire_to, hire_from) >= ?', [$from])
            ->when($ignore, fn ($q, $id) => $q->where('id', '!=', $id))
            ->get();
    }

    public static function upcomingHires(int $limit = 6): Collection
    {
        return Income::with('payer')
            ->whereHas('source', fn ($q) => $q->where('kind', 'hire'))
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('hire_from')
            ->whereRaw('coalesce(hire_to, hire_from) >= ?', [today()->toDateString()])
            ->orderBy('hire_from')->limit($limit)->get();
    }

    /* ================================================================
     |  Capitation
     * ================================================================ */

    /**
     * What a term's capitation should be, and what has actually been booked and received.
     */
    public static function capitation(int $term, int $year): array
    {
        $rate     = CapitationRate::where(['year' => $year, 'term' => $term])->first();
        $learners = $rate && $rate->learners ? (int) $rate->learners : Student::where('status', 'active')->count();
        $expected = $rate ? round($learners * (float) $rate->rate, 2) : 0.0;

        $forTerm = fn ($q) => $q->where('term', $term)->where('year', $year)->whereHas('source', fn ($s) => $s->where('kind', 'capitation'));

        return [
            'rate'      => $rate,
            'learners'  => $learners,
            'expected'  => $expected,
            'booked'    => round((float) Income::where('status', '!=', 'cancelled')->where($forTerm)->sum('amount'), 2),
            'received'  => round((float) IncomeReceipt::where('status', 'valid')->whereHas('income', $forTerm)->sum('amount'), 2),
        ];
    }

    /* ================================================================
     |  Numbers for the pages
     * ================================================================ */

    /** Money still expected on open incomes, with the part that is past its due date */
    public static function dueSummary(): array
    {
        $open = Income::whereIn('status', ['expected', 'partial'])->where('in_kind', false)
            ->withSum(['receipts as received' => fn ($q) => $q->where('status', 'valid')], 'amount')->get();

        $left = fn ($i) => max(0.0, (float) $i->amount - (float) ($i->received ?? 0));
        $late = $open->filter(fn ($i) => $i->due_date && $i->due_date->lt(today()));

        return [
            'outstanding'  => round($open->sum($left), 2),
            'count'        => $late->count(),
            'amount'       => round($late->sum($left), 2),
        ];
    }

    public static function stats(int $term, int $year): array
    {
        [$from, $to] = ReportCard::termDates($term, $year);

        $due = self::dueSummary();

        return [
            'received'       => round((float) IncomeReceipt::where('status', 'valid')->whereBetween('received_on', [$from->toDateString(), $to->toDateString()])->sum('amount'), 2),
            'in_kind'        => round((float) Income::where('in_kind', true)->where('status', '!=', 'cancelled')->whereBetween('income_date', [$from->toDateString(), $to->toDateString()])->sum('amount'), 2),
            'outstanding'    => $due['outstanding'],
            'overdue_count'  => $due['count'],
            'overdue_amount' => $due['amount'],
        ];
    }
}