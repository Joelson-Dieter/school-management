<?php

namespace App\Support\Notify;

use App\Models\Invoice;
use App\Models\MpesaTransaction;
use App\Models\NotificationMessage;
use Illuminate\Support\Collection;

class Reminders
{
    /**
     * Learners who should be reminded about fees, with the reason and how often they were contacted.
     *
     * @param  array $f school_class_id, min_balance, overdue (only overdue), force (ignore the frequency rules)
     * @return Collection<int, array>
     */
    public static function candidates(array $f = []): Collection
    {
        $days   = (int) NotifySettings::get('reminder_days_before');
        $every  = (int) NotifySettings::get('reminder_every_days');
        $max    = (int) NotifySettings::get('reminder_max');
        $min    = isset($f['min_balance']) && $f['min_balance'] !== ''
            ? max(0, (float) $f['min_balance'])
            : (float) NotifySettings::get('reminder_min_balance');
        $overdueOnly = ! empty($f['overdue']);
        $force       = ! empty($f['force']);
        $classId     = ! empty($f['school_class_id']) ? (int) $f['school_class_id'] : null;
        $horizon     = today()->addDays($days);

        $groups = Invoice::with(['student.section.schoolClass', 'student.guardians'])
            ->where('status', 'open')
            ->whereHas('student', fn ($q) => $q->whereIn('status', ['active', 'graduated']))
            ->get()
            ->filter(fn ($invoice) => $invoice->balance > 0)
            ->groupBy('student_id');

        $recent = NotificationMessage::where('type', 'fee_reminder')
            ->whereIn('status', ['queued', 'sent', 'delivered'])
            ->where('created_at', '>=', now()->subDays(60))
            ->whereIn('student_id', $groups->keys())
            ->get(['student_id', 'created_at'])
            ->groupBy('student_id');

        return $groups->map(function ($items, $studentId) use ($horizon, $overdueOnly, $min, $classId, $force, $every, $max, $recent) {
            $student = $items->first()->student;

            if (! $student) {
                return null;
            }

            if ($classId && $student->section?->school_class_id !== $classId) {
                return null;
            }

            // Only learners with an invoice that is overdue or due soon
            $due = $items->filter(fn ($i) => $i->due_date && $i->due_date->lte($horizon));

            if ($due->isEmpty()) {
                return null;
            }

            $overdue = $due->contains(fn ($i) => $i->due_date->lt(today()));

            if ($overdueOnly && ! $overdue) {
                return null;
            }

            $balance = round($items->sum('balance'), 2);

            if ($balance < $min) {
                return null;
            }

            $history = $recent->get($studentId, collect());
            $last    = $history->max('created_at');
            $times   = $history->map(fn ($m) => $m->created_at->toDateString())->unique()->count();

            if (! $force) {
                if ($last && $last->gt(now()->subDays($every))) {
                    return null;
                }

                if ($max > 0 && $times >= $max) {
                    return null;
                }
            }

            $recipients = Notifier::recipients($student);

            return [
                'student'  => $student,
                'balance'  => $balance,
                'overdue'  => $overdue,
                'due'      => $due->sortBy('due_date')->first()->due_date,
                'last'     => $last,
                'times'    => $times,
                'sms'      => $recipients->filter(fn ($r) => $r['sms'] && $r['phone'])->count(),
                'email'    => $recipients->filter(fn ($r) => $r['mail'] && $r['email'])->count(),
            ];
        })->filter()->sortByDesc('balance')->values();
    }

    /**
     * Queue a reminder for each learner chosen.
     *
     * @return array{learners: int, messages: Collection}
     */
    public static function queue(Collection $candidates, ?int $userId = null): array
    {
        $learners = 0;
        $messages = collect();

        foreach ($candidates as $c) {
            $student = $c['student'];

            $created = Notifier::toStudent($student, 'fee_reminder', self::vars($c), [
                'send_after' => Notifier::sendAfterFor('fee_reminder'),
                'payload'    => ['student_id' => $student->id],
                'created_by' => $userId,
            ]);

            if ($created->isNotEmpty()) {
                $learners++;
                $messages = $messages->concat($created);
            }
        }

        return ['learners' => $learners, 'messages' => $messages];
    }

    private static function vars(array $c): array
    {
        $student = $c['student'];
        $paybill = config('mpesa.enabled') ? (string) config('mpesa.shortcode') : '';

        return [
            'learner' => $student->full_name,
            'class'   => trim(($student->section?->schoolClass?->name ?? '') . ' ' . ($student->section?->name ?? '')),
            'balance' => Notifier::money($c['balance']),
            'due'     => $c['overdue'] ? 'which is now overdue' : 'due on ' . $c['due']->format('d M Y'),
            'paybill' => $paybill,
            'account' => $student->admission_no,
            'pay_how' => $paybill !== ''
                ? "Pay via M-Pesa Paybill {$paybill}, Account {$student->admission_no}."
                : 'Please contact the school bursar to pay.',
        ];
    }
}