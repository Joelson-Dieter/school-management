<?php

namespace App\Support\Notify;

use App\Models\Announcement;
use App\Models\NotificationMessage;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Announcer
{
    /** channel => [label, description] */
    public const CHANNELS = [
        'sms'    => ['SMS', 'A text message to the parent\'s phone'],
        'email'  => ['Email', 'An email to the parent\'s address'],
        'portal' => ['Notice board', 'Shown to parents in the portal'],
    ];

    /** What a message may contain between { } */
    public const PLACEHOLDERS = ['school', 'parent', 'learners'];

    /** Most announcements a class teacher may send in a day */
    public const TEACHER_DAILY_LIMIT = 5;

    /* ================================================================
     |  Audience
     * ================================================================ */

    public static function label(string $type, array $ids): string
    {
        $label = match ($type) {
            'grades' => SchoolClass::whereIn('id', $ids)->get()
                ->sortBy('name', SORT_NATURAL)->pluck('name')->implode(', '),
            'sections' => Section::with('schoolClass')->whereIn('id', $ids)->get()
                ->map(fn ($s) => trim(($s->schoolClass?->name ?? '') . ' ' . $s->name))
                ->sort(SORT_NATURAL)->implode(', '),
            default => 'Whole school',
        };

        return Str::limit($label, 190, '...');
    }

    /**
     * Active learners in the audience.
     */
    public static function students(Announcement $a): Collection
    {
        $ids = array_map('intval', $a->audience_ids ?? []);

        return Student::with(['section.schoolClass', 'guardians'])
            ->where('status', 'active')
            ->when($a->audience_type === 'grades', function ($q) use ($ids) {
                $q->whereHas('section', fn ($s) => $s->whereIn('school_class_id', $ids));
            })
            ->when($a->audience_type === 'sections', fn ($q) => $q->whereIn('section_id', $ids))
            ->orderBy('first_name')->orderBy('last_name')
            ->get();
    }

    /**
     * Who would receive the announcement, one entry per phone number or email address.
     *
     * @return array{students: Collection, sms: Collection, email: Collection, no_contact: Collection, parts: int}
     */
    public static function plan(Announcement $a): array
    {
        $students = self::students($a);
        $channels = $a->channels ?? [];
        $targets  = ['sms' => [], 'email' => []];
        $reached  = [];
        $map      = ['sms' => ['phone', 'sms'], 'email' => ['email', 'mail']];

        foreach ($students as $student) {
            foreach (Notifier::recipients($student) as $r) {
                foreach ($map as $channel => [$field, $flag]) {
                    if (! in_array($channel, $channels, true) || ! $r[$flag] || ! $r[$field]) {
                        continue;
                    }

                    $key = strtolower($r[$field]);

                    if (! isset($targets[$channel][$key])) {
                        $targets[$channel][$key] = [
                            'to'         => $r[$field],
                            'name'       => $r['name'],
                            'user_id'    => $r['user_id'],
                            'student_id' => $student->id,
                            'learners'   => [],
                        ];
                    }

                    if (! in_array($student->first_name, $targets[$channel][$key]['learners'], true)) {
                        $targets[$channel][$key]['learners'][] = $student->first_name;
                    }

                    $reached[$student->id] = true;
                }
            }
        }

        $wantsContact = in_array('sms', $channels, true) || in_array('email', $channels, true);

        $parts = 0;

        foreach ($targets['sms'] as $t) {
            [, $text] = self::render($a, 'sms', $t['name'], self::names($t['learners']));
            $parts   += SmsGateway::segments($text);
        }

        return [
            'students'   => $students,
            'sms'        => collect($targets['sms'])->values(),
            'email'      => collect($targets['email'])->values(),
            'no_contact' => $wantsContact ? $students->reject(fn ($s) => isset($reached[$s->id]))->values() : collect(),
            'parts'      => $parts,
        ];
    }

    /**
     * "Amina", "Amina and Brian", "Amina, Brian and Cate".
     */
    public static function names(array $names): string
    {
        $names = array_values($names);

        if (count($names) <= 1) {
            return $names[0] ?? '';
        }

        return implode(', ', array_slice($names, 0, -1)) . ' and ' . end($names);
    }

    /**
     * The text one parent receives.
     *
     * @return array{0: ?string, 1: string} [email subject, body]
     */
    public static function render(Announcement $a, string $channel, ?string $parent, string $learners): array
    {
        $school = (string) config('notify.school_name');
        $vars   = ['school' => $school, 'parent' => $parent ?: 'Parent', 'learners' => $learners];

        $body = Notifier::render($a->body, $vars);

        if ($channel === 'sms') {
            return [null, SmsGateway::clean($school . ': ' . $body)];
        }

        $subject   = Notifier::render($a->title, $vars);
        $signature = "\n\n- " . ($a->sender_label ?: $school) . "\n" . $school;

        return [$subject, $body . $signature];
    }

    /* ================================================================
     |  Sending
     * ================================================================ */

    /**
     * Queue the messages and mark the announcement as published.
     *
     * @return array{messages: Collection, sms: int, email: int, already: bool}
     */
    public static function publish(Announcement $announcement): array
    {
        return DB::transaction(function () use ($announcement) {
            $a = Announcement::lockForUpdate()->findOrFail($announcement->id);

            if (! in_array($a->status, ['draft', 'pending', 'returned'], true)) {
                return ['messages' => collect(), 'sms' => 0, 'email' => 0, 'already' => true];
            }

            $plan = self::plan($a);

            // A future date, pushed past quiet hours unless the message is urgent
            $at = $a->send_at && $a->send_at->isFuture() ? $a->send_at->copy() : null;

            if (! $a->urgent && Notifier::quiet($at ?? now())) {
                $at = Notifier::quietEnd($at ?? now());
            }

            $messages = collect();

            foreach (['sms', 'email'] as $channel) {
                foreach ($plan[$channel] as $t) {
                    [$subject, $body] = self::render($a, $channel, $t['name'], self::names($t['learners']));

                    try {
                        $messages->push(NotificationMessage::create([
                            'type'            => 'announcement',
                            'channel'         => $channel,
                            'recipient'       => $t['to'],
                            'recipient_name'  => $t['name'],
                            'user_id'         => $t['user_id'],
                            'student_id'      => $t['student_id'],
                            'announcement_id' => $a->id,
                            'subject'         => $subject,
                            'body'            => $body,
                            'status'          => 'queued',
                            'attempts'        => 0,
                            'dedupe_key'      => "announcement:{$a->id}:{$channel}:" . md5(strtolower($t['to'])),
                            'payload'         => ['announcement_id' => $a->id, 'urgent' => (bool) $a->urgent],
                            'send_after'      => $at,
                            'created_by'      => $a->created_by,
                        ]));
                    } catch (UniqueConstraintViolationException) {
                        // Already queued
                    }
                }
            }

            $a->update([
                'status'           => 'published',
                'published_at'     => now(),
                'learner_count'    => $plan['students']->count(),
                'sms_count'        => $plan['sms']->count(),
                'email_count'      => $plan['email']->count(),
                'no_contact_count' => $plan['no_contact']->count(),
            ]);

            return [
                'messages' => $messages,
                'sms'      => $plan['sms']->count(),
                'email'    => $plan['email']->count(),
                'already'  => false,
            ];
        });
    }

    /**
     * Stop everything that has not gone out yet.
     *
     * @return int messages cancelled
     */
    public static function cancel(Announcement $a): int
    {
        $a->update(['status' => 'cancelled']);

        return NotificationMessage::where('announcement_id', $a->id)
            ->where('status', 'queued')
            ->update(['status' => 'cancelled', 'error' => 'The announcement was cancelled.']);
    }

    /**
     * @return array{total: int, delivered: int, sent: int, queued: int, failed: int, skipped: int}
     */
    public static function progress(Announcement $a): array
    {
        $counts = NotificationMessage::where('announcement_id', $a->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'total'     => (int) $counts->sum(),
            'delivered' => (int) ($counts['delivered'] ?? 0),
            'sent'      => (int) ($counts['sent'] ?? 0),
            'queued'    => (int) ($counts['queued'] ?? 0) + (int) ($counts['sending'] ?? 0),
            'failed'    => (int) ($counts['failed'] ?? 0),
            'skipped'   => (int) (($counts['skipped'] ?? 0) + ($counts['cancelled'] ?? 0)),
        ];
    }

    /* ================================================================
     |  Parent notice board
     * ================================================================ */

    /**
     * Announcements a parent can read, newest first, with the text filled in for them.
     */
    public static function boardFor(User $user, int $limit = 30, ?int $days = null): Collection
    {
        $children = Student::with('section')
            ->whereHas('guardians', fn ($q) => $q->where('users.id', $user->id))
            ->get();

        if ($children->isEmpty()) {
            return collect();
        }

        $school = (string) config('notify.school_name');

        return Announcement::with('author')
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->whereJsonContains('channels', 'portal')
            ->where(fn ($q) => $q->whereNull('send_at')->orWhere('send_at', '<=', now()))
            ->when($days, fn ($q) => $q->where('published_at', '>=', now()->subDays($days)))
            ->orderByDesc('published_at')
            ->limit(200)
            ->get()
            ->map(function (Announcement $a) use ($children, $user, $school) {
                $ids = array_map('intval', $a->audience_ids ?? []);

                $mine = match ($a->audience_type) {
                    'grades'   => $children->filter(fn ($c) => in_array((int) $c->section?->school_class_id, $ids, true)),
                    'sections' => $children->filter(fn ($c) => in_array((int) $c->section_id, $ids, true)),
                    default    => $children,
                };

                if ($mine->isEmpty()) {
                    return null;
                }

                $a->setAttribute('rendered', Notifier::render($a->body, [
                    'school'   => $school,
                    'parent'   => $user->name,
                    'learners' => self::names($mine->pluck('first_name')->unique()->values()->all()),
                ]));

                return $a;
            })
            ->filter()
            ->take($limit)
            ->values();
    }
}