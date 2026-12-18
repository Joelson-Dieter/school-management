<?php

namespace App\Support\Freeze;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Attendance;
use App\Models\AttendanceRecord;
use App\Models\ReportComment;
use App\Models\ReportFreeze;
use App\Models\ReportFreezeStudent;
use App\Models\Section;
use App\Models\User;
use App\Support\Audit;
use App\Support\ExpenseNotices;
use App\Support\LessonKit;
use App\Support\ReportCard;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * A published term's marks, comments and attendance cannot change without an approved correction.
 * Everything funnels through guard(), which the model events call, so no page or import can slip past.
 */
class Freeze
{
    private static array $byClass = [];
    private static array $byStudent = [];
    private static array $assessments = [];
    private static array $attendances = [];

    public static function enabled(): bool
    {
        return (bool) config('freeze.enforce', true);
    }

    /** Forget what was looked up, after anything about a freeze changes */
    public static function flush(): void
    {
        self::$byClass = self::$byStudent = self::$assessments = self::$attendances = [];
        Overrides::flush();
    }

    /* ================================================================
     |  Finding a freeze
     * ================================================================ */

    public static function forClass(int $classId, int $term, int $year): ?ReportFreeze
    {
        $key = "{$classId}:{$term}:{$year}";

        if (! array_key_exists($key, self::$byClass)) {
            self::$byClass[$key] = ReportFreeze::where('school_class_id', $classId)->where('term', $term)->where('year', $year)->whereNull('lifted_at')->first();
        }

        return self::$byClass[$key];
    }

    public static function forStudent(int $studentId, int $term, int $year): ?ReportFreeze
    {
        $key = "{$studentId}:{$term}:{$year}";

        if (! array_key_exists($key, self::$byStudent)) {
            self::$byStudent[$key] = ReportFreeze::where('term', $term)->where('year', $year)->whereNull('lifted_at')
                ->whereIn('id', ReportFreezeStudent::where('student_id', $studentId)->select('report_freeze_id'))->first();
        }

        return self::$byStudent[$key];
    }

    public static function revisionNote(int $classId, int $term, int $year): ?string
    {
        if (! config('freeze.show_revision', true)) {
            return null;
        }

        $f = self::forClass($classId, $term, $year);

        return $f && $f->revision > 1 && $f->last_changed_at ? 'Corrected on ' . $f->last_changed_at->format('d M Y') . ' (revision ' . $f->revision . ').' : null;
    }

    /* ================================================================
     |  Freezing
     * ================================================================ */

    public static function freeze(int $classId, int $term, int $year, ?int $userId, string $source = 'publish'): ReportFreeze
    {
        $existing = ReportFreeze::where('school_class_id', $classId)->where('term', $term)->where('year', $year)->first();

        if ($existing && $existing->isActive()) {
            return $existing;
        }

        $freeze = DB::transaction(function () use ($classId, $term, $year, $userId, $source, $existing) {
            [, $to] = ReportCard::termDates($term, $year);

            $freeze = $existing ?? new ReportFreeze(['school_class_id' => $classId, 'term' => $term, 'year' => $year, 'revision' => 1]);

            $freeze->fill([
                'source' => $source, 'frozen_at' => now(), 'frozen_by' => $userId, 'data_through' => $to->isFuture() ? today() : $to->copy()->startOfDay(),
                'fingerprint' => str_repeat('0', 64), 'integrity_ok' => true, 'lifted_at' => null, 'lifted_by' => null, 'lift_reason' => null,
            ])->save();

            $ids = \App\Models\Student::where('status', 'active')->whereHas('section', fn ($q) => $q->where('school_class_id', $classId))->pluck('id')
                ->merge(AssessmentResult::whereIn('assessment_id', Assessment::where('school_class_id', $classId)->where('term', $term)->where('year', $year)->select('id'))->pluck('student_id'))
                ->unique()->values();

            ReportFreezeStudent::where('report_freeze_id', $freeze->id)->delete();

            foreach ($ids->chunk(500) as $chunk) {
                ReportFreezeStudent::insert($chunk->map(fn ($id) => ['report_freeze_id' => $freeze->id, 'student_id' => $id])->all());
            }

            $freeze->update(['learners' => $ids->count(), 'fingerprint' => self::fingerprint($freeze), 'last_verified_at' => now()]);

            return $freeze;
        });

        self::flush();

        Audit::note('freeze', "Froze Term {$term}, {$year} report cards for class #{$classId} ({$source})");

        return $freeze;
    }

    /** An administrator removes a freeze that was applied by mistake. Not allowed once the report cards are published. */
    public static function lift(ReportFreeze $f, string $reason, User $by): void
    {
        $f->update(['lifted_at' => now(), 'lifted_by' => $by->id, 'lift_reason' => $reason]);
        self::flush();

        Audit::note('freeze', "Lifted the freeze on Term {$f->term}, {$f->year} report cards for class #{$f->school_class_id}: {$reason}");
    }

    /* ================================================================
     |  The fingerprint: a seal over the marks, comments and attendance
     * ================================================================ */

    public static function fingerprint(ReportFreeze $f): string
    {
        [$from] = ReportCard::termDates($f->term, $f->year);

        $ctx      = hash_init('sha256');
        $members  = DB::table('report_freeze_students')->where('report_freeze_id', $f->id)->select('student_id');
        $mine     = fn () => DB::table('assessments')->where('school_class_id', $f->school_class_id)->where('term', $f->term)->where('year', $f->year);
        $line     = fn (array $parts) => implode('|', array_map(fn ($v) => $v === null ? '' : (string) $v, $parts)) . "\n";

        foreach ($mine()->orderBy('id')->cursor() as $a) {
            hash_update($ctx, $line(['A', $a->id, $a->subject_id, $a->strand_id, $a->sub_strand_id, $a->section_id, $a->title, $a->type, $a->max_score, $a->scale, $a->assessed_on]));
        }

        foreach (DB::table('assessment_results')->whereIn('assessment_id', $mine()->select('id'))->orderBy('assessment_id')->orderBy('student_id')->cursor() as $r) {
            hash_update($ctx, $line(['R', $r->assessment_id, $r->student_id, $r->score, $r->level, $r->remarks]));
        }

        foreach (DB::table('report_comments')->whereIn('student_id', $members)->where('term', $f->term)->where('year', $f->year)->orderBy('student_id')->cursor() as $c) {
            hash_update($ctx, $line(['C', $c->student_id, $c->class_teacher_comment, $c->head_teacher_comment]));
        }

        foreach (DB::table('attendance_records as ar')->join('attendances as a', 'a.id', '=', 'ar.attendance_id')->whereIn('ar.student_id', $members)
            ->whereBetween('a.date', [$from->toDateString(), $f->data_through->toDateString()])->orderBy('ar.student_id')->orderBy('a.date')
            ->select('ar.student_id', 'a.date', 'ar.status', 'ar.remarks')->cursor() as $a) {
            hash_update($ctx, $line(['T', $a->student_id, $a->date, $a->status, $a->remarks]));
        }

        return hash_final($ctx);
    }

    /**
     * Compare the live data with the seal. A mismatch while no correction is open means data changed outside the system.
     */
    public static function verify(ReportFreeze $f, bool $alert = false): bool
    {
        $ok = hash_equals((string) $f->fingerprint, self::fingerprint($f));

        $was = $f->integrity_ok;

        $f->update(['integrity_ok' => $ok, 'last_verified_at' => now()]);

        if (! $ok && $was && $alert) {
            $f->loadMissing('schoolClass');

            Audit::note('freeze_mismatch', "Frozen report card data changed outside an approved correction: Term {$f->term}, {$f->year}, {$f->schoolClass?->name}");

            ExpenseNotices::email(User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'headteacher']))->get(),
                'Frozen report card data has changed', "The marks, comments or attendance of a frozen report card changed without an approved correction:\n" . route('freeze.show', $f));
        }

        return $ok;
    }

    /** Accept the data as it is now, after a mismatch has been looked into */
    public static function rebaseline(ReportFreeze $f, string $reason, User $by): void
    {
        $f->update(['fingerprint' => self::fingerprint($f), 'integrity_ok' => true, 'revision' => $f->revision + 1, 'last_changed_at' => now(), 'last_verified_at' => now()]);
        self::flush();

        Audit::note('override', "Accepted the current data for Term {$f->term}, {$f->year} report cards (class #{$f->school_class_id}): {$reason}");
    }

    /* ================================================================
     |  The guard. The model events call this before anything is saved.
     * ================================================================ */

    public static function guard(Model $model, string $action): void
    {
        if (! self::enabled()) {
            return;
        }

        $hits = match (true) {
            $model instanceof Assessment       => self::assessmentHits($model, $action),
            $model instanceof AssessmentResult => self::resultHits($model, $action),
            $model instanceof ReportComment    => self::commentHits($model, $action),
            $model instanceof Attendance       => self::attendanceHits($model, $action),
            $model instanceof AttendanceRecord => self::recordHits($model, $action),
            default                            => [],
        };

        if (! $hits) {
            return;
        }

        $user = auth()->user();

        foreach ($hits as [$freeze, $kind, $studentId]) {
            $override = $user ? Overrides::usable($freeze, $kind, $studentId, $user) : null;

            if (! $override) {
                self::deny($freeze, $kind);
            }

            Overrides::record($override, $freeze, $kind, $action, $studentId, $model, $user);
        }
    }

    private static function assessmentHits(Assessment $m, string $action): array
    {
        $pairs = [];

        if ($action === 'updated') {
            if (! $m->isDirty()) {
                return [];
            }

            $pairs[] = [$m->getOriginal('school_class_id'), $m->getOriginal('term'), $m->getOriginal('year')];
        }

        $pairs[] = [$m->school_class_id, $m->term, $m->year];

        $hits = [];

        foreach (collect($pairs)->unique(fn ($p) => implode(':', $p)) as [$class, $term, $year]) {
            if ($class && ($f = self::forClass((int) $class, (int) $term, (int) $year))) {
                $hits[] = [$f, 'marks', null];
            }
        }

        return $hits;
    }

    private static function resultHits(AssessmentResult $m, string $action): array
    {
        if ($action === 'updated' && ! $m->isDirty()) {
            return [];
        }

        $a = self::$assessments[$m->assessment_id] ??= Assessment::find($m->assessment_id);

        $f = $a ? self::forClass((int) $a->school_class_id, (int) $a->term, (int) $a->year) : null;

        return $f ? [[$f, 'marks', (int) $m->student_id]] : [];
    }

    private static function commentHits(ReportComment $m, string $action): array
    {
        if ($action === 'updated' && ! $m->isDirty()) {
            return [];
        }

        $f = self::forStudent((int) $m->student_id, (int) $m->term, (int) $m->year);

        return $f ? [[$f, 'comments', (int) $m->student_id]] : [];
    }

    private static function attendanceHits(Attendance $m, string $action): array
    {
        // Only "who took it" changes on a day that already exists
        if ($action === 'updated' && ! array_diff(array_keys($m->getDirty()), ['taken_by', 'updated_at'])) {
            return [];
        }

        $date  = Carbon::parse($m->date);
        $class = Section::find($m->section_id)?->school_class_id;
        $f     = $class ? self::forClass((int) $class, LessonKit::term($date), $date->year) : null;

        return $f && $date->toDateString() <= $f->data_through->toDateString() ? [[$f, 'attendance', null]] : [];
    }

    private static function recordHits(AttendanceRecord $m, string $action): array
    {
        if ($action === 'updated' && ! $m->isDirty()) {
            return [];
        }

        $a = self::$attendances[$m->attendance_id] ??= Attendance::find($m->attendance_id);

        if (! $a) {
            return [];
        }

        $date = Carbon::parse($a->date);
        $f    = self::forStudent((int) $m->student_id, LessonKit::term($date), $date->year);

        return $f && $date->toDateString() <= $f->data_through->toDateString() ? [[$f, 'attendance', (int) $m->student_id]] : [];
    }

    private static function deny(ReportFreeze $f, string $kind): never
    {
        $f->loadMissing('schoolClass');

        $what = ['marks' => 'marks and assessments', 'comments' => 'report comments', 'attendance' => 'attendance'][$kind] ?? 'data';
        $msg  = "The Term {$f->term}, {$f->year} report cards for {$f->schoolClass?->name} are frozen, so these {$what} cannot be changed. "
            . 'To correct them, ask for an approved correction under Report Freeze.';

        if (app()->runningInConsole()) {
            throw new FrozenDataException($msg);
        }

        if (request()->expectsJson()) {
            throw new HttpResponseException(response()->json(['message' => $msg], 423));
        }

        throw new HttpResponseException(redirect()->back()->withInput()->with('error', $msg));
    }
}