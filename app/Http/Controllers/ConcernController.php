<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\WelfareCase;
use App\Models\WelfareConcern;
use App\Support\Welfare\Access;
use App\Support\Welfare\Welfare;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConcernController extends Controller
{
    /** The learner's own words for what they want to talk about, and what each becomes */
    public const TALK = [
        'worried' => ['I feel sad, worried or scared', 'emotional'],
        'bothered' => ['Someone is bothering or hurting me at school', 'bullying'],
        'home'    => ['Something is wrong at home', 'family'],
        'unwell'  => ['I am not feeling well', 'health'],
        'school'  => ['I am finding my schoolwork hard', 'learning'],
        'other'   => ['Something else', 'other'],
    ];

    /* ================================================================
     |  Staff: what I raised
     * ================================================================ */

    public function mine(Request $request): View
    {
        return view('welfare.concerns.mine', [
            'concerns' => WelfareConcern::with('student.section.schoolClass')->where('raised_by', $request->user()->id)->where('self_referral', false)->orderByDesc('id')->paginate(15),
            'isTeam'   => Access::team($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        $student = $request->filled('student') ? Student::with('section.schoolClass')->find($request->input('student')) : null;

        if ($student && ! Access::mayRaiseFor($request->user(), $student)) {
            $student = null;
        }

        return view('welfare.concerns.form', ['student' => $student, 'category' => $request->input('category'), 'note' => $request->input('note')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'student_id'       => ['required', 'exists:students,id'],
            'category'         => ['required', Rule::in(array_keys(config('welfare.categories')))],
            'urgency'          => ['required', Rule::in(array_keys(WelfareConcern::URGENCY))],
            'observed_on'      => ['required', 'date', 'before_or_equal:today'],
            'description'      => ['required', 'string', 'min:10', 'max:4000'],
            'immediate_danger' => ['nullable', 'boolean'],
        ], ['description.min' => 'Describe what you saw or heard, in at least a sentence.', 'student_id.required' => 'Choose the learner.']);

        $student = Student::findOrFail($d['student_id']);

        abort_unless(Access::mayRaiseFor($request->user(), $student), 403, 'You can raise a concern about learners you teach.');

        $concern = Welfare::raiseConcern($student, $d + ['immediate_danger' => $request->boolean('immediate_danger')], $request->user());

        return redirect()->route('concerns.show', $concern)->with('success', $concern->immediate_danger || $concern->category === 'safeguarding'
            ? 'Thank you. The safeguarding lead and the headteacher have been alerted. If a child is in immediate danger right now, also call the police or Childline Kenya on 116.'
            : 'Thank you. The welfare team has been told and will look at it. You will be told when it has been reviewed.');
    }

    /* ================================================================
     |  The welfare team: triage
     * ================================================================ */

    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless(Access::team($user), 403);

        $closed = $request->input('tab') === 'closed';

        return view('welfare.concerns.index', [
            'concerns' => Access::concernScope(WelfareConcern::with(['student.section.schoolClass', 'raiser']), $user)
                ->when($closed, fn ($q) => $q->whereIn('status', ['case_opened', 'closed']), fn ($q) => $q->whereIn('status', ['new', 'reviewing']))
                ->orderByRaw("field(urgency, 'urgent', 'soon', 'routine')")->orderBy('created_at')->paginate(20)->withQueryString(),
            'closed'   => $closed,
            'hours'    => (int) config('welfare.triage_hours', 48),
        ]);
    }

    public function show(Request $request, WelfareConcern $concern): View
    {
        $user = $request->user();

        abort_unless(Access::seesConcern($user, $concern), 404);

        $concern->load(['student.section.schoolClass', 'raiser', 'triager', 'case']);

        $triage = Access::team($user) && (int) $concern->raised_by !== (int) $user->id || Access::top($user);

        if ($triage && $concern->status === 'new') {
            $concern->update(['status' => 'reviewing']);
        }

        return view('welfare.concerns.show', [
            'concern' => $concern,
            'triage'  => $triage && in_array($concern->status, ['new', 'reviewing'], true),
            'mine'    => (int) $concern->raised_by === (int) $user->id,
            'cases'   => $triage ? Access::scope(WelfareCase::where('student_id', $concern->student_id)->where('status', '!=', 'closed'), $user)->get() : collect(),
            'canSeeCase' => $concern->case && Access::seesCase($user, $concern->case),
        ]);
    }

    public function link(Request $request, WelfareConcern $concern): RedirectResponse
    {
        abort_unless(Access::team($request->user()) && Access::seesConcern($request->user(), $concern), 403);

        $d    = $request->validate(['case_id' => ['required', 'exists:welfare_cases,id']]);
        $case = WelfareCase::findOrFail($d['case_id']);

        abort_unless(Access::manages($request->user(), $case) && (int) $case->student_id === (int) $concern->student_id, 403);

        Welfare::linkConcern($concern, $case, $request->user());

        return redirect()->route('cases.show', $case)->with('success', 'Added to the case.');
    }

    public function close(Request $request, WelfareConcern $concern): RedirectResponse
    {
        abort_unless(Access::team($request->user()) && Access::seesConcern($request->user(), $concern), 403);

        $d = $request->validate([
            'reason'   => ['required', Rule::in(array_keys(WelfareConcern::CLOSE_REASONS))],
            'feedback' => ['nullable', 'string', 'max:300'],
        ]);

        if ($concern->isVerySensitive() && ! Access::top($request->user())) {
            abort(403);
        }

        Welfare::closeConcern($concern, $d['reason'], $d['feedback'] ?? null, $request->user());

        return redirect()->route('concerns.index')->with('success', 'Concern closed. The person who raised it has been told it was reviewed.');
    }

    /* ================================================================
     |  A learner asks to talk to someone
     * ================================================================ */

    public function talk(Request $request): View
    {
        $student = Student::where('user_id', $request->user()->id)->firstOrFail();

        return view('welfare.concerns.talk', ['student' => $student, 'topics' => self::TALK, 'helplines' => config('welfare.helplines')]);
    }

    public function talkSend(Request $request): RedirectResponse
    {
        $student = Student::where('user_id', $request->user()->id)->firstOrFail();

        $d = $request->validate([
            'topic'   => ['required', Rule::in(array_keys(self::TALK))],
            'message' => ['nullable', 'string', 'max:1500'],
        ], ['topic.required' => 'Choose what you would like to talk about.']);

        [$label, $category] = self::TALK[$d['topic']];

        Welfare::raiseConcern($student, [
            'category' => $category, 'urgency' => $request->boolean('urgent') ? 'urgent' : 'soon', 'observed_on' => today()->toDateString(),
            'description' => "The learner asked to talk to someone.\nTopic: {$label}." . (filled($d['message'] ?? null) ? "\n\nIn their own words:\n" . trim($d['message']) : ''),
            'immediate_danger' => $request->boolean('unsafe'),
        ], $request->user(), true);

        return redirect()->route('portal.talk')->with('success', 'Thank you for telling us. A counsellor has been asked to see you. If you are in danger right now, tell a teacher you trust or call 116, which is free.');
    }
}