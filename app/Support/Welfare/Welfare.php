<?php

namespace App\Support\Welfare;

use App\Models\Student;
use App\Models\User;
use App\Models\WelfareAction;
use App\Models\WelfareCase;
use App\Models\WelfareConcern;
use App\Models\WelfareEntry;
use App\Support\EvidenceImages;
use App\Support\ExpenseNotices;
use App\Support\LessonKit;
use App\Support\ReportCard;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Welfare
{
    private const ORDER = ['standard' => 0, 'restricted' => 1, 'safeguarding' => 2];

    /* ================================================================
     |  Numbers and levels
     * ================================================================ */

    public static function number(string $prefix, $model): string
    {
        return $prefix . '-' . $model->created_at->year . '-' . str_pad((string) $model->id, 5, '0', STR_PAD_LEFT);
    }

    public static function defaultLevel(string $category): string
    {
        return config("welfare.levels.{$category}", 'standard');
    }

    /** A case is never less confidential than its category requires */
    public static function level(?string $chosen, string $category): string
    {
        $min = self::defaultLevel($category);

        return (self::ORDER[$chosen ?? $min] ?? 0) >= self::ORDER[$min] ? ($chosen ?? $min) : $min;
    }

    public static function reviewOn(string $priority, $from = null): Carbon
    {
        return ($from ? Carbon::parse($from) : today())->copy()->addDays((int) config("welfare.review_days.{$priority}", 30));
    }

    /* ================================================================
     |  Who is told
     * ================================================================ */

    /** The headteacher and the safeguarding lead, or the administrators if neither is set up */
    public static function topUsers(): Collection
    {
        $top = User::whereNull('disabled_at')->where(fn ($q) => $q->where('safeguarding_lead', true)->orWhereHas('roles', fn ($r) => $r->where('name', 'headteacher')))->get();

        return $top->isNotEmpty() ? $top : User::role('admin')->whereNull('disabled_at')->get();
    }

    public static function counsellors(): Collection
    {
        return User::role('counsellor')->whereNull('disabled_at')->get();
    }

    private static function link(string $route, $model): string
    {
        return route($route, $model);
    }

    /* ================================================================
     |  Concerns
     * ================================================================ */

    public static function raiseConcern(Student $student, array $d, User $by, bool $self = false): WelfareConcern
    {
        $danger = ! empty($d['immediate_danger']);

        $concern = WelfareConcern::create([
            'student_id' => $student->id, 'raised_by' => $by->id, 'self_referral' => $self, 'category' => $d['category'],
            'urgency' => $danger ? 'urgent' : ($d['urgency'] ?? 'routine'), 'immediate_danger' => $danger,
            'observed_on' => $d['observed_on'] ?? today()->toDateString(), 'description' => trim($d['description']), 'status' => 'new',
        ]);

        $concern->update(['number' => self::number('CON', $concern)]);

        // Emails say only that something needs attention. No name, no details.
        if ($concern->isVerySensitive()) {
            ExpenseNotices::email(self::topUsers(), 'URGENT: a child protection concern needs your attention',
                "A concern has been raised that needs your attention now. Please open it:\n" . route('concerns.show', $concern)
                . "\n\nIf a child is in immediate danger, contact the police or call Childline Kenya on 116.");
        } else {
            $to = $self ? self::counsellors()->merge(self::topUsers()) : self::counsellors()->merge(self::topUsers());

            ExpenseNotices::email($to->unique('id'), 'A welfare concern is waiting to be reviewed',
                "A welfare concern has been raised and needs reviewing. Please open it:\n" . route('concerns.show', $concern));
        }

        return $concern;
    }

    public static function closeConcern(WelfareConcern $c, string $reason, ?string $feedback, User $by): void
    {
        $c->update(['status' => 'closed', 'closed_reason' => $reason, 'feedback' => $feedback ?: null, 'triaged_by' => $by->id, 'triaged_at' => now()]);

        self::feedbackToRaiser($c);
    }

    private static function feedbackToRaiser(WelfareConcern $c): void
    {
        if ($c->raiser && ! $c->self_referral) {
            ExpenseNotices::email(collect([$c->raiser]), 'Your welfare concern has been looked at',
                "Thank you for raising a concern. It has been reviewed by the welfare team. You can see the outcome here:\n" . route('concerns.show', $c));
        }
    }

    /* ================================================================
     |  Cases
     * ================================================================ */

    /**
     * Open a case, optionally from a concern. The case never starts below its category's level.
     */
    public static function openCase(array $d, User $by, ?WelfareConcern $concern = null): WelfareCase
    {
        $case = DB::transaction(function () use ($d, $by, $concern) {
            $student = Student::with('section')->findOrFail($d['student_id']);
            $level   = self::level($d['level'] ?? null, $d['category']);

            $case = WelfareCase::create([
                'student_id' => $student->id, 'school_class_id' => $student->section?->school_class_id, 'section_id' => $student->section_id,
                'category' => $d['category'], 'level' => $level, 'priority' => $d['priority'] ?? 'medium', 'status' => 'open',
                'summary' => trim($d['summary']), 'teacher_guidance' => filled($d['teacher_guidance'] ?? null) ? trim($d['teacher_guidance']) : null,
                'guidance_until' => $d['guidance_until'] ?? null, 'opened_on' => today(),
                'review_on' => $d['review_on'] ?? self::reviewOn($d['priority'] ?? 'medium'),
                'owner_id' => $d['owner_id'] ?? $by->id, 'concern_id' => $concern?->id, 'created_by' => $by->id,
            ]);

            $case->update(['number' => self::number('WC', $case)]);

            $team = collect((array) ($d['team'] ?? []))->map(fn ($i) => (int) $i)->reject(fn ($i) => $i === (int) $case->owner_id)->unique()->values();

            foreach ($team as $userId) {
                $case->team()->attach($userId, ['added_by' => $by->id]);
            }

            if ($concern) {
                WelfareEntry::create([
                    'case_id' => $case->id, 'type' => 'note', 'occurred_on' => $concern->observed_on, 'author_id' => $concern->raised_by ?? $by->id,
                    'body' => "Concern {$concern->number} raised on {$concern->created_at->format('j M Y')}:\n\n" . $concern->description,
                ]);

                $concern->update(['status' => 'case_opened', 'case_id' => $case->id, 'triaged_by' => $by->id, 'triaged_at' => now(),
                    'feedback' => 'Thank you. A case has been opened and the welfare team is supporting this learner.']);
            }

            return $case;
        });

        $assigned = $case->team()->get()->push($case->owner)->filter(fn ($u) => $u && (int) $u->id !== (int) $by->id)->unique('id');

        ExpenseNotices::email($assigned, 'You have been assigned to a welfare case', "You have been added to a welfare case. Please open it:\n" . route('cases.show', $case));

        if ($case->concern) {
            self::feedbackToRaiser($case->concern);
        }

        return $case;
    }

    public static function linkConcern(WelfareConcern $concern, WelfareCase $case, User $by): void
    {
        DB::transaction(function () use ($concern, $case, $by) {
            WelfareEntry::create([
                'case_id' => $case->id, 'type' => 'note', 'occurred_on' => $concern->observed_on, 'author_id' => $concern->raised_by ?? $by->id,
                'body' => "Further concern {$concern->number} raised on {$concern->created_at->format('j M Y')}:\n\n" . $concern->description,
            ]);

            $concern->update(['status' => 'case_opened', 'case_id' => $case->id, 'triaged_by' => $by->id, 'triaged_at' => now(),
                'feedback' => 'Thank you. This has been added to the support already in place for this learner.']);
        });

        self::feedbackToRaiser($concern);
    }

    public static function addEntry(WelfareCase $case, array $d, User $by, array $files = []): WelfareEntry
    {
        if ($case->status === 'closed') {
            throw new RuntimeException('This case is closed. Reopen it to add a note.');
        }

        return DB::transaction(function () use ($case, $d, $by, $files) {
            $entry = WelfareEntry::create([
                'case_id' => $case->id, 'type' => $d['type'], 'occurred_on' => $d['occurred_on'], 'minutes' => $d['minutes'] ?? null,
                'body' => trim($d['body']), 'author_id' => $by->id,
            ]);

            foreach ($files as $upload) {
                $case->files()->create(EvidenceImages::store($upload, 'welfare/' . $case->id) + ['entry_id' => $entry->id, 'uploaded_by' => $by->id]);
            }

            return $entry;
        });
    }

    public static function close(WelfareCase $case, array $d, User $by): void
    {
        if ($case->status === 'closed') {
            throw new RuntimeException('This case is already closed.');
        }

        $case->update(['status' => 'closed', 'outcome' => $d['outcome'], 'outcome_note' => trim($d['note']), 'closed_on' => today(), 'closed_by' => $by->id, 'review_on' => null]);
        $case->actions()->where('status', 'open')->update(['status' => 'cancelled']);

        WelfareEntry::create(['case_id' => $case->id, 'type' => 'review', 'occurred_on' => today(), 'author_id' => $by->id,
            'body' => 'Case closed: ' . config('welfare.outcomes.' . $d['outcome'], $d['outcome']) . ".\n\n" . trim($d['note'])]);
    }

    public static function reopen(WelfareCase $case, string $reason, User $by): void
    {
        $case->update(['status' => 'open', 'outcome' => null, 'outcome_note' => null, 'closed_on' => null, 'closed_by' => null, 'review_on' => self::reviewOn($case->priority)]);

        WelfareEntry::create(['case_id' => $case->id, 'type' => 'review', 'occurred_on' => today(), 'author_id' => $by->id, 'body' => 'Case reopened: ' . trim($reason)]);
    }

    /* ================================================================
     |  Numbers for the pages
     * ================================================================ */

    public static function snapshot(User $u): array
    {
        $cases = fn () => Access::scope(WelfareCase::query(), $u);

        return [
            'untriaged'    => Access::concernScope(WelfareConcern::query(), $u)->whereIn('status', ['new', 'reviewing'])->count(),
            'old'          => Access::concernScope(WelfareConcern::query(), $u)->where('status', 'new')->where('created_at', '<', now()->subHours((int) config('welfare.triage_hours', 48)))->count(),
            'open'         => $cases()->where('status', '!=', 'closed')->count(),
            'critical'     => $cases()->where('status', '!=', 'closed')->whereIn('priority', ['high', 'critical'])->count(),
            'reviews'      => $cases()->where('status', '!=', 'closed')->whereDate('review_on', '<=', today()->addDays(7))->count(),
            'overdue'      => $cases()->where('status', '!=', 'closed')->whereDate('review_on', '<', today())->count(),
            'my_actions'   => WelfareAction::where('assigned_to', $u->id)->where('status', 'open')->whereHas('case', fn ($q) => $q->where('status', '!=', 'closed'))->count(),
            'safeguarding' => $cases()->where('level', 'safeguarding')->where('status', '!=', 'closed')->count(),
        ];
    }

    /**
     * Counts for the board. Never names. With $suppress, 1 and 2 are hidden.
     */
    public static function report(bool $suppress): array
    {
        $show = fn ($n) => $suppress && $n > 0 && $n < 3 ? '<3' : (string) $n;

        $group = fn (string $column) => WelfareCase::selectRaw("{$column} as k, count(*) as n")->groupBy($column)->pluck('n', 'k');

        $terms = [];
        [$term, $year] = \App\Support\FeeBilling::defaultPeriod();

        for ($i = 0; $i < 6; $i++) {
            [$from, $to] = ReportCard::termDates($term, $year);

            $terms[] = [
                'label'    => "Term {$term}, {$year}",
                'concerns' => WelfareConcern::whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->count(),
                'opened'   => WelfareCase::whereBetween('opened_on', [$from->toDateString(), $to->toDateString()])->count(),
                'closed'   => WelfareCase::whereBetween('closed_on', [$from->toDateString(), $to->toDateString()])->count(),
            ];

            if ($term === 1) {
                $term = 3;
                $year--;
            } else {
                $term--;
            }
        }

        $avgClose  = WelfareCase::where('status', 'closed')->whereNotNull('closed_on')->selectRaw('avg(datediff(closed_on, opened_on)) as d')->value('d');
        $avgTriage = WelfareConcern::whereNotNull('triaged_at')->selectRaw('avg(timestampdiff(hour, created_at, triaged_at)) as h')->value('h');

        return [
            'suppress'  => $suppress,
            'show'      => $show,
            'category'  => collect(config('welfare.categories'))->map(fn ($label, $key) => ['label' => $label, 'n' => (int) ($group('category')[$key] ?? 0)])->filter(fn ($r) => $r['n'] > 0)->all(),
            'level'     => $group('level')->all(),
            'priority'  => $group('priority')->all(),
            'status'    => $group('status')->all(),
            'terms'     => array_reverse($terms),
            'total'     => WelfareCase::count(),
            'open'      => WelfareCase::where('status', '!=', 'closed')->count(),
            'overdue'   => WelfareCase::where('status', '!=', 'closed')->whereDate('review_on', '<', today())->count(),
            'avg_close' => $avgClose !== null ? round((float) $avgClose, 1) : null,
            'avg_triage' => $avgTriage !== null ? round((float) $avgTriage, 1) : null,
            'concerns'  => WelfareConcern::count(),
            'learners'  => WelfareCase::where('status', '!=', 'closed')->distinct('student_id')->count('student_id'),
        ];
    }

    /** Each term a case was opened in, for the trend. Used by the report. */
    public static function termOf($date): int
    {
        return LessonKit::term(Carbon::parse($date));
    }
}