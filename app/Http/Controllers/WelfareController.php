<?php

namespace App\Http\Controllers;

use App\Models\LearnerWelfareProfile;
use App\Models\Student;
use App\Models\User;
use App\Models\WelfareAction;
use App\Models\WelfareCase;
use App\Models\WelfareConcern;
use App\Support\Audit;
use App\Support\Welfare\Access;
use App\Support\Welfare\Welfare;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WelfareController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! Access::team($user)) {
            return redirect()->route('concerns.mine');
        }

        return view('welfare.index', [
            'stats'     => Welfare::snapshot($user),
            'untriaged' => Access::concernScope(WelfareConcern::with('student.section.schoolClass'), $user)->where('status', 'new')->orderBy('created_at')->limit(6)->get(),
            'reviews'   => Access::scope(WelfareCase::with('student'), $user)->where('status', '!=', 'closed')->whereDate('review_on', '<=', today()->addDays(7))->orderBy('review_on')->limit(8)->get(),
            'actions'   => WelfareAction::with('case.student')->where('assigned_to', $user->id)->where('status', 'open')->whereHas('case', fn ($q) => $q->where('status', '!=', 'closed'))->orderBy('due_on')->limit(8)->get(),
            'noLead'    => ! User::where('safeguarding_lead', true)->whereNull('disabled_at')->exists(),
            'isTop'     => Access::top($user),
        ]);
    }

    /* ================================================================
     |  A learner's welfare profile
     * ================================================================ */

    public function profile(Request $request, Student $student): View
    {
        $user = $request->user();

        abort_unless(Access::team($user) || Access::mayRaiseFor($user, $student), 403);

        $student->load('section.schoolClass');
        $profile = LearnerWelfareProfile::firstOrNew(['student_id' => $student->id]);
        $team    = Access::team($user);

        return view('welfare.profile', [
            'student' => $student, 'profile' => $profile, 'team' => $team, 'canEdit' => $team,
            'cases'   => $team ? Access::scope(WelfareCase::where('student_id', $student->id), $user)->orderByDesc('opened_on')->get() : collect(),
        ]);
    }

    public function saveProfile(Request $request, Student $student): RedirectResponse
    {
        $d = $request->validate([
            'allergies' => ['nullable', 'string', 'max:1500'], 'conditions' => ['nullable', 'string', 'max:1500'], 'medication' => ['nullable', 'string', 'max:1500'],
            'doctor' => ['nullable', 'string', 'max:300'], 'emergency_name' => ['nullable', 'string', 'max:120'], 'emergency_phone' => ['nullable', 'string', 'max:40'],
            'accommodations' => ['nullable', 'string', 'max:2000'], 'collection_restrictions' => ['nullable', 'string', 'max:1500'],
            'special_needs' => ['nullable', 'string', 'max:150'], 'lives_with' => ['nullable', 'in:both_parents,mother,father,relative,guardian,institution,other'],
            'orphan_status' => ['required', 'in:none,single,double'], 'restricted_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $clean = collect($d)->map(fn ($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v))->all();

        LearnerWelfareProfile::updateOrCreate(['student_id' => $student->id], $clean + ['vulnerable' => $request->boolean('vulnerable'), 'updated_by' => $request->user()->id]);

        return back()->with('success', 'Welfare profile saved.');
    }

    /* ================================================================
     |  What a teacher may know about their learners
     * ================================================================ */

    public function guidance(Request $request): View
    {
        $user = $request->user();
        $ids  = Access::learnerIds($user);

        $profiles = LearnerWelfareProfile::with('student.section.schoolClass')
            ->whereHas('student', fn ($q) => $q->where('status', 'active')->when($ids !== null, fn ($w) => $w->whereIn('id', $ids)))->get()
            ->filter(fn ($p) => $p->hasTeacherInfo());

        $cases = WelfareCase::with('student.section.schoolClass')->whereIn('status', ['open', 'monitoring'])->whereNotNull('teacher_guidance')
            ->where(fn ($q) => $q->whereNull('guidance_until')->orWhereDate('guidance_until', '>=', today()))
            ->when($ids !== null, fn ($q) => $q->whereIn('student_id', $ids))->get();

        // One card per learner. Only the safe fields: never the case, its category or its level.
        $learners = [];

        foreach ($profiles as $p) {
            $learners[$p->student_id] = ['student' => $p->student, 'profile' => $p, 'guidance' => []];
        }

        foreach ($cases as $c) {
            $learners[$c->student_id] ??= ['student' => $c->student, 'profile' => null, 'guidance' => []];
            $learners[$c->student_id]['guidance'][] = $c->teacher_guidance;
        }

        return view('welfare.guidance', ['learners' => collect($learners)->sortBy(fn ($l) => $l['student']->first_name)->values()]);
    }

    /* ================================================================
     |  Attendance watchlist
     * ================================================================ */

    public function watchlist(): View
    {
        $min = (int) config('welfare.absence_threshold', 4);

        $rows = DB::table('attendance_records as ar')->join('attendances as a', 'a.id', '=', 'ar.attendance_id')->join('students as s', 's.id', '=', 'ar.student_id')
            ->where('ar.status', 'absent')->whereDate('a.date', '>=', today()->subDays(30))->where('s.status', 'active')
            ->whereNotIn('s.id', WelfareCase::where('category', 'attendance')->where('status', '!=', 'closed')->select('student_id'))
            ->groupBy('s.id')->havingRaw('count(*) >= ?', [$min])->selectRaw('s.id as id, count(*) as absences, max(a.date) as last_absent')->orderByDesc('absences')->limit(60)->get();

        $students = Student::with('section.schoolClass')->whereIn('id', $rows->pluck('id'))->get()->keyBy('id');

        return view('welfare.watchlist', ['rows' => $rows, 'students' => $students, 'min' => $min]);
    }

    /* ================================================================
     |  Reports for the board
     * ================================================================ */

    public function reports(Request $request): View
    {
        return view('welfare.reports', ['r' => Welfare::report($request->boolean('exact') ? false : true)]);
    }

    /* ================================================================
     |  The welfare team
     * ================================================================ */

    public function team(): View
    {
        return view('welfare.team', [
            'users' => User::role(['admin', 'headteacher', 'teacher', 'bursar', 'counsellor'])->whereNull('disabled_at')->with('roles')->orderBy('name')->get(),
        ]);
    }

    public function saveTeam(Request $request): RedirectResponse
    {
        $members = array_map('intval', (array) $request->input('members', []));
        $leads   = array_map('intval', (array) $request->input('leads', []));

        foreach (User::role(['admin', 'headteacher', 'teacher', 'bursar', 'counsellor'])->whereNull('disabled_at')->get() as $user) {
            $lead   = in_array($user->id, $leads, true);
            $member = $lead || in_array($user->id, $members, true);   // a safeguarding lead is always on the team

            if ($member && ! $user->hasRole('counsellor')) {
                $user->assignRole('counsellor');
            } elseif (! $member && $user->hasRole('counsellor')) {
                $user->removeRole('counsellor');
            }

            if ((bool) $user->safeguarding_lead !== $lead) {
                $user->forceFill(['safeguarding_lead' => $lead])->save();
            }
        }

        Audit::note('roles', 'Updated the welfare team and the designated safeguarding lead');

        return back()->with('success', 'Welfare team saved.');
    }

    /* ================================================================
     |  Finding a learner (for the concern and case forms)
     * ================================================================ */

    public function learners(Request $request)
    {
        $q   = trim((string) $request->input('q'));
        $ids = Access::learnerIds($request->user());

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Student::with('section.schoolClass')->where('status', 'active')->when($ids !== null, fn ($w) => $w->whereIn('id', $ids))
                ->where(fn ($w) => $w->where('first_name', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%")->orWhere('admission_no', 'like', "%{$q}%")
                    ->orWhereRaw("concat(first_name, ' ', last_name) like ?", ["%{$q}%"]))
                ->orderBy('first_name')->limit(12)->get()
                ->map(fn ($s) => ['id' => $s->id, 'label' => $s->full_name . ' (' . $s->admission_no . ') · ' . trim(($s->section?->schoolClass?->name ?? '') . ' ' . ($s->section?->name ?? ''))])
        );
    }
}