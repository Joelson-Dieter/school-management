<?php

namespace App\Support\Mpesa;

use App\Models\Invoice;
use App\Models\MpesaTransaction;
use App\Models\Payment;
use App\Models\StkRequest;
use App\Models\Student;
use App\Support\FeeBilling;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Support\Notify\Notifier;

class Ingest
{
    /** Admission number with dashes, spaces, slashes, dots and underscores removed */
    public const NORMALIZED_SQL = "UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(admission_no, '-', ''), ' ', ''), '/', ''), '.', ''), '_', ''))";

    public static function normalize(?string $ref): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $ref));
    }

    /**
     * Store a callback from Safaricom. Safe to call twice for the same transaction.
     *
     * @return array{0: ?MpesaTransaction, 1: bool, 2: ?string} [transaction, newly stored, error]
     */
    public static function record(array $p): array
    {
        $transId = strtoupper(trim((string) ($p['TransID'] ?? '')));
        $amount  = round((float) ($p['TransAmount'] ?? 0), 2);

        if ($transId === '' || strlen($transId) > 30 || $amount <= 0) {
            return [null, false, 'The callback has no transaction id or amount.'];
        }

        $existing = MpesaTransaction::where('trans_id', $transId)->first();

        if ($existing) {
            return [$existing, false, null];
        }

        $cut = fn ($value, int $length) => $value === null || $value === '' ? null : mb_substr((string) $value, 0, $length);

        try {
            $transaction = MpesaTransaction::create([
                'trans_id'    => $transId,
                'trans_type'  => $cut($p['TransactionType'] ?? null, 30),
                'trans_time'  => self::time($p['TransTime'] ?? null),
                'amount'      => $amount,
                'shortcode'   => $cut($p['BusinessShortCode'] ?? null, 20),
                'bill_ref'    => $cut($p['BillRefNumber'] ?? null, 100),
                'invoice_ref' => $cut($p['InvoiceNumber'] ?? null, 50),
                'org_balance' => $cut($p['OrgAccountBalance'] ?? null, 30),
                'msisdn'      => $cut($p['MSISDN'] ?? null, 100),
                'first_name'  => $cut($p['FirstName'] ?? null, 60),
                'middle_name' => $cut($p['MiddleName'] ?? null, 60),
                'last_name'   => $cut($p['LastName'] ?? null, 60),
                'status'      => 'unmatched',
                'note'        => 'Waiting to be matched to a learner.',
                'payload'     => array_slice($p, 0, 30, true),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Safaricom retried while the first copy was still being saved
            return [MpesaTransaction::where('trans_id', $transId)->first(), false, null];
        }

        return [$transaction, true, null];
    }

    /**
     * Try to match a stored transaction to a learner and record the payment.
     * A problem here never loses the money: the transaction just stays in the inbox.
     */
    public static function process(MpesaTransaction $transaction): MpesaTransaction
    {
        if ($transaction->status === 'matched') {
            return $transaction;
        }

        [$student, $method, $reason] = self::resolve((string) $transaction->bill_ref);

        if (! $student) {
            $transaction->update(['status' => 'unmatched', 'note' => $reason]);

            return $transaction->refresh();
        }

        try {
            self::apply($transaction, $student, $method);
        } catch (\Throwable $e) {
            report($e);

            $transaction->update([
                'status' => 'unmatched',
                'note'   => 'Could not be applied automatically: ' . Str::limit($e->getMessage(), 160),
            ]);
        }

        return $transaction->refresh();
    }

    /**
     * Find the learner an account number belongs to.
     *
     * @return array{0: ?Student, 1: ?string, 2: ?string} [learner, how it matched, reason when not found]
     */
    public static function resolve(string $ref): array
    {
        $norm = self::normalize($ref);

        if ($norm === '') {
            return [null, null, 'No account number was entered with this payment.'];
        }

        $matches = Student::whereRaw(self::NORMALIZED_SQL . ' = ?', [$norm])->get();
        $active  = $matches->where('status', 'active');

        if ($active->count() === 1) {
            return [$active->first(), 'admission_no', null];
        }

        if ($matches->count() === 1) {
            return [$matches->first(), 'admission_no', null];
        }

        if ($matches->count() > 1) {
            return [null, null, "More than one learner has the admission number \"{$ref}\"."];
        }

        $invoice = Invoice::with('student')
            ->whereRaw("UPPER(REPLACE(REPLACE(number, '-', ''), ' ', '')) = ?", [$norm])
            ->first();

        if ($invoice?->student) {
            return [$invoice->student, 'invoice_no', null];
        }

        // The short reference used on a payment prompt when the admission number is too long
        $prompt = StkRequest::with('student')->where('account_ref', $norm)->latest('id')->first();

        if ($prompt?->student) {
            return [$prompt->student, 'stk_ref', null];
        }

        return [null, null, "No learner has the admission number \"{$ref}\"."];
    }

    /**
     * Record the payment for a learner and apply it to their invoices.
     */
    public static function apply(
        MpesaTransaction $transaction,
        Student $student,
        string $method,
        ?int $userId = null,
        ?string $payerName = null
    ): Payment {
        return DB::transaction(function () use ($transaction, $student, $method, $userId, $payerName) {
            $tx = MpesaTransaction::lockForUpdate()->findOrFail($transaction->id);

            if ($tx->status === 'matched' && $tx->payment_id) {
                return Payment::findOrFail($tx->payment_id);
            }

            $manual = $method === 'manual';

            // The bursar may already have typed this code in by hand
            $existing = Payment::where('method', 'mpesa')
                ->where('status', 'valid')
                ->whereRaw('upper(reference) = ?', [$tx->trans_id])
                ->first();

            if ($existing) {
                $tx->update([
                    'status'       => 'matched',
                    'student_id'   => $existing->student_id,
                    'payment_id'   => $existing->id,
                    'match_method' => 'already_recorded',
                    'note'         => "Already recorded by hand as receipt {$existing->receipt_number}.",
                    'resolved_by'  => $manual ? $userId : null,
                    'resolved_at'  => $manual ? now() : null,
                ]);

                return $existing;
            }

            $name = $payerName ?: $tx->payer_name;

            $payment = Payment::create([
                'student_id'  => $student->id,
                'amount'      => $tx->amount,
                'method'      => 'mpesa',
                'reference'   => $tx->trans_id,
                'payer_name'  => $name !== null && $name !== '' ? mb_substr($name, 0, 100) : null,
                'payer_phone' => $tx->msisdn && strlen($tx->msisdn) <= 20 ? $tx->msisdn : null,
                'paid_on'     => $tx->trans_time->toDateString(),
                'notes'       => mb_substr(
                    'M-Pesa Paybill ' . ($tx->shortcode ?: config('mpesa.shortcode'))
                    . ', account "' . $tx->bill_ref . '"'
                    . match (true) {
                        $manual            => ', matched by the bursar',
                        $method === 'stk'  => ', paid from the parent portal',
                        default            => ', received automatically',
                    },
                    0,
                    500
                ),
                'status'      => 'valid',
                'received_by' => $userId,
            ]);

            $payment->update([
                'receipt_number' => 'RCT-' . $tx->trans_time->format('Y') . '-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
            ]);

            $total   = Money::cents($tx->amount);
            $applied = FeeBilling::allocatePayment($payment, $total);
            $left    = $total - $applied;

            $tx->update([
                'status'       => 'matched',
                'student_id'   => $student->id,
                'payment_id'   => $payment->id,
                'match_method' => $method,
                'note'         => $left > 0
                    ? Money::format($left / 100) . ' is not yet applied. It is kept as credit and used on the next invoice.'
                    : null,
                'resolved_by'  => $manual ? $userId : null,
                'resolved_at'  => $manual ? now() : null,
            ]);

            // If a parent is waiting on a payment prompt for this amount, finish it
            try {
                StkRequest::settle($student->id, $total, $payment->id, $tx->trans_id);
            } catch (\Throwable $e) {
                report($e);
            }

            // Tell the parent once the payment is safely saved
            DB::afterCommit(function () use ($payment) {
                try {
                    Notifier::paymentReceived($payment);
                } catch (\Throwable $e) {
                    report($e);
                }
            });
            return $payment;
        });
    }

    /* ---------------------------------------------------------------- */

    /**
     * Safaricom sends East Africa Time as YYYYMMDDHHmmss.
     */
    private static function time(?string $value): Carbon
    {
        try {
            return Carbon::createFromFormat('YmdHis', (string) $value, 'Africa/Nairobi')
                ->setTimezone(config('app.timezone'));
        } catch (\Throwable) {
            return now();
        }
    }
}