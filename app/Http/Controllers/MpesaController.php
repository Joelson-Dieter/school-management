<?php

namespace App\Http\Controllers;

use App\Models\MpesaCallbackLog;
use App\Models\MpesaTransaction;
use App\Models\StkRequest;
use App\Models\Student;
use App\Support\FeeBilling;
use App\Support\Mpesa\Daraja;
use App\Support\Mpesa\Ingest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class MpesaController extends Controller
{
    /* ================================================================
     |  Setup (administrators)
     * ================================================================ */

    public function settings(): View
    {
        return view('mpesa.settings', [
            'checks'       => Daraja::checks(),
            'urls'         => Daraja::urls(),
            'env'          => config('mpesa.env'),
            'sandbox'      => config('mpesa.env') !== 'production',
            'shortcode'    => config('mpesa.shortcode'),
            'responseType' => config('mpesa.response_type'),
            'validate'     => (bool) config('mpesa.validate'),
            'ipCount'      => count(config('mpesa.allowed_ips')),
            'logs'         => MpesaCallbackLog::orderByDesc('id')->limit(15)->get(),
            'lastPayment'  => MpesaTransaction::orderByDesc('id')->first(),
            'sampleAccount' => Student::where('status', 'active')->value('admission_no') ?? 'ADM-2026-001',
            'stk' => [
                'on'        => (bool) config('mpesa.stk_enabled'),
                'passkey'   => filled(config('mpesa.passkey')),
                'shortcode' => Daraja::stkShortcode(),
                'ready'     => Daraja::stkReady(),
                'min'       => (int) config('mpesa.stk_min'),
            ],
        ]);
    }

    public function test(): RedirectResponse
    {
        try {
            Daraja::token(true);
        } catch (Throwable $e) {
            return back()->with('error', 'Connection failed: ' . $this->friendly($e));
        }

        return back()->with('success', 'Connected to Safaricom (' . config('mpesa.env') . '). Your consumer key and secret work.');
    }

    public function register(Request $request): RedirectResponse
    {
        if (config('mpesa.env') === 'production') {
            $request->validate(['confirm' => ['accepted']], [
                'confirm.accepted' => 'Tick the box to confirm. Production addresses can only be changed through Safaricom\'s self-service portal.',
            ]);
        }

        if (! Daraja::checks()['ready']) {
            return back()->with('error', 'Finish the checklist first. Some settings are still missing.');
        }

        try {
            $result = Daraja::registerUrls();
        } catch (Throwable $e) {
            return back()->with('error', 'Could not reach Safaricom: ' . $this->friendly($e));
        }

        if (! $result['ok']) {
            return back()->with('error', 'Safaricom refused the registration (' . $result['status'] . '): ' . Daraja::describe($result));
        }

        return back()->with('success', 'Addresses registered with Safaricom: ' . Daraja::describe($result));
    }

    public function simulate(Request $request): RedirectResponse
    {
        abort_unless(config('mpesa.env') !== 'production', 403, 'Simulation only works in the sandbox.');

        $data = $request->validate([
            'amount'   => ['required', 'integer', 'min:1', 'max:150000'],
            'bill_ref' => ['required', 'string', 'max:100'],
            'msisdn'   => ['required', 'regex:/^254\d{9}$/'],
        ], [
            'msisdn.regex' => 'Use the format 254708374149 (country code, no plus sign).',
        ]);

        try {
            $result = Daraja::simulate((int) $data['amount'], $data['bill_ref'], $data['msisdn']);
        } catch (Throwable $e) {
            return back()->with('error', 'Could not reach Safaricom: ' . $this->friendly($e));
        }

        if (! $result['ok']) {
            return back()->with('error', 'The simulation failed (' . $result['status'] . '): ' . Daraja::describe($result));
        }

        return back()->with('success', 'Test payment sent: ' . Daraja::describe($result)
            . ' Give it a few seconds, then check M-Pesa Payments and the callback log below.');
    }

    /* ================================================================
     |  Inbox (administrators and the bursar)
     * ================================================================ */

    public function transactions(Request $request): View
    {
        $query = MpesaTransaction::with(['student.section.schoolClass', 'payment'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->from, fn ($q, $d) => $q->whereDate('trans_time', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('trans_time', '<=', $d))
            ->when($request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('trans_id', 'like', "%{$search}%")
                      ->orWhere('bill_ref', 'like', "%{$search}%")
                      ->orWhere('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%");
                });
            });

        $today = MpesaTransaction::whereDate('trans_time', today());
        $open  = MpesaTransaction::where('status', 'unmatched');

        return view('mpesa.transactions', [
            'transactions' => $query->orderByDesc('trans_time')->orderByDesc('id')->paginate(20)->withQueryString(),
            'stats' => [
                'today'            => (float) (clone $today)->sum('amount'),
                'today_count'      => (clone $today)->count(),
                'matched_month'    => (float) MpesaTransaction::where('status', 'matched')
                    ->whereBetween('trans_time', [today()->startOfMonth(), today()->endOfDay()])->sum('amount'),
                'unmatched'        => (clone $open)->count(),
                'unmatched_amount' => (float) (clone $open)->sum('amount'),
            ],
            'enabled' => (bool) config('mpesa.enabled'),
        ]);
    }

    public function show(Request $request, MpesaTransaction $transaction): View
    {
        $transaction->load(['student.section.schoolClass', 'payment', 'resolver']);

        $q          = trim((string) $request->input('q', ''));
        $candidates = collect();
        $balances   = collect();

        if ($transaction->status === 'unmatched') {
            $term = $q !== '' ? $q : (string) $transaction->bill_ref;
            $norm = Ingest::normalize($term);

            if ($term !== '') {
                $candidates = Student::with('section.schoolClass')
                    ->where('status', 'active')
                    ->where(function ($w) use ($term, $norm) {
                        $w->where('first_name', 'like', "%{$term}%")
                          ->orWhere('last_name', 'like', "%{$term}%")
                          ->orWhere('admission_no', 'like', "%{$term}%");

                        if (strlen($norm) >= 3) {
                            $w->orWhereRaw(Ingest::NORMALIZED_SQL . ' like ?', ["%{$norm}%"]);
                        }
                    })
                    ->orderBy('first_name')->orderBy('last_name')
                    ->limit(12)->get();

                $balances = FeeBilling::balances($candidates->pluck('id'));
            }
        }

        return view('mpesa.transaction', [
            'tx'         => $transaction,
            'q'          => $q,
            'candidates' => $candidates,
            'balances'   => $balances,
        ]);
    }

    public function assign(Request $request, MpesaTransaction $transaction): RedirectResponse
    {
        $data = $request->validate(['student_id' => ['required', 'exists:students,id']]);

        if ($transaction->status !== 'unmatched') {
            return back()->with('error', 'This payment has already been dealt with.');
        }

        $student = Student::findOrFail($data['student_id']);

        try {
            $payment = Ingest::apply($transaction, $student, 'manual', auth()->id());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Could not record the payment: ' . $this->friendly($e));
        }

        return redirect()->route('mpesa.transactions.show', $transaction)
            ->with('success', "Payment recorded for {$student->full_name}. Receipt {$payment->receipt_number} has been issued.");
    }

    public function retry(MpesaTransaction $transaction): RedirectResponse
    {
        if ($transaction->status !== 'unmatched') {
            return back()->with('error', 'This payment has already been dealt with.');
        }

        $transaction = Ingest::process($transaction);

        return $transaction->status === 'matched'
            ? back()->with('success', 'Matched automatically and recorded.')
            : back()->with('error', 'Still could not be matched. ' . $transaction->note);
    }

    public function ignore(Request $request, MpesaTransaction $transaction): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:200'],
        ], [
            'note.required' => 'Say why this payment is being ignored, for example "Not school money".',
        ]);

        if ($transaction->status !== 'unmatched') {
            return back()->with('error', 'This payment has already been dealt with.');
        }

        $transaction->update([
            'status'      => 'ignored',
            'note'        => $data['note'],
            'resolved_by' => auth()->id(),
            'resolved_at' => now(),
        ]);

        return redirect()->route('mpesa.transactions')->with('success', 'Payment marked as ignored.');
    }

    public function reopen(MpesaTransaction $transaction): RedirectResponse
    {
        abort_unless($transaction->status === 'ignored', 403);

        $transaction->update([
            'status'      => 'unmatched',
            'note'        => 'Reopened for matching.',
            'resolved_by' => null,
            'resolved_at' => null,
        ]);

        return redirect()->route('mpesa.transactions.show', $transaction)->with('success', 'Payment reopened.');
    }

    /* ================================================================
     |  Payment prompts sent from the parent portal
     * ================================================================ */

    public function requests(Request $request): View
    {
        $query = StkRequest::with(['student.section.schoolClass', 'user', 'payment'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('phone', 'like', "%{$search}%")
                      ->orWhere('mpesa_receipt', 'like', "%{$search}%")
                      ->orWhereHas('student', function ($s) use ($search) {
                          $s->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('admission_no', 'like', "%{$search}%");
                      });
                });
            });

        $today = StkRequest::whereDate('created_at', today());

        return view('mpesa.requests', [
            'requests' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'stats' => [
                'sent'     => (clone $today)->count(),
                'paid'     => (float) (clone $today)->where('status', 'paid')->sum('amount'),
                'waiting'  => StkRequest::whereIn('status', ['pending', 'confirming'])
                    ->where('created_at', '>=', now()->subDay())->count(),
                'not_paid' => (clone $today)->whereIn('status', ['cancelled', 'failed', 'timeout'])->count(),
            ],
        ]);
    }

    private function friendly(Throwable $e): string
    {
        $message = $e->getMessage();

        if (str_contains($message, 'cURL error') || str_contains($message, 'Could not resolve')) {
            return 'The server could not connect to Safaricom. Check the internet connection and try again.';
        }

        return \Illuminate\Support\Str::limit($message, 220);
    }
}