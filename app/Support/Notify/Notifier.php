<?php

namespace App\Support\Notify;

use App\Mail\SchoolMessage;
use App\Models\NotificationMessage;
use App\Models\NotificationTemplate;
use App\Models\Payment;
use App\Models\Student;
use App\Support\FeeBilling;
use App\Support\Mpesa\Stk;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class Notifier
{
    /* ================================================================
     |  Building messages
     * ================================================================ */

    public static function money($amount): string
    {
        $a = round((float) $amount, 2);

        return fmod($a, 1.0) == 0.0 ? number_format($a) : number_format($a, 2);
    }

    /**
     * Everyone who should hear about a learner: linked parent accounts first.
     *
     * @return Collection<int, array{user_id: ?int, name: ?string, phone: ?string, email: ?string, sms: bool, mail: bool}>
     */
    public static function recipients(Student $student): Collection
    {
        $list = $student->guardians->map(function ($user) use ($student) {
            return [
                'user_id' => $user->id,
                'name'    => $user->name,
                // The parent's own number first, else the guardian number on the learner's record
                'phone'   => Stk::normalizePhone($user->phone) ?? Stk::normalizePhone($student->guardian_phone),
                'email'   => filter_var($user->email, FILTER_VALIDATE_EMAIL) ? $user->email : null,
                'sms'     => (bool) ($user->notify_sms ?? true),
                'mail'    => (bool) ($user->notify_email ?? true),
            ];
        });

        if ($list->isEmpty() && NotifySettings::get('fallback_guardian')) {
            $phone = Stk::normalizePhone($student->guardian_phone);

            if ($phone) {
                $list->push([
                    'user_id' => null,
                    'name'    => $student->guardian_name,
                    'phone'   => $phone,
                    'email'   => null,
                    'sms'     => true,
                    'mail'    => false,
                ]);
            }
        }

        return $list->values();
    }

    /**
     * Fill {placeholders} in a template.
     */
    public static function render(?string $text, array $vars): string
    {
        $out = preg_replace_callback(
            '/\{(\w+)\}/',
            fn ($m) => (string) ($vars[$m[1]] ?? ''),
            (string) $text
        );

        return trim(preg_replace("/\n{3,}/", "\n\n", (string) $out));
    }

    /**
     * Queue a message of one type for every reachable parent of a learner.
     *
     * @param  array $opts channels, dedupe, send_after, payload, created_by
     * @return Collection<int, NotificationMessage> the messages that were created
     */
    public static function toStudent(Student $student, string $type, array $vars, array $opts = []): Collection
    {
        $created  = collect();
        $seen     = [];
        $channels = $opts['channels'] ?? ['sms', 'email'];
        $vars    += ['school' => config('notify.school_name')];

        foreach (self::recipients($student) as $r) {
            foreach ($channels as $channel) {
                $target = $channel === 'sms'
                    ? ($r['sms'] ? $r['phone'] : null)
                    : ($r['mail'] ? $r['email'] : null);

                if (! $target) {
                    continue;
                }

                // Two parents on the same number or address only get one copy
                $mark = $channel . '|' . strtolower($target);

                if (isset($seen[$mark])) {
                    continue;
                }

                $seen[$mark] = true;

                $template = NotificationTemplate::forSend($type, $channel);

                if (! $template->enabled) {
                    continue;
                }

                $v       = $vars + ['parent' => $r['name'] ?: 'Parent'];
                $subject = $channel === 'email' ? self::render($template->subject, $v) : null;
                $body    = self::render($template->body, $v);

                if ($channel === 'sms') {
                    $body = SmsGateway::clean($body);
                }

                $message = self::queue([
                    'type'           => $type,
                    'channel'        => $channel,
                    'recipient'      => $target,
                    'recipient_name' => $r['name'],
                    'user_id'        => $r['user_id'],
                    'student_id'     => $student->id,
                    'subject'        => $subject,
                    'body'           => $body,
                    'dedupe_key'     => isset($opts['dedupe']) ? $opts['dedupe'] . ':' . $channel . ':' . md5(strtolower($target)) : null,
                    'payload'        => $opts['payload'] ?? null,
                    'send_after'     => $opts['send_after'] ?? null,
                    'created_by'     => $opts['created_by'] ?? null,
                ]);

                if ($message) {
                    $created->push($message);
                }
            }
        }

        return $created;
    }

    private static function queue(array $attributes): ?NotificationMessage
    {
        try {
            return NotificationMessage::create($attributes + ['status' => 'queued', 'attempts' => 0]);
        } catch (UniqueConstraintViolationException) {
            // The same message was already queued (for example a register saved twice)
            return null;
        }
    }

    /* ================================================================
     |  Triggers
     * ================================================================ */

    public static function paymentReceived(Payment $payment, array $opts = []): Collection
    {
        if (! NotifySettings::get('receipts') || $payment->status !== 'valid') {
            return collect();
        }

        $student = Student::with(['section.schoolClass', 'guardians'])->find($payment->student_id);

        if (! $student) {
            return collect();
        }

        $messages = self::toStudent($student, 'payment_receipt', [
            'learner' => $student->full_name,
            'class'   => trim(($student->section?->schoolClass?->name ?? '') . ' ' . ($student->section?->name ?? '')),
            'amount'  => self::money($payment->amount),
            'receipt' => $payment->receipt_number,
            'date'    => $payment->paid_on->format('d M Y'),
            'method'  => $payment->method_label,
            'balance' => self::money(FeeBilling::outstanding($student->id)->sum('balance')),
        ], $opts + [
            'dedupe'  => 'receipt:' . $payment->id,
            'payload' => ['payment_id' => $payment->id],
        ]);

        self::flushLater($messages);

        return $messages;
    }

    /**
     * After a register is saved: alert parents of learners marked absent today.
     */
    public static function absencesForRegister(int $sectionId, string $date): int
    {
        if (! NotifySettings::get('absence_alerts')) {
            return 0;
        }

        $day = Carbon::parse($date)->toDateString();

        // Only today's register triggers alerts; old registers are never announced
        if ($day !== today()->toDateString()) {
            return 0;
        }

        $ids = DB::table('attendance_records as ar')
            ->join('attendances as att', 'att.id', '=', 'ar.attendance_id')
            ->where('att.section_id', $sectionId)
            ->whereDate('att.date', $day)
            ->where('ar.status', 'absent')
            ->pluck('ar.student_id');

        $students = Student::with(['section.schoolClass', 'guardians'])
            ->whereIn('id', $ids)
            ->where('status', 'active')
            ->get();

        $sendAfter = self::sendAfterFor('absence_alert');
        $count     = 0;
        $messages  = collect();

        foreach ($students as $student) {
            $created = self::toStudent($student, 'absence_alert', [
                'learner' => $student->full_name,
                'class'   => trim(($student->section?->schoolClass?->name ?? '') . ' ' . ($student->section?->name ?? '')),
                'date'    => Carbon::parse($day)->format('D, d M Y'),
            ], [
                'dedupe'     => "absence:{$student->id}:{$day}",
                'send_after' => $sendAfter,
                'payload'    => ['student_id' => $student->id, 'date' => $day],
            ]);

            $count += $created->isNotEmpty() ? 1 : 0;
            $messages = $messages->concat($created);
        }

        self::flushLater($messages);

        return $count;
    }

    /* ================================================================
     |  Timing
     * ================================================================ */

    public static function quiet(?Carbon $when = null): bool
    {
        $from = (string) NotifySettings::get('quiet_from');
        $to   = (string) NotifySettings::get('quiet_to');

        if (! preg_match('/^\d{2}:\d{2}$/', $from) || ! preg_match('/^\d{2}:\d{2}$/', $to) || $from === $to) {
            return false;
        }

        $t = ($when ?? now())->format('H:i');

        return $from < $to ? ($t >= $from && $t < $to) : ($t >= $from || $t < $to);
    }

    public static function quietEnd(?Carbon $from = null): Carbon
    {
        $from = $from ?? now();
        $end  = $from->copy()->setTimeFromTimeString((string) NotifySettings::get('quiet_to'));

        return $end->lte($from) ? $end->addDay() : $end;
    }

    /**
     * When a message of this type may go out: null means straight away.
     */
    public static function sendAfterFor(string $type): ?Carbon
    {
        $at = null;

        if ($type === 'absence_alert') {
            $time = (string) NotifySettings::get('absence_after');

            if (preg_match('/^\d{2}:\d{2}$/', $time)) {
                $target = now()->setTimeFromTimeString($time);
                $at     = $target->gt(now()) ? $target : null;
            }
        }

        // Receipts go at once. Everything else respects quiet hours.
        if ($type !== 'payment_receipt' && self::quiet($at ?? now())) {
            $at = self::quietEnd($at ?? now());
        }

        return $at;
    }

    /* ================================================================
     |  Sending
     * ================================================================ */

    /**
     * Send these messages after the page has been returned to the visitor.
     */
    public static function flushLater($messages): void
    {
        $ids = collect($messages)->map(fn ($m) => is_object($m) ? $m->id : $m)->filter()->values()->all();

        if (! $ids) {
            return;
        }

        app()->terminating(function () use ($ids) {
            try {
                foreach ($ids as $id) {
                    $message = NotificationMessage::find($id);

                    if ($message) {
                        self::deliver($message);
                    }
                }
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    /**
     * Send everything that is due. Run every minute by the scheduler.
     *
     * @return array{sent: int, failed: int, skipped: int, waiting: int}
     */
    public static function flush(int $limit = 200): array
    {
        // A message stuck on "sending" was interrupted. Put it back in the queue.
        NotificationMessage::where('status', 'sending')
            ->where('updated_at', '<', now()->subMinutes(10))
            ->update(['status' => 'queued']);

        $ids = NotificationMessage::where('status', 'queued')
            ->where(fn ($q) => $q->whereNull('send_after')->orWhere('send_after', '<=', now()))
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $result = ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'waiting' => 0];

        foreach ($ids as $id) {
            $message = NotificationMessage::find($id);

            if (! $message) {
                continue;
            }

            $message = self::deliver($message);

            match ($message->status) {
                'sent', 'delivered' => $result['sent']++,
                'failed'            => $result['failed']++,
                'skipped'           => $result['skipped']++,
                default             => $result['waiting']++,
            };
        }

        return $result;
    }

    /**
     * Send one message, if it is still wanted. Safe to call twice: only one caller wins.
     */
    public static function deliver(NotificationMessage $message): NotificationMessage
    {
        $claimed = NotificationMessage::where('id', $message->id)
            ->where('status', 'queued')
            ->where(fn ($q) => $q->whereNull('send_after')->orWhere('send_after', '<=', now()))
            ->update(['status' => 'sending', 'attempts' => DB::raw('attempts + 1')]);

        if ($claimed !== 1) {
            return $message->refresh();
        }

        $message->refresh();

        if ($reason = self::staleReason($message)) {
            $message->update(['status' => 'skipped', 'error' => $reason]);

            return $message;
        }

        // Quiet hours apply to everything except receipts and tests
        if ($message->channel === 'sms'
            && ! in_array($message->type, ['payment_receipt', 'test'], true)
            && empty($message->payload['urgent'])
            && self::quiet()) {
            $message->update([
                'status'     => 'queued',
                'attempts'   => max(0, $message->attempts - 1),
                'send_after' => self::quietEnd(),
            ]);

            return $message;
        }

        $result = $message->channel === 'sms'
            ? SmsGateway::send($message->recipient, $message->body)
            : self::sendEmail($message);

        if ($result['ok']) {
            $message->update([
                'status'      => 'sent',
                'provider_id' => $result['id'],
                'cost'        => $result['cost'],
                'error'       => null,
                'sent_at'     => now(),
            ]);
        } elseif ($result['retry'] && $message->attempts < 3) {
            $message->update([
                'status'     => 'queued',
                'error'      => $result['error'],
                'send_after' => now()->addMinutes(5 * $message->attempts),
            ]);
        } else {
            $message->update(['status' => 'failed', 'error' => $result['error']]);
        }

        return $message;
    }

    /**
     * A message is dropped if the reason for sending it no longer holds.
     */
    private static function staleReason(NotificationMessage $message): ?string
    {
        $payload = $message->payload ?? [];

        if ($message->type === 'payment_receipt') {
            $payment = Payment::find($payload['payment_id'] ?? 0);

            return $payment && $payment->status === 'valid' ? null : 'The payment was voided.';
        }

        if ($message->type === 'absence_alert') {
            $status = DB::table('attendance_records as ar')
                ->join('attendances as att', 'att.id', '=', 'ar.attendance_id')
                ->where('ar.student_id', $payload['student_id'] ?? 0)
                ->whereDate('att.date', $payload['date'] ?? '1970-01-01')
                ->value('ar.status');

            return $status === 'absent' ? null : 'The learner is no longer marked absent.';
        }
        if ($message->type === 'announcement') {
            $status = DB::table('announcements')->where('id', $message->announcement_id)->value('status');

            return $status === 'published' ? null : 'The announcement was cancelled.';
        }
        if (in_array($message->type, ['support_joined', 'support_progress'], true)) {
            $groupId   = (int) ($payload['group_id'] ?? 0);
            $studentId = (int) ($payload['student_id'] ?? 0);
            $group     = DB::table('remedial_groups')->where('id', $groupId)->first(['status']);

            if (! $group) {
                return 'The support group no longer exists.';
            }

            if ($message->type === 'support_progress') {
                return $group->status === 'completed' ? null : 'The support group is no longer marked complete.';
            }

            if (! in_array($group->status, ['planned', 'active'], true)) {
                return 'The support group was cancelled or has finished.';
            }

            $member = DB::table('remedial_members')
                ->where('remedial_group_id', $groupId)->where('student_id', $studentId)->value('status');

            return $member === 'supported' ? null : 'The learner is no longer in the group.';
        }
        if ($message->type === 'report_ready') {
            $classIds = array_map('intval', $payload['class_ids'] ?? []);

            $stillPublished = $classIds !== [] && DB::table('report_publications')
                ->whereIn('school_class_id', $classIds)
                ->where('term', (int) ($payload['term'] ?? 0))
                ->where('year', (int) ($payload['year'] ?? 0))
                ->where('status', 'published')
                ->exists();

            return $stillPublished ? null : 'The report cards were withdrawn.';
        }
        if ($message->type === 'fee_reminder') {
            $owed = FeeBilling::outstanding((int) ($payload['student_id'] ?? 0))->sum('balance');

            return $owed > 0 ? null : 'The balance has been cleared.';
        }

        return null;
    }

    private static function sendEmail(NotificationMessage $message): array
    {
        try {
            Mail::to($message->recipient)->send(
                new SchoolMessage($message->subject ?: (string) config('notify.school_name'), $message->body)
            );

            return ['ok' => true, 'id' => null, 'cost' => null, 'error' => null, 'retry' => false];
        } catch (Throwable $e) {
            return [
                'ok'    => false,
                'id'    => null,
                'cost'  => null,
                'error' => Str::limit('Email could not be sent: ' . $e->getMessage(), 240, ''),
                'retry' => true,
            ];
        }
    }

    /**
     * Send a test message straight away and report what happened.
     */
    public static function sendTest(string $channel, string $to, ?int $userId = null): NotificationMessage
    {
        $school = (string) config('notify.school_name');

        $message = NotificationMessage::create([
            'type'       => 'test',
            'channel'    => $channel,
            'recipient'  => $to,
            'subject'    => $channel === 'email' ? 'Test message from ' . $school : null,
            'body'       => $channel === 'sms'
                ? "{$school}: This is a test message. If you can read this, SMS is working."
                : "This is a test message from {$school}.\n\nIf you can read this, email notifications are working.",
            'status'     => 'queued',
            'attempts'   => 0,
            'created_by' => $userId,
        ]);

        return self::deliver($message);
    }
}