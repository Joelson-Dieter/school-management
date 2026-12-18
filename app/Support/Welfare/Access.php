<?php

namespace App\Support\Welfare;

use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Models\WelfareCase;
use App\Models\WelfareConcern;
use App\Support\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Who may see what. Every welfare page asks this class, so the rules live in one place.
 */
class Access
{
    public static function head(User $u): bool { return $u->hasRole('headteacher'); }

    public static function lead(User $u): bool { return (bool) $u->safeguarding_lead; }

    /** The headteacher and the safeguarding lead see every case and concern */
    public static function top(User $u): bool { return self::head($u) || self::lead($u); }

    public static function counsellor(User $u): bool { return $u->hasRole('counsellor'); }

    /** Anyone who works in the welfare area (as opposed to a teacher raising a concern) */
    public static function team(User $u): bool { return self::top($u) || self::counsellor($u) || $u->hasRole('admin'); }

    /* ---- Cases ---- */

    public static function assigned(User $u, WelfareCase $c): bool
    {
        if ((int) $c->owner_id === (int) $u->id) {
            return true;
        }

        return $c->relationLoaded('team') ? $c->team->contains('id', $u->id) : $c->team()->where('users.id', $u->id)->exists();
    }

    public static function seesCase(User $u, WelfareCase $c): bool
    {
        if (self::top($u) || self::assigned($u, $c)) {
            return true;
        }

        // Restricted and safeguarding cases are for the case team, the lead and the headteacher only
        return $c->level === 'standard' && ($u->hasRole('admin') || self::counsellor($u));
    }

    /** Write to a case: add notes, actions and referrals */
    public static function manages(User $u, WelfareCase $c): bool
    {
        return self::top($u) || self::assigned($u, $c);
    }

    public static function mayClose(User $u, WelfareCase $c): bool
    {
        return $c->level === 'safeguarding'
            ? self::top($u)
            : (self::top($u) || (int) $c->owner_id === (int) $u->id);
    }

    public static function scope($query, User $u)
    {
        if (self::top($u)) {
            return $query;
        }

        return $query->where(function ($q) use ($u) {
            $q->where('welfare_cases.owner_id', $u->id)
              ->orWhereIn('welfare_cases.id', DB::table('welfare_case_team')->where('user_id', $u->id)->select('case_id'));

            if ($u->hasRole('admin') || self::counsellor($u)) {
                $q->orWhere('welfare_cases.level', 'standard');
            }
        });
    }

    /* ---- Concerns ---- */

    public static function seesConcern(User $u, WelfareConcern $c): bool
    {
        if ((int) $c->raised_by === (int) $u->id || self::top($u)) {
            return true;
        }

        if ($c->isVerySensitive()) {
            return false;
        }

        return $c->self_referral ? self::counsellor($u) : self::team($u);
    }

    public static function concernScope($query, User $u)
    {
        if (self::top($u)) {
            return $query;
        }

        return $query->where(function ($w) use ($u) {
            $w->where('welfare_concerns.raised_by', $u->id);

            if (self::team($u)) {
                $w->orWhere(function ($x) use ($u) {
                    $x->where('welfare_concerns.immediate_danger', false)->where('welfare_concerns.category', '!=', 'safeguarding')
                      ->when(! self::counsellor($u), fn ($y) => $y->where('welfare_concerns.self_referral', false));
                });
            }
        });
    }

    /* ---- Learners ---- */

    /** The learners this person teaches, or null when they may see them all */
    public static function learnerIds(User $u): ?Collection
    {
        if (! $u->hasRole('teacher') || self::team($u) || $u->hasAnyRole(['bursar'])) {
            return null;
        }

        $teacher = Teacher::where('user_id', $u->id)->first();

        if (! $teacher) {
            return collect();
        }

        $sections = Section::where('class_teacher_id', $teacher->id)->pluck('id');

        return Student::where('status', 'active')->where(function ($q) use ($teacher, $sections) {
            $q->whereIn('section_id', $sections);

            foreach (TeacherAssignment::where('teacher_id', $teacher->id)->get() as $a) {
                $q->orWhere(function ($w) use ($a) {
                    $w->whereHas('section', fn ($s) => $s->where('school_class_id', $a->school_class_id))
                      ->when($a->section_id, fn ($x) => $x->where('section_id', $a->section_id));
                });
            }
        })->pluck('id');
    }

    public static function mayRaiseFor(User $u, Student $s): bool
    {
        $ids = self::learnerIds($u);

        return $ids === null || $ids->contains($s->id);
    }

    /** Opening a case is recorded: who looked, never what they read */
    public static function logView(User $u, WelfareCase $c): void
    {
        if (Cache::add("welfare.view.{$u->id}.{$c->id}", 1, now()->addHour())) {
            Audit::note('case_view', "Opened welfare case {$c->number}");
        }
    }
}