<?php

namespace App\Support\Freeze;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Attendance;
use App\Models\AttendanceRecord;
use App\Models\ReportComment;
use App\Models\ReportFreeze;
use App\Models\ReportFreezeChange;
use App\Models\ReportOverride;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Support\Audit;
use App\Support\ExpenseNotices;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Overrides
{
    private static array $open = [];
    private static array $names = [];

    public static function flush(): void
    {
        self::$open = [];
    }

    private static function approvers()
    {
        return User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'headteacher']))->get();
    }

    /* ================================================================
     |  Who may ask, and who may use an open correction
     * ================================================================ */

    public static function canRequest(User $u, ReportFreeze $f): bool
    {
        if ($u->hasAnyRole(['admin', 'headteacher'])) {
            return true;
        }

        $teacher = Teacher::where('user_id', $u->id)->first();

        return $teacher && (Section::where('school_class_id', $f->school_class_id)->where('class_teacher_id', $teacher->id)->exists()
            || TeacherAssignment::where('teacher_id', $teacher->id)->where('school_class_id', $f->school_class_id)->exists());
    }

    /** The open correction that lets this person change this kind of data, or null */
    public static function usable(ReportFreeze $f, string $kind, ?int $studentId, User $by): ?ReportOverride
    {
        $key = $f->id . ':' . $by->id;

        self::$open[$key] ??= ReportOverride::where('report_freeze_id', $f->id)->where('status', 'approved')->where('starts_at', '<=', now())->where('expires_at', '>', now())
            ->orderByDesc('id')->get()->filter(fn ($o) => (int) $o->requested_by === (int) $by->id || $by->hasAnyRole(['admin', 'headteacher']))->values();

        return self::$open[$key]->first(fn ($o) => self::covers($o, $kind, $studentId));
    }

    private static function covers(ReportOverride $o, string $kind, ?int $studentId): bool
    {
        if (! ['marks' => $o->scope_marks, 'comments' => $o->scope_comments, 'attendance' => $o->scope_attendance][$kind]) {
            return false;
        }

        // One learner: only that learner's own marks, comments and attendance
        return $o->student_id === null || ($studentId !== null && (int) $studentId === (int) $o->student_id);
    }

    /* ================================================================
     |  Asking, deciding, finishing
     * ================================================================ */

    public static function request(ReportFreeze $f, array $d, User $by): ReportOverride
    {
        if (! self::canRequest($by, $f)) {
            throw new RuntimeException('You can ask for a correction only for a grade you teach.');
        }

        if (ReportOverride::where('report_freeze_id', $f->id)->whereIn('status', ['requested', 'approved'])->exists()) {
            throw new RuntimeException('There is already a correction open or waiting for this grade and term. Finish or cancel it first.');
        }

        $o = ReportOverride::create([
            'report_freeze_id' => $f->id, 'student_id' => $d['student_id'] ?? null, 'requested_by' => $by->id, 'reason' => trim($d['reason']),
            'scope_marks' => ! empty($d['marks']), 'scope_comments' => ! empty($d['comments']), 'scope_attendance' => ! empty($d['attendance']),
            'days' => min((int) $d['days'], (int) config('freeze.max_days', 14)), 'status' => 'requested', 'requested_at' => now(),
        ]);

        $f->loadMissing('schoolClass');

        ExpenseNotices::email(self::approvers()->reject(fn ($u) => $u->id === $by->id), 'A report card correction needs your approval',
            "A correction was requested for the Term {$f->term}, {$f->year} report cards of {$f->schoolClass?->name}:\n" . route('freeze.override', $o));

        Audit::note('override', "Requested a correction to Term {$f->term}, {$f->year} report cards ({$f->schoolClass?->name}): {$o->reason}");

        return $o;
    }

    public static function approve(ReportOverride $o, User $by, ?string $note): ReportOverride
    {
        if ($o->status !== 'requested') {
            throw new RuntimeException('This request has already been decided.');
        }

        if ((int) $o->requested_by === (int) $by->id && ! $by->hasRole('admin')) {
            throw new RuntimeException('Someone else must approve a correction you asked for.');
        }

        $f = $o->freeze;

        // Was the data intact when the window opens? If not, say so.
        $intact = hash_equals((string) $f->fingerprint, Freeze::fingerprint($f));

        $o->update(['status' => 'approved', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note, 'starts_at' => now(),
            'expires_at' => now()->addDays(min((int) $o->days, (int) config('freeze.max_days', 14))), 'integrity_ok' => $intact]);

        self::flush();

        if (! $intact) {
            $f->update(['integrity_ok' => false]);
            Audit::note('freeze_mismatch', "Data in a frozen term had changed before a correction was approved (Term {$f->term}, {$f->year}, class #{$f->school_class_id})");
        }

        if ($o->requester) {
            ExpenseNotices::email(collect([$o->requester]), 'Your report card correction was approved', "You can now make the changes until {$o->expires_at->format('d M Y, H:i')}:\n" . route('freeze.override', $o));
        }

        Audit::note('override', "Approved a correction to Term {$f->term}, {$f->year} report cards (class #{$f->school_class_id}) until {$o->expires_at->format('d M Y H:i')}");

        return $o->refresh();
    }

    public static function reject(ReportOverride $o, User $by, string $note): void
    {
        if ($o->status !== 'requested') {
            throw new RuntimeException('This request has already been decided.');
        }

        $o->update(['status' => 'rejected', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);

        if ($o->requester) {
            ExpenseNotices::email(collect([$o->requester]), 'Your report card correction was not approved', "Reason: {$note}\n" . route('freeze.override', $o));
        }
    }

    public static function cancel(ReportOverride $o): void
    {
        if ($o->status !== 'requested') {
            throw new RuntimeException('Only a request that has not been decided can be cancelled.');
        }

        $o->update(['status' => 'cancelled']);
    }

    /**
     * Finish a correction: seal the data again and move the grade's revision on if anything changed.
     */
    public static function close(ReportOverride $o, ?User $by, ?string $note, bool $expired = false): ReportOverride
    {
        if ($o->status !== 'approved') {
            throw new RuntimeException('This correction is not open.');
        }

        DB::transaction(function () use ($o, $by, $note, $expired) {
            $changes  = ReportFreezeChange::where('report_override_id', $o->id);
            $count    = (clone $changes)->count();
            $learners = (clone $changes)->whereNotNull('student_id')->distinct()->count('student_id');

            $o->update(['status' => $expired ? 'expired' : 'closed', 'closed_at' => now(), 'closed_by' => $by?->id, 'close_note' => $note, 'changes_count' => $count, 'learners_count' => $learners]);

            $f = $o->freeze;
            $f->update(['fingerprint' => Freeze::fingerprint($f), 'integrity_ok' => true, 'last_verified_at' => now(),
                'revision' => $f->revision + ($count > 0 ? 1 : 0), 'last_changed_at' => $count > 0 ? now() : $f->last_changed_at]);
        });

        self::flush();
        Freeze::flush();

        $f = $o->freeze->loadMissing('schoolClass');

        ExpenseNotices::email(self::approvers(), 'A report card correction was finished',
            "{$o->changes_count} change(s) to {$o->learners_count} learner(s) in Term {$f->term}, {$f->year}, {$f->schoolClass?->name}. The grade is now at revision {$f->revision}.\n" . route('freeze.override', $o));

        Audit::note('override', "Finished a correction to Term {$f->term}, {$f->year} report cards (class #{$f->school_class_id}): {$o->changes_count} change(s)");

        return $o->refresh();
    }

    /** Close corrections whose window has passed */
    public static function expireDue(): int
    {
        $n = 0;

        foreach (ReportOverride::where('status', 'approved')->where('expires_at', '<=', now())->get() as $o) {
            self::close($o, null, 'The window ended.', true);
            $n++;
        }

        return $n;
    }

    /* ================================================================
     |  Recording each change made during a correction
     * ================================================================ */

    public static function record(ReportOverride $o, ReportFreeze $f, string $kind, string $action, ?int $studentId, Model $m, ?User $by): void
    {
        $keys = match (true) {
            $m instanceof AssessmentResult => ['score', 'level', 'remarks'],
            $m instanceof ReportComment    => ['class_teacher_comment', 'head_teacher_comment'],
            $m instanceof AttendanceRecord => ['status', 'remarks'],
            $m instanceof Assessment       => ['title', 'type', 'term', 'year', 'school_class_id', 'section_id', 'subject_id', 'max_score', 'scale', 'assessed_on'],
            default                        => ['section_id', 'date'],
        };

        $clip = fn (array $a) => collect($a)->map(fn ($v) => is_string($v) ? mb_substr($v, 0, 500) : $v)->all();

        if ($action === 'created') {
            $old = [];
            $new = Arr::only($m->getAttributes(), $keys);
        } elseif ($action === 'deleted') {
            $old = Arr::only($m->getAttributes(), $keys);
            $new = [];
        } else {
            $dirty = Arr::only($m->getDirty(), $keys);
            $old   = collect($dirty)->mapWithKeys(fn ($v, $k) => [$k => $m->getOriginal($k)])->all();
            $new   = $dirty;
        }

        ReportFreezeChange::create([
            'report_override_id' => $o->id, 'report_freeze_id' => $f->id, 'student_id' => $studentId, 'kind' => $kind, 'action' => $action,
            'summary' => mb_substr(self::summary($m, $action), 0, 300), 'old_values' => $clip($old), 'new_values' => $clip($new), 'user_id' => $by?->id,
        ]);
    }

    private static function student(?int $id): string
    {
        return $id ? (self::$names['s' . $id] ??= (Student::find($id)?->full_name ?? "learner #{$id}")) : '';
    }

    private static function summary(Model $m, string $action): string
    {
        $verb = ['created' => 'Added', 'updated' => 'Changed', 'deleted' => 'Removed'][$action] ?? $action;

        return match (true) {
            $m instanceof AssessmentResult => "{$verb} mark for " . self::student($m->student_id) . ' in ' . (self::$names['a' . $m->assessment_id] ??= (Assessment::find($m->assessment_id)?->title ?? 'an assessment')),
            $m instanceof ReportComment    => "{$verb} comment for " . self::student($m->student_id),
            $m instanceof AttendanceRecord => "{$verb} attendance for " . self::student($m->student_id) . ' on ' . (Attendance::find($m->attendance_id)?->date?->format('d M Y') ?? 'a day'),
            $m instanceof Assessment       => "{$verb} assessment: {$m->title}",
            $m instanceof Attendance       => "{$verb} attendance day " . \Carbon\Carbon::parse($m->date)->format('d M Y'),
            default                        => $verb,
        };
    }
}