<?php

namespace App\Support\Notify;

use App\Models\NotificationMessage;
use App\Models\RemedialGroup;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SupportNotices
{
    /**
     * What the progress note says, by the outcome the teacher recorded.
     * It is read as "{learner} {phrase}." so edit with that in mind.
     */
    public const OUTCOMES = [
        'improved'   => 'has made good progress in this topic',
        'supported'  => 'has been making steady progress and will keep getting support',
        'same'       => 'has taken part in the sessions and still finds some parts of this topic hard, so we will keep watching how they get on',
        'needs_more' => 'is still finding this topic hard and would benefit from more support, so the teacher will be in touch about next steps',
    ];

    public static function enabled(): bool
    {
        return (bool) NotifySettings::get('support_notices');
    }

    /* ================================================================
     |  Joined
     * ================================================================ */

    /**
     * Tell the parents that their child is in a support group.
     *
     * @param  iterable|null $members RemedialMember records; null means everyone in the group
     * @param  bool          $resend  send again even if the parent was already told
     * @return Collection<int, NotificationMessage> the messages created
     */
    public static function joined(RemedialGroup $group, $members = null, bool $resend = false): Collection
    {
        if (! self::enabled() || ! $group->isOpen()) {
            return collect();
        }

        $group->loadMissing(['teacher.user', 'subject', 'subStrand']);

        $members = collect($members ?? $group->members()->where('status', 'supported')->get())
            ->filter(fn ($m) => $m->status === 'supported');

        $sendAfter = Notifier::sendAfterFor('support_joined');
        $created   = collect();

        foreach ($members as $member) {
            $student = Student::with(['section.schoolClass', 'guardians'])->find($member->student_id);

            if (! $student || $student->status !== 'active') {
                continue;
            }

            $created = $created->concat(Notifier::toStudent(
                $student,
                'support_joined',
                self::vars($group, $student),
                [
                    'dedupe'     => "support_joined:{$group->id}:{$student->id}" . ($resend ? ':r' . now()->timestamp : ''),
                    'send_after' => $sendAfter,
                    'payload'    => ['group_id' => $group->id, 'student_id' => $student->id],
                    'created_by' => auth()->id(),
                ]
            ));
        }

        self::sendSoon($created);

        return $created;
    }

    /* ================================================================
     |  Progress note
     * ================================================================ */

    /**
     * Send each parent a short note on how their child got on. Call after the group is completed.
     *
     * @return Collection<int, NotificationMessage>
     */
    public static function progress(RemedialGroup $group, string $parentNote = ''): Collection
    {
        if (! self::enabled() || $group->status !== 'completed') {
            return collect();
        }

        $group->loadMissing(['teacher.user', 'subject', 'subStrand']);

        $members = $group->members()->where('status', '!=', 'dropped')->get();

        $counts = DB::table('remedial_session_student as rs')
            ->join('remedial_sessions as s', 's.id', '=', 'rs.remedial_session_id')
            ->where('s.remedial_group_id', $group->id)
            ->selectRaw('rs.student_id as student_id, count(*) as total, sum(rs.present) as present')
            ->groupBy('rs.student_id')
            ->get()
            ->keyBy('student_id');

        // A group that is reopened and completed again sends fresh notes
        $stamp     = $group->completed_at?->timestamp ?? now()->timestamp;
        $sendAfter = Notifier::sendAfterFor('support_progress');
        $created   = collect();

        foreach ($members as $member) {
            $student = Student::with(['section.schoolClass', 'guardians'])->find($member->student_id);

            if (! $student || $student->status !== 'active') {
                continue;
            }

            $c          = $counts->get($member->student_id);
            $attendance = $c ? self::attendanceText((int) $c->present, (int) $c->total) : '';

            $created = $created->concat(Notifier::toStudent(
                $student,
                'support_progress',
                self::vars($group, $student, [
                    'outcome'    => self::OUTCOMES[$member->status] ?? self::OUTCOMES['supported'],
                    'attendance' => $attendance,
                    'note'       => $parentNote,
                ]),
                [
                    'dedupe'     => "support_progress:{$group->id}:{$student->id}:{$stamp}",
                    'send_after' => $sendAfter,
                    'payload'    => ['group_id' => $group->id, 'student_id' => $student->id],
                    'created_by' => auth()->id(),
                ]
            ));
        }

        self::sendSoon($created);

        return $created;
    }

    /* ================================================================
     |  The Parents panel on a group
     * ================================================================ */

    /**
     * Who can be reached, and what each parent has been sent.
     *
     * @return array{enabled: bool, rows: Collection, pending: int, reachable: int}
     */
    public static function overview(RemedialGroup $group): array
    {
        $members = $group->members()
            ->with(['student.section', 'student.guardians'])
            ->where('status', '!=', 'dropped')
            ->get()
            ->filter(fn ($m) => $m->student)
            ->sortBy(fn ($m) => $m->student->first_name)
            ->values();

        $messages = NotificationMessage::whereIn('student_id', $members->pluck('student_id'))
            ->whereIn('type', ['support_joined', 'support_progress'])
            ->where(function ($q) use ($group) {
                $q->where('dedupe_key', 'like', "support_joined:{$group->id}:%")
                  ->orWhere('dedupe_key', 'like', "support_progress:{$group->id}:%");
            })
            ->get(['id', 'student_id', 'type', 'status', 'sent_at'])
            ->groupBy('student_id');

        $rows = $members->map(function ($m) use ($messages) {
            $recipients = Notifier::recipients($m->student);
            $mine       = $messages->get($m->student_id, collect());

            return [
                'member'   => $m,
                'student'  => $m->student,
                'sms'      => $recipients->filter(fn ($r) => $r['sms'] && $r['phone'])->count(),
                'email'    => $recipients->filter(fn ($r) => $r['mail'] && $r['email'])->count(),
                'joined'   => self::state($mine->where('type', 'support_joined')),
                'progress' => self::state($mine->where('type', 'support_progress')),
            ];
        })->values();

        return [
            'enabled'   => self::enabled(),
            'rows'      => $rows,
            'pending'   => $rows->filter(fn ($r) => in_array($r['joined']['code'], ['none', 'failed'], true) && ($r['sms'] + $r['email']) > 0)->count(),
            'reachable' => $rows->filter(fn ($r) => ($r['sms'] + $r['email']) > 0)->count(),
        ];
    }

    /* ---------------------------------------------------------------- */
    /**
     * "Attended 4 of 5 sessions." Used by the progress note and the portal, so they match.
     */
    public static function attendanceText(int $present, int $total): string
    {
        return $total > 0 ? "Attended {$present} of {$total} sessions." : '';
    }
    private static function vars(RemedialGroup $group, Student $student, array $extra = []): array
    {
        $subject = $group->subject?->name ?: 'the learning area';

        return [
            'learner'  => $student->full_name,
            'class'    => trim(($student->section?->schoolClass?->name ?? '') . ' ' . ($student->section?->name ?? '')),
            'subject'  => $subject,
            'topic'    => $group->subStrand?->name ?: $subject,
            'teacher'  => $group->teacher?->user?->name ?: 'the class teacher',
            'group'    => $group->name,
            'schedule' => self::schedule($group),
        ] + $extra;
    }

    public static function schedule(RemedialGroup $group): string
    {
        $upcoming = $group->start_date && $group->start_date->gte(today()) ? $group->start_date->format('D, d M') : null;

        return match (true) {
            filled($group->schedule) && $upcoming => "Sessions are held {$group->schedule}, starting {$upcoming}.",
            filled($group->schedule)              => "Sessions are held {$group->schedule}.",
            (bool) $upcoming                      => "The first session is on {$upcoming}.",
            default                               => 'The teacher will let you know the session times.',
        };
    }

    private static function state(Collection $messages): array
    {
        $sent = $messages->whereIn('status', ['sent', 'delivered']);

        return match (true) {
            $messages->isEmpty() => ['code' => 'none', 'label' => 'Not sent', 'badge' => 'sm-badge-suspended', 'at' => null],
            $sent->isNotEmpty()  => ['code' => 'sent', 'label' => 'Told', 'badge' => 'sm-badge-graduated', 'at' => $sent->max('sent_at')],
            $messages->whereIn('status', ['queued', 'sending'])->isNotEmpty()
                                 => ['code' => 'queued', 'label' => 'On its way', 'badge' => 'sm-badge-transferred', 'at' => null],
            $messages->whereIn('status', ['failed'])->isNotEmpty()
                                 => ['code' => 'failed', 'label' => 'Failed', 'badge' => 'sm-badge-active', 'at' => null],
            default              => ['code' => 'skipped', 'label' => 'Not sent', 'badge' => 'sm-badge-suspended', 'at' => null],
        };
    }

    /**
     * A few go out straight after the page loads. The scheduler sends the rest.
     */
    private static function sendSoon(Collection $messages): void
    {
        Notifier::flushLater(
            $messages->filter(fn ($m) => ! $m->send_after || $m->send_after->lte(now()))->take(60)
        );
    }
}