<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Models\WelfareAction;
use App\Models\WelfareCase;
use App\Models\WelfareConcern;
use App\Models\WelfareFile;
use App\Models\WelfareReferral;
use App\Support\Audit;
use App\Support\Statement\PdfRenderer;
use App\Support\Statement\Statements;
use App\Support\Welfare\Access;
use App\Support\Welfare\Welfare;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class CaseController extends Controller
{
    /* ================================================================
     |  The list
     * ================================================================ */

    public function index(Request $request): View
    {
        $user = $request->user();

        $cases = Access::scope(WelfareCase::with(['student.section.schoolClass', 'owner']), $user)
            ->when($request->input('status') === 'open', fn ($q) => $q->where('status', '!=', 'closed'), fn ($q) => $q->when($request->input('status'), fn ($w, $s) => $w->where('status', $s)))
            ->when($request->input('level'), fn ($q, $v) => $q->where('level', $v))
            ->when($request->input('category'), fn ($q, $v) => $q->where('category', $v))
            ->when($request->input('priority'), fn ($q, $v) => $q->where('priority', $v))
            ->when($request->boolean('mine'), fn ($q) => $q->where(fn ($w) => $w->where('owner_id', $user->id)->orWhereIn('welfare_cases.id', DB::table('welfare_case_team')->where('user_id', $user->id)->select('case_id'))))
            ->when($request->boolean('review'), fn ($q) => $q->where('status', '!=', 'closed')->whereDate('review_on', '<=', today()->addDays(7)))
            ->when($request->input('q'), function ($q, $s) {
                $q->where(fn ($w) => $w->where('welfare_cases.number', 'like', "%{$s}%")->orWhereHas('student', fn ($st) => $st
                    ->where('first_name', 'like', "%{$s}%")->orWhere('last_name', 'like', "%{$s}%")->orWhere('admission_no', 'like', "%{$s}%")));
            })
            ->orderByRaw("field(priority, 'critical', 'high', 'medium', 'low')")->orderBy('review_on')->paginate(20)->withQueryString();

        return view('welfare.cases.index', ['cases' => $cases, 'stats' => Welfare::snapshot($user)]);
    }

    /* ================================================================
     |  Opening a case
     * ================================================================ */

    public function create(Request $request): View
    {
        $user    = $request->user();
        $concern = $request->filled('concern') ? WelfareConcern::with('student.section.schoolClass')->find($request->input('concern')) : null;

        if ($concern) {
            abort_unless(Access::seesConcern($user, $concern), 404);
        }

        $student = $concern?->student ?? ($request->filled('student') ? Student::with('section.schoolClass')->find($request->input('student')) : null);

        return view('welfare.cases.form', [
            'concern' => $concern, 'student' => $student, 'category' => $concern?->category ?? $request->input('category'),
            'team'    => $this->teamUsers(), 'isTop' => Access::top($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $d = $request->validate([
            'student_id'       => ['required', 'exists:students,id'],
            'concern_id'       => ['nullable', 'exists:welfare_concerns,id'],
            'category'         => ['required', Rule::in(array_keys(config('welfare.categories')))],
            'level'            => ['required', Rule::in(['standard', 'restricted', 'safeguarding'])],
            'priority'         => ['required', Rule::in(array_keys(config('welfare.review_days')))],
            'summary'          => ['required', 'string', 'min:10', 'max:6000'],
            'teacher_guidance' => ['nullable', 'string', 'max:1500'],
            'guidance_until'   => ['nullable', 'date', 'after:today'],
            'review_on'        => ['nullable', 'date', 'after_or_equal:today'],
            'owner_id'         => ['nullable', 'exists:users,id'],
            'team'             => ['nullable', 'array'],
            'team.*'           => ['exists:users,id'],
        ], ['summary.min' => 'Write a short summary of the situation.', 'student_id.required' => 'Choose the learner.']);

        $concern = ! empty($d['concern_id']) ? WelfareConcern::find($d['concern_id']) : null;

        if ($concern) {
            abort_unless(Access::seesConcern($user, $concern) && (int) $concern->student_id === (int) $d['student_id'], 403);
        }

        // A case that touches child protection can only be started by the lead, the headteacher or the person who raised the concern
        if ($d['category'] === 'safeguarding' && ! Access::top($user)) {
            abort(403, 'A safeguarding case is opened by the safeguarding lead or the headteacher.');
        }

        $case = Welfare::openCase($d, $user, $concern);

        return redirect()->route('cases.show', $case)->with('success', "Case {$case->number} opened. The first review is on " . $case->review_on->format('d M Y') . '.');
    }

    /* ================================================================
     |  One case
     * ================================================================ */

    public function show(Request $request, WelfareCase $case): View
    {
        $user = $request->user();

        abort_unless(Access::seesCase($user, $case), 404);

        Access::logView($user, $case);

        $case->load(['student.section.schoolClass', 'owner', 'team', 'closer', 'concern.raiser',
            'entries' => fn ($q) => $q->with(['author', 'files'])->orderByDesc('occurred_on')->orderByDesc('id'),
            'actions' => fn ($q) => $q->with('assignee')->orderByRaw("field(status, 'open', 'done', 'cancelled')")->orderBy('due_on'),
            'referrals', 'files']);

        $student = $case->student;
        $profile = \App\Models\LearnerWelfareProfile::where('student_id', $student->id)->first();

        return view('welfare.cases.show', [
            'case'     => $case, 'student' => $student, 'profile' => $profile,
            'manages'  => Access::manages($user, $case),
            'canClose' => Access::mayClose($user, $case),
            'isTop'    => Access::top($user),
            'team'     => $this->teamUsers(),
            'others'   => $case->student_id ? WelfareCase::where('student_id', $case->student_id)->where('id', '!=', $case->id)->count() : 0,
            'groups'   => DB::table('remedial_members as m')->join('remedial_groups as g', 'g.id', '=', 'm.remedial_group_id')->where('m.student_id', $student->id)->whereIn('g.status', ['planned', 'active'])->where('m.status', 'supported')->pluck('g.name'),
            'absences' => DB::table('attendance_records as ar')->join('attendances as a', 'a.id', '=', 'ar.attendance_id')->where('ar.student_id', $student->id)->where('ar.status', 'absent')->whereDate('a.date', '>=', today()->subDays(30))->count(),
            'finance'  => $user->hasAnyRole(['admin', 'headteacher', 'bursar']) ? round((float) DB::table('invoices')->where('student_id', $student->id)->where('status', '!=', 'void')->selectRaw('sum(greatest(total - paid, 0)) as o')->value('o'), 2) : null,
            'helplines' => config('welfare.helplines'),
        ]);
    }

    public function update(Request $request, WelfareCase $case): RedirectResponse
    {
        $user = $request->user();

        abort_unless(Access::seesCase($user, $case) && Access::manages($user, $case), 403);

        $d = $request->validate([
            'priority'         => ['required', Rule::in(array_keys(config('welfare.review_days')))],
            'level'            => ['required', Rule::in(['standard', 'restricted', 'safeguarding'])],
            'status'           => ['required', Rule::in(['open', 'monitoring'])],
            'summary'          => ['required', 'string', 'min:10', 'max:6000'],
            'teacher_guidance' => ['nullable', 'string', 'max:1500'],
            'guidance_until'   => ['nullable', 'date'],
            'review_on'        => ['nullable', 'date'],
        ]);

        // Confidentiality can be raised by the case team, but only the headteacher or lead can lower it
        $order = ['standard' => 0, 'restricted' => 1, 'safeguarding' => 2];
        $level = Welfare::level($d['level'], $case->category);

        if ($order[$level] < $order[$case->level] && ! Access::top($user)) {
            $level = $case->level;
        }

        abort_if($case->status === 'closed', 403);

        $case->update([
            'priority' => $d['priority'], 'level' => $level, 'status' => $d['status'], 'summary' => trim($d['summary']),
            'teacher_guidance' => filled($d['teacher_guidance'] ?? null) ? trim($d['teacher_guidance']) : null,
            'guidance_until' => $d['guidance_until'] ?? null, 'review_on' => $d['review_on'] ?? $case->review_on,
        ]);

        return back()->with('success', 'Case updated.');
    }

    public function team(Request $request, WelfareCase $case): RedirectResponse
    {
        $user = $request->user();

        abort_unless(Access::top($user) || (int) $case->owner_id === (int) $user->id, 403);

        $d = $request->validate(['owner_id' => ['nullable', 'exists:users,id'], 'team' => ['nullable', 'array'], 'team.*' => ['exists:users,id']]);

        $owner = (int) ($d['owner_id'] ?? $case->owner_id);
        $ids   = collect((array) ($d['team'] ?? []))->map(fn ($i) => (int) $i)->reject(fn ($i) => $i === $owner)->unique()->values();
        $new   = $ids->diff($case->team()->pluck('users.id'))->when($owner !== (int) $case->owner_id, fn ($c) => $c->push($owner));

        $case->update(['owner_id' => $owner]);
        $case->team()->syncWithPivotValues($ids->all(), ['added_by' => $user->id]);

        \App\Support\ExpenseNotices::email(User::whereIn('id', $new)->get(), 'You have been assigned to a welfare case', "You have been added to a welfare case. Please open it:\n" . route('cases.show', $case));

        return back()->with('success', 'Case team updated.');
    }

    /* ================================================================
     |  The case log, actions and referrals
     * ================================================================ */

    public function entry(Request $request, WelfareCase $case): RedirectResponse
    {
        $user = $request->user();

        abort_unless(Access::seesCase($user, $case) && Access::manages($user, $case), 403);

        $d = $request->validate([
            'type'        => ['required', Rule::in(array_keys(config('welfare.entry_types')))],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'minutes'     => ['nullable', 'integer', 'min:1', 'max:600'],
            'body'        => ['required', 'string', 'min:3', 'max:6000'],
            'files'       => ['nullable', 'array', 'max:' . (int) config('welfare.max_files')],
            'files.*'     => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:' . ((int) config('welfare.max_file_mb') * 1024)],
        ], ['files.*.mimes' => 'Documents must be photos (JPG, PNG, WebP) or PDFs.']);

        try {
            Welfare::addEntry($case, $d, $user, array_values(array_filter((array) $request->file('files', []))));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Note added to the record. Notes cannot be changed afterwards. If something is wrong, add a correction.');
    }

    public function action(Request $request, WelfareCase $case): RedirectResponse
    {
        $user = $request->user();

        abort_unless(Access::seesCase($user, $case) && Access::manages($user, $case), 403);

        $d = $request->validate(['title' => ['required', 'string', 'max:200'], 'assigned_to' => ['nullable', 'exists:users,id'], 'due_on' => ['nullable', 'date', 'after_or_equal:today']]);

        $action = $case->actions()->create(['title' => trim($d['title']), 'assigned_to' => $d['assigned_to'] ?? $user->id, 'due_on' => $d['due_on'] ?? null, 'created_by' => $user->id]);

        if ($action->assigned_to && (int) $action->assigned_to !== (int) $user->id) {
            \App\Support\ExpenseNotices::email(User::where('id', $action->assigned_to)->get(), 'A welfare action has been assigned to you', "Please open the case:\n" . route('cases.show', $case));
        }

        return back()->with('success', 'Action added.');
    }

    public function actionDone(Request $request, WelfareAction $action): RedirectResponse
    {
        $case = $action->case;

        abort_unless(Access::seesCase($request->user(), $case) && (Access::manages($request->user(), $case) || (int) $action->assigned_to === (int) $request->user()->id), 403);

        $action->update(['status' => 'done', 'done_at' => now(), 'done_by' => $request->user()->id]);

        return back()->with('success', 'Action completed.');
    }

    public function referral(Request $request, WelfareCase $case): RedirectResponse
    {
        $user = $request->user();

        abort_unless(Access::seesCase($user, $case) && Access::manages($user, $case), 403);

        $case->referrals()->create($this->referralData($request) + ['created_by' => $user->id]);

        return back()->with('success', 'Referral recorded.');
    }

    public function referralUpdate(Request $request, WelfareReferral $referral): RedirectResponse
    {
        $case = $referral->case;

        abort_unless(Access::seesCase($request->user(), $case) && Access::manages($request->user(), $case), 403);

        $referral->update($this->referralData($request));

        return back()->with('success', 'Referral updated.');
    }

    /* ================================================================
     |  Closing, reopening, exporting
     * ================================================================ */

    public function close(Request $request, WelfareCase $case): RedirectResponse
    {
        abort_unless(Access::seesCase($request->user(), $case) && Access::mayClose($request->user(), $case), 403);

        $d = $request->validate([
            'outcome' => ['required', Rule::in(array_keys(config('welfare.outcomes')))],
            'note'    => ['required', 'string', 'min:5', 'max:3000'],
        ], ['note.required' => 'Say why the case is being closed, and what support remains.']);

        try {
            Welfare::close($case, $d, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('cases.show', $case)->with('success', 'Case closed. It stays on record.');
    }

    public function reopen(Request $request, WelfareCase $case): RedirectResponse
    {
        abort_unless(Access::seesCase($request->user(), $case) && Access::top($request->user()) || (int) $case->owner_id === (int) $request->user()->id, 403);

        $d = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => 'Say why it is being reopened.']);

        Welfare::reopen($case, $d['reason'], $request->user());

        return back()->with('success', 'Case reopened.');
    }

    /** A printable summary for an agency or a receiving school. Headteacher and safeguarding lead only. */
    public function pdf(Request $request, WelfareCase $case)
    {
        abort_unless(Access::top($request->user()), 403);

        $case->load(['student.section.schoolClass', 'owner', 'team', 'entries.author', 'actions.assignee', 'referrals']);
        $draft = new \App\Models\FinancialStatement();

        try {
            $pdf = PdfRenderer::render(view('welfare.cases.pdf', ['case' => $case, 'brand' => Statements::brand(), 'by' => $request->user(), 'helplines' => config('welfare.helplines')])->render());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        Audit::note('case_export', "Exported a summary PDF of welfare case {$case->number}");

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="Case-' . $case->number . '.pdf"']);
    }

    public function file(Request $request, WelfareFile $file)
    {
        abort_unless(Access::seesCase($request->user(), $file->case), 404);

        $path = $request->boolean('thumb') && $file->thumb_path ? $file->thumb_path : $file->path;
        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $file->original_name, [
            'Content-Type' => $request->boolean('thumb') && $file->thumb_path ? 'image/jpeg' : $file->mime,
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }

    /* ---------------------------------------------------------------- */

    /** Staff who can be put on a case team */
    private function teamUsers()
    {
        return User::whereNull('disabled_at')->where(fn ($q) => $q->where('safeguarding_lead', true)->orWhereHas('roles', fn ($r) => $r->whereIn('name', ['counsellor', 'headteacher', 'teacher', 'admin'])))
            ->orderBy('name')->get(['id', 'name']);
    }

    private function referralData(Request $request): array
    {
        $d = $request->validate([
            'agency_type'    => ['required', Rule::in(array_keys(config('welfare.agency_types')))],
            'agency'         => ['required', 'string', 'max:150'],
            'referred_on'    => ['required', 'date', 'before_or_equal:today'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'contact_phone'  => ['nullable', 'string', 'max:40'],
            'reference'      => ['nullable', 'string', 'max:60'],
            'status'         => ['required', Rule::in(array_keys(WelfareReferral::STATUSES))],
            'notes'          => ['nullable', 'string', 'max:3000'],
        ]);

        return collect($d)->map(fn ($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v))->all();
    }
}