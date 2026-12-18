<?php

namespace App\Http\Controllers;

use App\Models\Income;
use App\Models\IncomeReceipt;
use App\Models\MpesaTransaction;
use App\Models\NotificationMessage;
use App\Support\Finance;
use App\Support\Notify\Notifier;
use App\Support\OtherIncome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IncomeReceiptController extends Controller
{
    /**
     * Record money received against an income (a deposit, a tranche or the balance).
     */
    public function store(Request $request, Income $income): RedirectResponse
    {
        if ($income->in_kind || $income->status === 'cancelled') {
            return back()->with('error', 'Money cannot be recorded against a cancelled or in-kind record.');
        }

        $balance = $income->balance();

        $data = $request->validate([
            'amount'      => ['required', 'numeric', 'min:0.01'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'method'      => ['required', Rule::in(array_keys(Finance::METHODS))],
            'reference'   => ['nullable', 'string', 'max:40'],
            'note'        => ['nullable', 'string', 'max:200'],
        ], ['received_on.before_or_equal' => 'The date received cannot be in the future.']);

        if ((float) $data['amount'] > $balance + 0.004) {
            throw ValidationException::withMessages([
                'amount' => 'That is more than the KES ' . number_format($balance, 2) . ' still expected. If more came in, edit the amount of the income first.',
            ]);
        }

        $reference = strtoupper(trim((string) ($data['reference'] ?? '')));

        if (in_array($data['method'], Finance::NEEDS_REFERENCE, true) && $reference === '') {
            throw ValidationException::withMessages(['reference' => 'Enter the transaction code or cheque number.']);
        }

        OtherIncome::checkReference($data['method'], $reference);

        $receipt = OtherIncome::receive($income, $data, $request->user()->id);

        return redirect()->route('income.receipts.show', $receipt)->with('success', "Receipt {$receipt->number} issued.");
    }

    public function show(IncomeReceipt $receipt): View
    {
        $receipt->load(['income.payer', 'income.source', 'receiver', 'voider']);

        $income = $receipt->income;

        return view('income.receipt', [
            'receipt' => $receipt,
            'income'  => $income,
            'balance' => $income->balance(),
            'canManage' => auth()->user()->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function void(Request $request, IncomeReceipt $receipt): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']], ['reason.required' => 'Say why the receipt is being voided.']);

        if ($receipt->isVoid()) {
            return back()->with('error', 'This receipt is already void.');
        }

        $receipt->update(['status' => 'void', 'void_reason' => $data['reason'], 'voided_by' => $request->user()->id, 'voided_at' => now()]);

        OtherIncome::sync($receipt->income->refresh());

        // Put an M-Pesa payment back in the inbox if this receipt was made from it
        if ($receipt->mpesa_transaction_id) {
            MpesaTransaction::where('id', $receipt->mpesa_transaction_id)->where('status', 'ignored')
                ->where('note', 'like', 'Recorded as other income%')
                ->update(['status' => 'unmatched', 'note' => 'The other income receipt was voided. Match it again.', 'resolved_by' => null, 'resolved_at' => null]);
        }

        return back()->with('success', 'Receipt voided. The money no longer counts anywhere.');
    }

    /**
     * Email the receipt to the donor or hirer through the notification outbox.
     */
    public function email(Request $request, IncomeReceipt $receipt): RedirectResponse
    {
        $income = $receipt->income->load('payer');
        $email  = $income->payer?->email;

        if ($receipt->isVoid()) {
            return back()->with('error', 'A void receipt cannot be sent.');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'This donor or client has no email address. Add one under Donors & Clients.');
        }

        $school = (string) config('notify.school_name');

        $message = NotificationMessage::create([
            'type' => 'income_receipt', 'channel' => 'email', 'recipient' => $email, 'recipient_name' => $income->payer->contact_person ?: $income->payer->name,
            'subject' => "Receipt {$receipt->number} from {$school}",
            'body' => "Dear " . ($income->payer->contact_person ?: $income->payer->name) . ",\n\n"
                . "We have received KES " . number_format((float) $receipt->amount, 2) . " on " . $receipt->received_on->format('d M Y')
                . " for: {$income->title}.\n\nReceipt number: {$receipt->number}\nPaid by: " . (Finance::METHODS[$receipt->method] ?? $receipt->method)
                . ($receipt->reference ? " ({$receipt->reference})" : '') . "\n"
                . ($income->balance() > 0 ? 'Balance still expected: KES ' . number_format($income->balance(), 2) . "\n" : '')
                . "\nThank you.\n\n{$school}",
            'status' => 'queued', 'attempts' => 0, 'created_by' => $request->user()->id,
        ]);

        $sent = Notifier::deliver($message);

        return back()->with($sent->status === 'sent' ? 'success' : 'error', $sent->status === 'sent'
            ? "Receipt emailed to {$email}."
            : 'The email could not be sent: ' . ($sent->error ?: 'unknown error') . '. See Notifications.');
    }
}