<?php

namespace App\Support\Mpesa;

use App\Models\Payment;
use App\Models\StkRequest;
use App\Models\Student;
use App\Models\User;
use App\Support\FeeBilling;
use App\Support\Money;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class Stk
{
    /**
     * Turn a phone number in any common Kenyan format into 2547XXXXXXXX or 2541XXXXXXXX.
     */
    public static function normalizePhone(?string $raw): ?string
    {
        $d = preg_replace('/\D/', '', (string) $raw);

        if (strlen($d) === 10 && $d[0] === '0') {
            $d = '254' . substr($d, 1);
        } elseif (strlen($d) === 9 && in_array($d[0], ['7', '1'], true)) {
            $d = '254' . $d;
        }

        return preg_match('/^254[17]\d{8}$/', $d) ? $d : null;
    }

    /**
     * What appears as the "account number" on the parent's phone. Safaricom allows
     * about 12 characters, so a long admission number is replaced by a short reference
     * that we can still match back to the learner.
     */
    public static function accountRef(Student $student, int $requestId): string
    {
        $norm = Ingest::normalize($student->admission_no);

        return ($norm !== '' && strlen($norm) <= 12)
            ? $norm
            : 'P' . str_pad((string) $requestId, 7, '0', STR_PAD_LEFT);
    }

    /**
     * Send a payment prompt to the parent's phone.
     *
     * @throws RuntimeException with a message that is safe to show to the parent
     */
    public static function initiate(Student $student, User $user, string $phone, int $amount): StkRequest
    {
        $request = StkRequest::create([
            'student_id' => $student->id,
            'user_id'    => $user->id,
            'phone'      => $phone,
            'amount'     => $amount,
            'status'     => 'pending',
        ]);

        $request->update(['account_ref' => self::accountRef($student, $request->id)]);

        try {
            $result = Daraja::stkPush($phone, $amount, $request->account_ref);
        } catch (Throwable $e) {
            $request->update(['status' => 'failed', 'result_desc' => 'Could not reach Safaricom.']);
            report($e);

            throw new RuntimeException('We could not reach M-Pesa right now. Please try again in a minute.');
        }

        $body = $result['body'] ?? [];

        if (! $result['ok'] || (string) ($body['ResponseCode'] ?? '') !== '0') {
            $detail = (string) ($body['errorMessage'] ?? $body['ResponseDescription'] ?? 'M-Pesa did not accept the request.');

            $request->update(['status' => 'failed', 'result_desc' => Str::limit($detail, 250, '')]);

            throw new RuntimeException('We could not send the payment request to your phone. Please check the number and try again.');
        }

        $request->update([
            'merchant_request_id' => $body['MerchantRequestID'] ?? null,
            'checkout_request_id' => $body['CheckoutRequestID'] ?? null,
        ]);

        return $request->refresh();
    }

    /**
     * Safaricom reports the outcome of a prompt.
     *
     * @param  array $cb the "stkCallback" part of the body
     * @return array{0: string, 1: ?string, 2: ?string} [log outcome, detail, transaction code]
     */
    public static function handleCallback(array $cb): array
    {
        $checkoutId = (string) ($cb['CheckoutRequestID'] ?? '');
        $code       = (int) ($cb['ResultCode'] ?? -1);
        $desc       = (string) ($cb['ResultDesc'] ?? '');

        $request = StkRequest::with(['student', 'user'])->where('checkout_request_id', $checkoutId)->first();

        // The prompt did not end in a payment
        if ($code !== 0) {
            if ($request && $request->status !== 'paid') {
                $request->update([
                    'status'      => self::statusFor($code),
                    'result_code' => $code,
                    'result_desc' => Str::limit($desc, 250, ''),
                    'callback_at' => now(),
                ]);
            }

            return ['accepted', "Prompt ended ({$code}): " . Str::limit($desc, 150, ''), null];
        }

        // The prompt succeeded: store the money first, whatever else happens
        $meta = collect($cb['CallbackMetadata']['Item'] ?? [])
            ->mapWithKeys(fn ($item) => [($item['Name'] ?? '') => ($item['Value'] ?? null)]);

        $receipt = strtoupper(trim((string) $meta->get('MpesaReceiptNumber')));

        [$tx, , $error] = Ingest::record([
            'TransactionType'   => 'CustomerPayBillOnline',
            'TransID'           => $receipt,
            'TransTime'         => (string) $meta->get('TransactionDate'),
            'TransAmount'       => (float) $meta->get('Amount'),
            'BusinessShortCode' => Daraja::stkShortcode(),
            'BillRefNumber'     => $request?->account_ref,
            'MSISDN'            => (string) $meta->get('PhoneNumber'),
        ]);

        if (! $tx) {
            return ['error', $error, $receipt ?: null];
        }

        if ($tx->status !== 'matched') {
            if ($request) {
                try {
                    Ingest::apply($tx, $request->student, 'stk', null, $request->user?->name);
                } catch (Throwable $e) {
                    report($e);

                    $tx->update([
                        'status' => 'unmatched',
                        'note'   => 'Could not be applied automatically: ' . Str::limit($e->getMessage(), 160),
                    ]);
                }
            } else {
                // A prompt we have no record of: try the normal matching, else it waits in the inbox
                $tx = Ingest::process($tx);
            }
        }

        $tx->refresh();

        if ($request) {
            $request->update([
                'status'               => 'paid',
                'result_code'          => 0,
                'result_desc'          => 'Payment received.',
                'mpesa_receipt'        => $receipt,
                'mpesa_transaction_id' => $tx->id,
                'payment_id'           => $tx->payment_id,
                'callback_at'          => now(),
            ]);
        }

        return [
            $tx->status === 'matched' ? 'accepted' : 'unmatched',
            $tx->status === 'matched' ? 'Prompt paid and recorded.' : $tx->note,
            $receipt,
        ];
    }

    /**
     * Bring a waiting request up to date. If Safaricom's callback has not arrived,
     * ask Safaricom what happened (at most every 15 seconds).
     */
    public static function refresh(StkRequest $request): StkRequest
    {
        if (! in_array($request->status, ['pending', 'confirming'], true)) {
            return $request;
        }

        $age = now()->timestamp - $request->created_at->timestamp;

        $due = $request->checkout_request_id
            && $age >= 20
            && (! $request->last_queried_at || now()->timestamp - $request->last_queried_at->timestamp >= 15);

        if ($due) {
            $request->update(['last_queried_at' => now()]);

            try {
                $body = Daraja::stkQuery($request->checkout_request_id)['body'] ?? [];
                $raw  = $body['ResultCode'] ?? null;

                if ($raw !== null && $raw !== '') {
                    $code = (int) $raw;

                    if ($code === 0) {
                        // Paid, but the receipt number only arrives with the callback
                        $request->update(['status' => 'confirming']);
                    } else {
                        $request->update([
                            'status'      => self::statusFor($code),
                            'result_code' => $code,
                            'result_desc' => Str::limit((string) ($body['ResultDesc'] ?? ''), 250, ''),
                        ]);
                    }
                }
            } catch (Throwable) {
                // The next poll will try again
            }
        }

        if ($request->status === 'pending' && $age > 150) {
            $request->update(['status' => 'timeout', 'result_desc' => 'No response from the phone.']);
        }

        return $request->refresh();
    }

    /**
     * What the parent's screen shows.
     */
    public static function view(StkRequest $request): array
    {
        $request->loadMissing('payment');

        $base = [
            'status'  => $request->status,
            'final'   => $request->isFinal(),
            'amount'  => number_format($request->amount),
            'receipt' => $request->payment?->receipt_number ?: $request->mpesa_receipt,
            'balance' => null,
        ];

        return match ($request->status) {
            'paid' => $base + [
                'tone'    => 'ok',
                'title'   => 'Payment received',
                'message' => 'Thank you. KES ' . number_format($request->amount) . ' has been added to the account.',
                'balance' => Money::format(round(FeeBilling::outstanding($request->student_id)->sum('balance'), 2)),
            ],
            'confirming' => $base + [
                'tone'    => 'wait',
                'title'   => 'Confirming your payment',
                'message' => 'M-Pesa has taken the payment. We are waiting for the confirmation, which takes a moment.',
            ],
            'pending' => $base + [
                'tone'    => 'wait',
                'title'   => 'Check your phone',
                'message' => 'Enter your M-Pesa PIN on the prompt to pay KES ' . number_format($request->amount) . '.',
            ],
            'timeout' => $base + [
                'tone'    => 'bad',
                'title'   => 'No response from your phone',
                'message' => 'We did not get an answer to the prompt. If M-Pesa did charge you, the payment will still be recorded automatically. Otherwise nothing was taken, and you can try again.',
            ],
            default => $base + [
                'tone'    => 'bad',
                'title'   => $request->status === 'cancelled' ? 'Payment cancelled' : 'Payment not completed',
                'message' => self::friendly($request->result_code),
            ],
        };
    }

    public static function friendly(?int $code): string
    {
        return match ($code) {
            1       => 'Your M-Pesa balance was not enough to complete this payment. Nothing was taken.',
            1032    => 'The request was cancelled on the phone. Nothing was taken.',
            1037    => 'The prompt timed out before a PIN was entered. Nothing was taken.',
            2001    => 'The wrong PIN was entered. Nothing was taken.',
            1001    => 'Another M-Pesa transaction was in progress on that number. Wait a minute and try again.',
            default => 'The payment did not go through. If money left your phone, it will still be recorded automatically.',
        };
    }

    private static function statusFor(int $code): string
    {
        return match ($code) {
            1032    => 'cancelled',
            1037    => 'timeout',
            default => 'failed',
        };
    }
}