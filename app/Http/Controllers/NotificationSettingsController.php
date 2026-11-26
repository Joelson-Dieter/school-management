<?php

namespace App\Http\Controllers;

use App\Models\NotificationTemplate;
use App\Models\Student;
use App\Support\Mpesa\Stk;
use App\Support\Notify\Notifier;
use App\Support\Notify\NotifySettings;
use App\Support\Notify\SmsGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NotificationSettingsController extends Controller
{
    public function edit(): View
    {
        $students = Student::with('guardians')->where('status', 'active')->get();

        $reach = $students->map(fn ($s) => Notifier::recipients($s));

        $token = (string) config('notify.callback_token');

        return view('notifications.settings', [
            'settings' => NotifySettings::all(),
            'driver'   => SmsGateway::driver(),
            'ready'    => SmsGateway::ready(),
            'sender'   => config('notify.africastalking.from'),
            'mailer'   => config('mail.default'),
            'mailFrom' => config('mail.from.address'),
            'beat'     => NotifySettings::lastBeat(),
            'alive'    => NotifySettings::schedulerAlive(),
            'dlrUrl'   => url('/api/sms-callbacks/' . ($token !== '' ? $token : 'SET-SMS_CALLBACK_TOKEN') . '/delivery'),
            'tokenOk'  => strlen($token) >= 24,
            'coverage' => [
                'learners' => $students->count(),
                'sms'      => $reach->filter(fn ($r) => $r->contains(fn ($x) => $x['phone'] && $x['sms']))->count(),
                'email'    => $reach->filter(fn ($r) => $r->contains(fn ($x) => $x['email'] && $x['mail']))->count(),
                'none'     => $reach->filter(fn ($r) => ! $r->contains(fn ($x) => ($x['phone'] && $x['sms']) || ($x['email'] && $x['mail'])))->count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $time = ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'];

        $data = $request->validate([
            'absence_after'        => $time,
            'quiet_from'           => $time,
            'quiet_to'             => $time,
            'reminder_days_before' => ['required', 'integer', 'between:0,30'],
            'reminder_every_days'  => ['required', 'integer', 'between:1,60'],
            'reminder_max'         => ['required', 'integer', 'between:1,20'],
            'reminder_min_balance' => ['required', 'integer', 'between:0,1000000'],
        ], [
            '*.regex' => 'Use a 24-hour time such as 09:00.',
        ]);

        NotifySettings::save([
            'receipts'             => $request->boolean('receipts'),
            'absence_alerts'       => $request->boolean('absence_alerts'),
            'auto_reminders'       => $request->boolean('auto_reminders'),
            'fallback_guardian'    => $request->boolean('fallback_guardian'),
            'support_notices'      => $request->boolean('support_notices'),
            'absence_after'        => $data['absence_after'] ?? '',
            'quiet_from'           => $data['quiet_from'] ?? '',
            'quiet_to'             => $data['quiet_to'] ?? '',
            'reminder_days_before' => $data['reminder_days_before'],
            'reminder_every_days'  => $data['reminder_every_days'],
            'reminder_max'         => $data['reminder_max'],
            'reminder_min_balance' => $data['reminder_min_balance'],
        ]);

        return back()->with('success', 'Settings saved.');
    }

    public function test(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', 'in:sms,email'],
            'to'      => ['required', 'string', 'max:150'],
        ]);

        $to = $data['channel'] === 'sms' ? Stk::normalizePhone($data['to']) : $data['to'];

        if ($data['channel'] === 'sms' && ! $to) {
            throw ValidationException::withMessages(['to' => 'Enter a valid Kenyan mobile number, for example 0712 345 678.']);
        }

        if ($data['channel'] === 'email' && ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['to' => 'Enter a valid email address.']);
        }

        $message = Notifier::sendTest($data['channel'], $to, auth()->id());

        if ($message->status === 'sent') {
            $note = $data['channel'] === 'sms' && SmsGateway::driver() === 'log'
                ? ' (log driver: written to the log file, no real SMS was sent)'
                : ($data['channel'] === 'email' && config('mail.default') === 'log'
                    ? ' (mail driver is "log": written to the log file, no real email was sent)'
                    : '');

            return back()->with('success', 'Test ' . strtoupper($data['channel']) . ' accepted for ' . $to . $note . '.');
        }

        return back()->with('error', 'The test message was not sent: ' . ($message->error ?: 'unknown error') . '.');
    }

    /* ================================================================
     |  Message wording
     * ================================================================ */

    public function templates(): View
    {
        NotificationTemplate::ensureAll();

        return view('notifications.templates', [
            'templates' => NotificationTemplate::all()->groupBy('type'),
        ]);
    }

    public function saveTemplates(Request $request): RedirectResponse
    {
        $request->validate([
            'templates'                     => ['required', 'array'],
            'templates.*.*.subject'         => ['nullable', 'string', 'max:200'],
            'templates.*.*.body'            => ['required', 'string', 'max:1500'],
        ], [
            'templates.*.*.body.required' => 'Every message needs some text.',
        ]);

        $errors = [];

        foreach ($request->input('templates', []) as $type => $channels) {
            if (! isset(NotificationTemplate::PLACEHOLDERS[$type])) {
                continue;
            }

            foreach ($channels as $channel => $row) {
                if (! isset(NotificationTemplate::CHANNELS[$channel])) {
                    continue;
                }

                $allowed = NotificationTemplate::PLACEHOLDERS[$type];
                $text    = ($row['subject'] ?? '') . ' ' . ($row['body'] ?? '');

                preg_match_all('/\{(\w+)\}/', $text, $found);

                foreach (array_unique($found[1]) as $name) {
                    if (! in_array($name, $allowed, true)) {
                        $errors[] = NotificationTemplate::TYPES[$type] . ' (' . NotificationTemplate::CHANNELS[$channel] . "): {{$name}} is not a known placeholder.";
                    }
                }
            }
        }

        if ($errors) {
            return back()->withInput()->withErrors(['templates' => $errors]);
        }

        foreach ($request->input('templates') as $type => $channels) {
            foreach ($channels as $channel => $row) {
                if (! isset(NotificationTemplate::TYPES[$type], NotificationTemplate::CHANNELS[$channel])) {
                    continue;
                }

                NotificationTemplate::updateOrCreate(
                    ['type' => $type, 'channel' => $channel],
                    [
                        'subject' => $channel === 'email' ? trim((string) ($row['subject'] ?? '')) : null,
                        'body'    => trim((string) $row['body']),
                        'enabled' => ! empty($row['enabled']),
                    ]
                );
            }
        }

        return back()->with('success', 'Message wording saved.');
    }
}