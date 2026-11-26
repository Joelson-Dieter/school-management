<?php

namespace App\Http\Controllers;

use App\Models\NotificationMessage;
use App\Models\Payment;
use App\Support\Notify\Notifier;
use App\Support\Notify\NotifySettings;
use App\Support\Notify\SmsGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $query = NotificationMessage::with('student.section.schoolClass')
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->channel, fn ($q, $v) => $q->where('channel', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('recipient', 'like', "%{$search}%")
                      ->orWhere('recipient_name', 'like', "%{$search}%")
                      ->orWhere('body', 'like', "%{$search}%")
                      ->orWhereHas('student', function ($s) use ($search) {
                          $s->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('admission_no', 'like', "%{$search}%");
                      });
                });
            });

        $due = NotificationMessage::where('status', 'queued')
            ->where(fn ($q) => $q->whereNull('send_after')->orWhere('send_after', '<=', now()));

        return view('notifications.index', [
            'messages' => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'driver'   => SmsGateway::driver(),
            'mailer'   => config('mail.default'),
            'alive'    => NotifySettings::schedulerAlive(),
            'stats'    => [
                'sent_today' => NotificationMessage::whereIn('status', ['sent', 'delivered'])->whereDate('sent_at', today())->count(),
                'queued'     => NotificationMessage::where('status', 'queued')->count(),
                'overdue'    => (clone $due)->where('created_at', '<', now()->subMinutes(10))->count(),
                'failed'     => NotificationMessage::where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->count(),
            ],
        ]);
    }

    /**
     * Send what is waiting right now (useful when the scheduler is not running).
     */
    public function flushNow(): RedirectResponse
    {
        $r = Notifier::flush(100);

        return back()->with('success', "Done. Sent {$r['sent']}, failed {$r['failed']}, skipped {$r['skipped']}, still waiting {$r['waiting']}.");
    }

    public function retry(NotificationMessage $message): RedirectResponse
    {
        if ($message->status !== 'failed') {
            return back()->with('error', 'Only failed messages can be retried.');
        }

        $message->update(['status' => 'queued', 'attempts' => 0, 'error' => null, 'send_after' => null]);

        $message = Notifier::deliver($message);

        return $message->status === 'failed'
            ? back()->with('error', 'It failed again: ' . $message->error)
            : back()->with('success', 'Message sent.');
    }

    public function cancel(NotificationMessage $message): RedirectResponse
    {
        if ($message->status !== 'queued') {
            return back()->with('error', 'Only queued messages can be cancelled.');
        }

        $message->update(['status' => 'cancelled', 'error' => 'Cancelled by ' . auth()->user()->name . '.']);

        return back()->with('success', 'Message cancelled.');
    }

    public function resendReceipt(Payment $payment): RedirectResponse
    {
        if ($payment->status !== 'valid') {
            return back()->with('error', 'This payment was voided, so no receipt message is sent.');
        }

        $messages = Notifier::paymentReceived($payment, [
            'dedupe'     => 'receipt:' . $payment->id . ':r' . now()->timestamp,
            'created_by' => auth()->id(),
        ]);

        return $messages->isEmpty()
            ? back()->with('error', 'Nobody could be reached. Check the parent\'s phone number or email, and that receipt messages are switched on.')
            : back()->with('success', 'Receipt message sent to ' . $messages->count() . ' ' . ($messages->count() === 1 ? 'recipient' : 'recipients') . '.');
    }
}