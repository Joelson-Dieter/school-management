<?php

namespace App\Support;

use App\Models\NotificationMessage;
use App\Models\NotificationTemplate;
use App\Models\ReportComment;
use App\Models\ReportPublication;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Support\Notify\Announcer;
use App\Support\Notify\Notifier;
use App\Support\Notify\SmsGateway;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportRelease
{
    /* ================================================================
     |  Can a parent open this report card?
     * ================================================================ */

    public static function enabled(): bool
    {
        return (bool) config('school.report_publishing', true);
    }

    /**
     * Terms before this one stay open without being published (year*10+term), or null.
     */
    private static function openBefore(): ?int
    {
        return preg_match('/^(\d{4})-([123])$/', (string) config('school.report_open_before'), $m)
            ? ((int) $m[1]) * 10 + (int) $m[2]
            : null;
    }

    public static function isOpen(int $classId, int $term, int $year): bool
    {
        if (! self::enabled()) {
            return true;
        }

        $before = self::openBefore();

        if ($before !== null && ($year * 10 + $term) < $before) {
            return true;
        }

        return ReportPublication::where('school_class_id', $classId)
            ->where('term', $term)->where('year', $year)
            ->where('status', 'published')
            ->exists();
    }

    /**
     * Report cards published for a grade, newest first.
     */
    public static function availableFor(int $classId): Collection
    {
        return ReportPublication::where('school_class_id', $classId)
            ->where('status', 'published')
            ->orderByDesc('year')->orderByDesc('term')
            ->limit(8)->get();
    }

    /**
     * A report card published for the learner's grade in the last few days.
     */
    public static function recentFor(Student $student, int $days = 30): ?ReportPublication
    {
        $classId = $student->section?->school_class_id;

        if (! $classId || ! self::enabled()) {
            return null;
        }

        return ReportPublication::where('school_class_id', $classId)
            ->where('status', 'published')
            ->where('published_at', '>=', now()->subDays($days))
            ->orderByDesc('published_at')
            ->first();
    }

    /* ================================================================
     |  Readiness: is each grade's report ready to publish?
     * ================================================================ */

    /**
     * One entry per grade, worked out in a handful of queries.
     *
     * state: ready | warn | blocked | empty
     *
     * @return Collection<int, array>
     */
    public static function overview(int $term, int $year): Collection
    {
        [$from, $to] = ReportCard::termDates($term, $year);

        $classes = SchoolClass::with('sections')->get()->sortBy('name', SORT_NATURAL)->values();

        $learners = DB::table('students as s')
            ->join('sections as sec', 'sec.id', '=', 's.section_id')
            ->where('s.status', 'active')
            ->get(['s.id', 'sec.school_class_id as class_id'])
            ->groupBy('class_id')
            ->map(fn ($g) => $g->pluck('id')->map(fn ($i) => (int) $i)->all());

        $results = DB::table('assessment_results as r')
            ->join('assessments as a', 'a.id', '=', 'r.assessment_id')
            ->where('a.term', $term)
            ->where('a.year', $year)
            ->whereNotNull('r.level')
            ->distinct()
            ->get(['r.student_id', 'a.school_class_id as class_id', 'a.subject_id'])
            ->groupBy('class_id');

        $comments = ReportComment::where('term', $term)->where('year', $year)->get()->keyBy('student_id');

        $attended = DB::table('attendance_records as ar')
            ->join('attendances as att', 'att.id', '=', 'ar.attendance_id')
            ->whereBetween('att.date', [$from->toDateString(), $to->toDateString()])
            ->distinct()
            ->pluck('ar.student_id')
            ->map(fn ($i) => (int) $i)
            ->flip();

        $assigned     = TeacherAssignment::with('subject')->get()->groupBy('school_class_id');
        $publications = ReportPublication::where('term', $term)->where('year', $year)->get()->keyBy('school_class_id');

        return $classes->map(function ($class) use ($learners, $results, $comments, $attended, $assigned, $publications) {
            $ids = $learners->get($class->id, []);
            $n   = count($ids);

            $rows        = $results->get($class->id, collect());
            $withResults = $rows->pluck('student_id')->map(fn ($i) => (int) $i)->unique()->intersect($ids)->count();
            $assessed    = $rows->pluck('subject_id')->unique();

            $unassessed = ($assigned->get($class->id) ?? collect())
                ->filter(fn ($a) => $a->subject)
                ->unique('subject_id')
                ->reject(fn ($a) => $assessed->contains($a->subject_id))
                ->map(fn ($a) => $a->subject->name)
                ->sort()->values()->all();

            $classTeacher = collect($ids)->filter(fn ($id) => filled($comments->get($id)?->class_teacher_comment))->count();
            $headTeacher  = collect($ids)->filter(fn ($id) => filled($comments->get($id)?->head_teacher_comment))->count();
            $attendance   = collect($ids)->filter(fn ($id) => $attended->has($id))->count();

            $warnings = [];
            $block    = null;

            if ($n === 0) {
                $block = 'This grade has no active learners.';
            } elseif ($withResults === 0) {
                $block = 'No results have been recorded for this grade this term.';
            } else {
                if ($withResults < $n) {
                    $warnings[] = ($n - $withResults) . ($n - $withResults === 1 ? ' learner has' : ' learners have') . ' no results this term.';
                }

                if ($unassessed) {
                    $warnings[] = 'No assessments this term in: ' . implode(', ', array_slice($unassessed, 0, 5))
                        . (count($unassessed) > 5 ? ' and ' . (count($unassessed) - 5) . ' more' : '') . '.';
                }

                if ($classTeacher < $n) {
                    $warnings[] = ($n - $classTeacher) . ' class teacher ' . ($n - $classTeacher === 1 ? 'comment is' : 'comments are') . ' missing.';
                }

                if ($headTeacher < $n) {
                    $warnings[] = ($n - $headTeacher) . ' head teacher ' . ($n - $headTeacher === 1 ? 'comment is' : 'comments are') . ' missing.';
                }

                if ($attendance === 0) {
                    $warnings[] = 'No attendance has been recorded for this term.';
                }
            }

            $publication = $publications->get($class->id);

            return [
                'class'        => $class,
                'learners'     => $n,
                'with_results' => $withResults,
                'class_teacher' => $classTeacher,
                'head_teacher' => $headTeacher,
                'attendance'   => $attendance,
                'unassessed'   => $unassessed,
                'warnings'     => $warnings,
                'block'        => $block,
                'state'        => $n === 0 ? 'empty' : ($block ? 'blocked' : ($warnings ? 'warn' : 'ready')),
                'publication'  => $publication,
                'published'    => $publication?->isPublished() ?? false,
            ];
        });
    }

    /* ================================================================
     |  Publishing
     * ================================================================ */

    /**
     * Publish grades. Grades already published are left alone.
     *
     * @param  array<int,int> $classIds
     * @return array{published: int, messages: Collection, sms: int, email: int, no_contact: int}
     */
    public static function publish(array $classIds, int $term, int $year, int $userId, bool $notify): array
    {
        return DB::transaction(function () use ($classIds, $term, $year, $userId, $notify) {
            $newly = [];

            foreach ($classIds as $classId) {
                $publication = ReportPublication::firstOrNew([
                    'school_class_id' => $classId, 'term' => $term, 'year' => $year,
                ]);

                if ($publication->exists && $publication->isPublished()) {
                    continue;
                }

                $publication->fill([
                    'status'       => 'published',
                    'learners'     => Student::where('status', 'active')
                        ->whereHas('section', fn ($q) => $q->where('school_class_id', $classId))->count(),
                    'published_at' => now(),
                    'published_by' => $userId,
                    'withdrawn_at' => null,
                    'withdrawn_by' => null,
                ])->save();

                $newly[] = $classId;

                if (config('freeze.auto_on_publish', true)) {
                    \App\Support\Freeze\Freeze::freeze((int) $classId, $term, $year, $userId, 'publish');
                }
            }

            $summary = ['published' => count($newly), 'messages' => collect(), 'sms' => 0, 'email' => 0, 'no_contact' => 0];

            if ($notify && $newly) {
                $sent = self::notify($newly, $term, $year, $userId);

                ReportPublication::whereIn('school_class_id', $newly)->where('term', $term)->where('year', $year)
                    ->update(['notified_at' => now(), 'notified_sms' => $sent['sms'], 'notified_email' => $sent['email']]);

                $summary = array_merge($summary, $sent);
            }

            return $summary;
        });
    }

    public static function withdraw(ReportPublication $publication, int $userId): void
    {
        $publication->update(['status' => 'withdrawn', 'withdrawn_at' => now(), 'withdrawn_by' => $userId]);
    }

    /* ================================================================
     |  Telling parents
     * ================================================================ */

    /**
     * Who would be told: one entry per phone number or email address.
     *
     * @return array{sms: Collection, email: Collection, no_contact: Collection}
     */
    public static function plan(Collection $students): array
    {
        $fields  = ['sms' => ['phone', 'sms'], 'email' => ['email', 'mail']];
        $targets = ['sms' => [], 'email' => []];
        $reached = [];

        foreach ($students as $student) {
            foreach (Notifier::recipients($student) as $r) {
                foreach ($fields as $channel => [$field, $flag]) {
                    if (! $r[$flag] || ! $r[$field]) {
                        continue;
                    }

                    $key = strtolower($r[$field]);

                    $targets[$channel][$key] ??= [
                        'to' => $r[$field], 'name' => $r['name'], 'user_id' => $r['user_id'],
                        'students' => [], 'learners' => [],
                    ];

                    if (! in_array($student->id, $targets[$channel][$key]['students'], true)) {
                        $targets[$channel][$key]['students'][] = $student->id;
                        $targets[$channel][$key]['learners'][] = $student->first_name;
                    }

                    $reached[$student->id] = true;
                }
            }
        }

        return [
            'sms'        => collect($targets['sms'])->values(),
            'email'      => collect($targets['email'])->values(),
            'no_contact' => $students->reject(fn ($s) => isset($reached[$s->id]))->values(),
        ];
    }

    /**
     * The text one parent receives: [email subject, body], or null if that message is switched off.
     */
    public static function compose(array $target, string $channel, int $term, int $year): ?array
    {
        $template = NotificationTemplate::forSend('report_ready', $channel);

        if (! $template->enabled) {
            return null;
        }

        // One child: straight to their report card. Several: the dashboard.
        $link = count($target['students']) === 1
            ? route('portal.report', ['student' => $target['students'][0], 'term' => $term, 'year' => $year])
            : route('dashboard');

        $vars = [
            'school'   => config('notify.school_name'),
            'parent'   => $target['name'] ?: 'Parent',
            'learners' => Announcer::names($target['learners']),
            'term'     => $term,
            'year'     => $year,
            'link'     => $link,
        ];

        $body = Notifier::render($template->body, $vars);

        return [
            $channel === 'email' ? Notifier::render($template->subject, $vars) : null,
            $channel === 'sms' ? SmsGateway::clean($body) : $body,
        ];
    }

    /**
     * Queue a "report cards are ready" message for each parent of the grades.
     *
     * @return array{messages: Collection, sms: int, email: int, no_contact: int}
     */
    public static function notify(array $classIds, int $term, int $year, ?int $by = null, bool $resend = false): array
    {
        $students = Student::with(['section.schoolClass', 'guardians'])
            ->where('status', 'active')
            ->whereHas('section', fn ($q) => $q->whereIn('school_class_id', $classIds))
            ->orderBy('first_name')->orderBy('last_name')
            ->get();

        $plan      = self::plan($students);
        $sendAfter = Notifier::sendAfterFor('report_ready');
        $sorted    = collect($classIds)->map(fn ($i) => (int) $i)->sort()->values()->all();
        $set       = md5(implode(',', $sorted));
        $stamp     = $resend ? ':r' . now()->timestamp : '';
        $created   = collect();

        foreach (['sms', 'email'] as $channel) {
            foreach ($plan[$channel] as $target) {
                $message = self::compose($target, $channel, $term, $year);

                if (! $message) {
                    continue;
                }

                try {
                    $created->push(NotificationMessage::create([
                        'type'           => 'report_ready',
                        'channel'        => $channel,
                        'recipient'      => $target['to'],
                        'recipient_name' => $target['name'],
                        'user_id'        => $target['user_id'],
                        'student_id'     => $target['students'][0],
                        'subject'        => $message[0],
                        'body'           => $message[1],
                        'status'         => 'queued',
                        'attempts'       => 0,
                        'dedupe_key'     => "report_ready:{$year}:{$term}:{$set}:{$channel}:" . md5(strtolower($target['to'])) . $stamp,
                        'payload'        => ['term' => $term, 'year' => $year, 'class_ids' => $sorted],
                        'send_after'     => $sendAfter,
                        'created_by'     => $by,
                    ]));
                } catch (UniqueConstraintViolationException) {
                    // These parents were already told about these grades
                }
            }
        }

        return [
            'messages'   => $created,
            'sms'        => $plan['sms']->count(),
            'email'      => $plan['email']->count(),
            'no_contact' => $plan['no_contact']->count(),
        ];
    }
}