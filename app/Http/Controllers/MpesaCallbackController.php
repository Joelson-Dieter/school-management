<?php

namespace App\Http\Controllers;

use App\Models\MpesaCallbackLog;
use App\Support\Mpesa\Ingest;
use App\Support\Mpesa\Stk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MpesaCallbackController extends Controller
{
    /**
     * Safaricom asks: should this payment be accepted?
     * Only called when external validation is enabled on the Paybill.
     */
    public function validation(Request $request, string $token): JsonResponse
    {
        if ($denied = $this->deny($request, $token, 'validation')) {
            return $denied;
        }

        $payload = $this->payload($request);

        if (! config('mpesa.validate')) {
            $this->log($request, 'validation', 'accepted', 'Validation is switched off here, so every payment is accepted.', $payload);

            return $this->ok();
        }

        [$student, , $reason] = Ingest::resolve((string) ($payload['BillRefNumber'] ?? ''));

        if (! $student) {
            $this->log($request, 'validation', 'rejected', $reason, $payload);

            return response()->json(['ResultCode' => 'C2B00012', 'ResultDesc' => 'Invalid Account Number']);
        }

        $this->log($request, 'validation', 'accepted', 'Account belongs to ' . $student->full_name . '.', $payload);

        return $this->ok();
    }

    /**
     * Safaricom says: this payment has been completed.
     */
    public function confirmation(Request $request, string $token): JsonResponse
    {
        if ($denied = $this->deny($request, $token, 'confirmation')) {
            return $denied;
        }

        $payload = $this->payload($request);

        [$transaction, $created, $error] = Ingest::record($payload);

        if (! $transaction) {
            $this->log($request, 'confirmation', 'error', $error, $payload);

            return response()->json(['ResultCode' => '1', 'ResultDesc' => $error], 422);
        }

        if (! $created) {
            $this->log($request, 'confirmation', 'duplicate', 'Already received. Nothing changed.', $payload, $transaction->trans_id);

            return $this->ok();
        }

        try {
            $transaction = Ingest::process($transaction);
        } catch (\Throwable $e) {
            report($e);
        }

        $this->log(
            $request,
            'confirmation',
            $transaction->status === 'matched' ? 'accepted' : 'unmatched',
            $transaction->status === 'matched' ? 'Matched and recorded.' : $transaction->note,
            $payload,
            $transaction->trans_id
        );

        // Always acknowledge once the payment is stored, so Safaricom does not keep retrying
        return $this->ok();
    }

    /**
     * Safaricom reports the result of a payment prompt sent to a parent's phone.
     */
    public function express(Request $request, string $token): JsonResponse
    {
        if ($denied = $this->deny($request, $token, 'express')) {
            return $denied;
        }

        $payload  = $this->payload($request);
        $callback = $payload['Body']['stkCallback'] ?? null;

        if (! is_array($callback) || empty($callback['CheckoutRequestID'])) {
            $this->log($request, 'express', 'error', 'The callback has no stkCallback section.', $payload);

            return response()->json(['ResultCode' => '1', 'ResultDesc' => 'Malformed callback'], 422);
        }

        try {
            [$outcome, $detail, $transId] = Stk::handleCallback($callback);
        } catch (\Throwable $e) {
            report($e);

            [$outcome, $detail, $transId] = ['error', 'Could not be processed: ' . Str::limit($e->getMessage(), 150, ''), null];
        }

        $this->log($request, 'express', $outcome, $detail, $payload, $transId);

        return $this->ok();
    }

    /* ---------------------------------------------------------------- */

    private function deny(Request $request, string $token, string $type): ?JsonResponse
    {
        $expected = (string) config('mpesa.callback_token');

        if (! config('mpesa.enabled') || strlen($expected) < 24) {
            $this->log($request, $type, 'forbidden', 'Automatic payments are switched off, or no callback secret is set.');

            return response()->json(['message' => 'Service unavailable'], 503);
        }

        if (! hash_equals($expected, $token)) {
            $this->log($request, $type, 'forbidden', 'Wrong secret in the address.');

            return response()->json(['message' => 'Forbidden'], 403);
        }

        $allowed = config('mpesa.allowed_ips');

        if ($allowed && ! in_array($request->ip(), $allowed, true)) {
            $this->log($request, $type, 'forbidden', 'The caller\'s IP address is not on the allowed list.');

            return response()->json(['message' => 'Forbidden'], 403);
        }

        return null;
    }

    private function payload(Request $request): array
    {
        return $request->json()->all() ?: $request->all();
    }

    private function ok(): JsonResponse
    {
        return response()->json(['ResultCode' => '0', 'ResultDesc' => 'Accepted']);
    }

    private function log(Request $request, string $type, string $outcome, ?string $detail, ?array $payload = null, ?string $transId = null): void
    {
        try {
            MpesaCallbackLog::create([
                'type'     => $type,
                'ip'       => $request->ip(),
                'outcome'  => $outcome,
                'detail'   => $detail ? Str::limit($detail, 250, '') : null,
                'trans_id' => $transId ?: (isset($payload['TransID']) ? Str::limit((string) $payload['TransID'], 30, '') : null),
                'payload'  => $payload ? Str::limit((string) json_encode($payload), 4000, '') : null,
            ]);

            if (random_int(1, 50) === 1) {
                MpesaCallbackLog::where('created_at', '<', now()->subDays(60))->delete();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}