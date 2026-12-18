<?php

namespace App\Http\Controllers;

use App\Models\RemedialGroup;
use App\Models\RemedialMember;
use App\Models\RemedialSession;
use App\Models\SubStrand;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Support\Analysis;
use App\Support\FeeBilling;
use App\Support\Remedial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Support\Notify\SupportNotices;

class RemedialController extends Controller
{
    /* ================================================================
     |  Who needs support: topics, then the learners in a topic
     * ================================================================ */

    public function suggest(Request $request): View
    {
        $scope = Analysis::scopeFor($request->user());
        $pairs = Remedial::pairs($scope);

        [$defaultTerm, $defaultYear] = FeeBilling::defaultPeriod();

        $year = $request->filled('year') ? max(2020, min(2100, (int) $request->input('year'))) : $defaultYear;
        $term = $request->has('term')
            ? ($request->filled('term') ? max(1, min(3, (int) $request->input('term'))) : null)
            : $defaultTerm;

        $picked  = (string) $request->input('pair', '');
        $current = $picked !== ''
            ? $pairs->first(fn ($a) => $a->school_class_id . '-' . $a->subject_id === $picked)
            : null;

        $showAll = $request->boolean('all');
        $subId   = $request->filled('sub') ? (int) $request->input('sub') : null;

        $topics   = collect();
        $topic    = null;
        $learners = collect();
        $inGroup  = collect();
        $groups   = collect();
        $stats    = null;

        if ($current) {
            $classId   = (int) $current->school_class_id;
            $subjectId = (int) $current->subject_id;

            $data   = Remedial::topics($classId, $subjectId, $year, $term, $scope);
            $topics = $showAll ? $data['topics'] : $data['topics']->filter(fn ($t) => $t['relevant'])->values();

            $stats = [
                'topics'   => $data['topics']->filter(fn ($t) => in_array($t['status'], ['concern', 'watch'], true) || $t['learners'] > 0)->count(),
                'learners' => $data['signals']['rows']->where('flag', true)->pluck('student_id')->unique()->count(),
                'lessons'  => $data['signals']['lessons']->count(),
                'groups'   => $data['topics']->sum('groups'),
            ];

            if ($subId) {
                $topic = $data['topics']->first(fn ($t) => $t['sub']->id === $subId);

                if ($topic) {
                    $learners = $data['signals']['rows']
                        ->where('sub', $subId)->where('flag', true)
                        ->sortByDesc('score')->values();

                    $open = fn ($q) => $q->whereIn('status', ['planned', 'active'])
                        ->where('school_class_id', $classId)->where('subject_id', $subjectId)->where('sub_strand_id', $subId);

                    $inGroup = RemedialMember::with('group:id,name')
                        ->where('status', '!=', 'dropped')
                        ->whereHas('group', $open)
                        ->get()->keyBy('student_id');

                    $groups = RemedialGroup::where($open)->orderBy('name')->get(['id', 'name', 'status']);
                }
            }
        }

        $leader = $request->user()->hasAnyRole(['admin', 'headteacher']);

        return view('remedial.suggest', [
            'pairs'    => $pairs,
            'picked'   => $picked,
            'current'  => $current,
            'year'     => $year,
            'term'     => $term,
            'showAll'  => $showAll,
            'topics'   => $topics,
            'topic'    => $topic,
            'learners' => $learners,
            'inGroup'  => $inGroup,
            'groups'   => $groups,
            'stats'    => $stats,
            'leader'   => $leader,
            'teachers' => $leader ? $this->teachers() : collect(),
            'me'       => $this->teacher(),
        ]);
    }

    /* ================================================================
     |  Groups
     * ================================================================ */

    public function groups(Request $request): View
    {
        $user   = $request->user();
        $leader = $user->hasAnyRole(['admin', 'headteacher']);
        $me     = $this->teacher();
        $scope  = Analysis::scopeFor($user);

        $visible = fn ($q) => $q->when(! $leader, function ($w) use ($me, $scope) {
            $w->where(function ($x) use ($me, $scope) {
                $x->where('teacher_id', $me?->id)->orWhereIn('school_class_id', $scope['classes'] ?? []);
            });
        });

        $groups = RemedialGroup::with(['teacher.user', 'subject', 'schoolClass', 'section', 'subStrand'])
            ->withCount([
                'members as active_members'   => fn ($q) => $q->where('status', '!=', 'dropped'),
                'members as improved_members' => fn ($q) => $q->where('status', 'improved'),
                'sessions',
            ])
            ->tap($visible)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->year, fn ($q, $y) => $q->where('year', $y))
            ->orderByRaw("field(status, 'active', 'planned', 'completed', 'cancelled')")
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $base = RemedialGroup::query()->tap($visible);

        return view('remedial.groups', [
            'groups'   => $groups,
            'leader'   => $leader,
            'stats'    => [
                'running'   => (clone $base)->where('status', 'active')->count(),
                'planned'   => (clone $base)->where('status', 'planned')->count(),
                'supported' => RemedialMember::where('status', 'supported')
                    ->whereHas('group', fn ($q) => $q->whereIn('status', ['planned', 'active'])->tap($visible))->count(),
                'improved'  => RemedialMember::where('status', 'improved')
                    ->whereHas('group', fn ($q) => $q->tap($visible))->count(),
            ],
            'overview' => $leader ? Remedial::overview() : null,
        ]);
    }

    /**
     * Start a group from the suggestions page, or add learners to an existing group.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'subject_id'      => ['required', 'exists:subjects,id'],
            'sub_strand_id'   => ['nullable', 'exists:sub_strands,id'],
            'year'            => ['required', 'integer', 'between:2020,2100'],
            'term'            => ['nullable', 'integer', 'between:1,3'],
            'students'        => ['required', 'array', 'min:1'],
            'students.*'      => ['integer'],
            'mode'            => ['required', 'in:new,existing'],
            'group_id'        => ['nullable', 'required_if:mode,existing', 'integer'],
            'name'            => ['nullable', 'string', 'max:150'],
            'teacher_id'      => ['nullable', 'exists:teachers,id'],
            'goal'            => ['nullable', 'string', 'max:1000'],
            'schedule'        => ['nullable', 'string', 'max:200'],
            'start_date'      => ['nullable', 'date'],
            'review_date'     => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'students.required' => 'Tick at least one learner.',
            'students.min'      => 'Tick at least one learner.',
            'group_id.required_if' => 'Choose the group to add them to.',
        ]);

        $classId   = (int) $data['school_class_id'];
        $subjectId = (int) $data['subject_id'];
        $subId     = ! empty($data['sub_strand_id']) ? (int) $data['sub_strand_id'] : null;
        $term      = ! empty($data['term']) ? (int) $data['term'] : null;
        $leader    = $this->leader();
        $me        = $this->teacher();

        if (! $leader) {
            abort_unless(
                $me && TeacherAssignment::where('teacher_id', $me->id)
                    ->where('school_class_id', $classId)->where('subject_id', $subjectId)->exists(),
                403,
                'You can only start support groups for learning areas you teach.'
            );
        }

        $sub = null;

        if ($subId) {
            $sub = SubStrand::with('strand')->find($subId);

            if (! $sub || (int) $sub->strand?->subject_id !== $subjectId
                || ($sub->strand->school_class_id && (int) $sub->strand->school_class_id !== $classId)) {
                throw ValidationException::withMessages(['sub_strand_id' => 'That sub-strand does not belong to this learning area and grade.']);
            }
        }

        $signals = Remedial::signals($classId, $subjectId, (int) $data['year'], $term);
        $ids     = array_values(array_unique(array_map('intval', $data['students'])));

        if (array_diff($ids, $signals['students']->keys()->all()) !== []) {
            throw ValidationException::withMessages(['students' => 'Some of the chosen learners are not active in this class.']);
        }

        $flagged = $signals['rows']->where('sub', (int) $subId)->where('flag', true)->keyBy('student_id');

        if ($data['mode'] === 'existing') {
            $group = RemedialGroup::findOrFail($data['group_id']);
            abort_unless($this->canEdit($group), 403);

            if (! $group->isOpen() || (int) $group->school_class_id !== $classId || (int) $group->subject_id !== $subjectId) {
                throw ValidationException::withMessages(['group_id' => 'That group is closed or belongs to another class.']);
            }

            $added = $this->addMembers($group, $ids, $flagged);

            return redirect()->route('remedial.groups.show', $group)
                ->with('success', "{$added} " . ($added === 1 ? 'learner was' : 'learners were') . ' added to the group.');
        }

        $teacherId = $leader ? ($data['teacher_id'] ?? $me?->id) : $me->id;

        if (! $teacherId) {
            throw ValidationException::withMessages(['teacher_id' => 'Choose who will run the group.']);
        }

        $subject = \App\Models\Subject::find($subjectId);
        $name    = trim((string) ($data['name'] ?? '')) ?: ($subject->name . ' support' . ($sub ? ': ' . $sub->name : ''));

        $group = DB::transaction(function () use ($data, $classId, $subjectId, $subId, $sub, $term, $teacherId, $name, $ids, $flagged) {
            $group = RemedialGroup::create([
                'name'            => $name,
                'teacher_id'      => $teacherId,
                'subject_id'      => $subjectId,
                'school_class_id' => $classId,
                'strand_id'       => $sub?->strand_id,
                'sub_strand_id'   => $subId,
                'year'            => (int) $data['year'],
                'term'            => $term,
                'goal'            => $data['goal'] ?? null,
                'schedule'        => $data['schedule'] ?? null,
                'start_date'      => $data['start_date'] ?? null,
                'review_date'     => $data['review_date'] ?? null,
                'status'          => 'planned',
                'created_by'      => auth()->id(),
            ]);

            $this->addMembers($group, $ids, $flagged);

            return $group;
        });

        return redirect()->route('remedial.groups.show', $group)
            ->with('success', 'Support group created. Start it when the first session is ready.');
    }

    public function show(RemedialGroup $group): View
    {
        abort_unless($this->canView($group), 403);

        $group->load(['teacher.user', 'subject', 'schoolClass', 'section', 'strand', 'subStrand', 'creator']);

        $members  = $group->members()->with('student.section')->get()
            ->sortBy([['status', 'asc'], fn ($a, $b) => strcmp($a->student->first_name, $b->student->first_name)])->values();
        $active   = $members->where('status', '!=', 'dropped');
        $sessions = $group->sessions()->with('students')->orderByDesc('session_date')->orderByDesc('id')->get();
        $standing = Remedial::standing($group, $active->pluck('student_id')->all());

        $attendance = [];

        foreach ($sessions as $s) {
            foreach ($s->students as $student) {
                $attendance[$student->id]['total']   = ($attendance[$student->id]['total'] ?? 0) + 1;
                $attendance[$student->id]['present'] = ($attendance[$student->id]['present'] ?? 0) + ((int) $student->pivot->present === 1 ? 1 : 0);
            }
        }

        $rows = $members->map(function ($m) use ($standing, $attendance) {
            $now = $standing[$m->student_id] ?? null;

            return [
                'member'     => $m,
                'standing'   => $now,
                'suggestion' => $m->status === 'dropped' ? null : Remedial::suggestOutcome($m->baseline_level, $now),
                'present'    => $attendance[$m->student_id]['present'] ?? 0,
                'total'      => $attendance[$m->student_id]['total'] ?? 0,
            ];
        });

        $topic = null;

        if ($group->sub_strand_id) {
            $f = ['year' => $group->year, 'term' => $group->term, 'class_id' => $group->school_class_id, 'section_id' => null, 'subject_id' => $group->subject_id];
            $topic = Analysis::aggregate($f, null, ['sub' => 'a.sub_strand_id'])->first(fn ($g) => (int) $g['sub'] === (int) $group->sub_strand_id);
        }

        $available = $this->canEdit($group)
            ? \App\Models\Student::with('section')->where('status', 'active')
                ->whereHas('section', fn ($q) => $q->where('school_class_id', $group->school_class_id))
                ->whereNotIn('id', $active->pluck('student_id'))
                ->orderBy('first_name')->orderBy('last_name')->get()
            : collect();

        $user = auth()->user();

        return view('remedial.show', [
            'group'       => $group,
            'rows'        => $rows,
            'sessions'    => $sessions,
            'topic'       => $topic,
            'available'   => $available,
            'canEdit'     => $this->canEdit($group),
            'leader'      => $this->leader(),
            'teachers'    => $this->leader() ? $this->teachers() : collect(),
            'assignment'  => TeacherAssignment::where('school_class_id', $group->school_class_id)
                ->where('subject_id', $group->subject_id)
                ->when(! $this->leader(), fn ($q) => $q->where('teacher_id', $this->teacher()?->id))
                ->value('id'),
            'canAssess'   => $user->hasAnyRole(['admin', 'teacher']),
            'stats'       => [
                'members'  => $active->count(),
                'sessions' => $sessions->count(),
                'rate'     => ($t = array_sum(array_column($attendance, 'total'))) > 0
                    ? (int) round(array_sum(array_column($attendance, 'present')) / $t * 100) : null,
                'improved' => $members->where('status', 'improved')->count()
                    + $rows->filter(fn ($r) => $r['member']->status === 'supported' && $r['suggestion'] === 'improved')->count(),
            ],
        ]);
    }

    public function update(Request $request, RemedialGroup $group): RedirectResponse
    {
        abort_unless($this->canEdit($group), 403);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'teacher_id'  => ['nullable', 'exists:teachers,id'],
            'goal'        => ['nullable', 'string', 'max:1000'],
            'schedule'    => ['nullable', 'string', 'max:200'],
            'start_date'  => ['nullable', 'date'],
            'review_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $group->update([
            'name'        => trim($data['name']),
            'teacher_id'  => $this->leader() && ! empty($data['teacher_id']) ? $data['teacher_id'] : $group->teacher_id,
            'goal'        => $data['goal'] ?? null,
            'schedule'    => $data['schedule'] ?? null,
            'start_date'  => $data['start_date'] ?? null,
            'review_date' => $data['review_date'] ?? null,
        ]);

        return back()->with('success', 'Group details saved.');
    }

    public function status(Request $request, RemedialGroup $group): RedirectResponse
    {
        abort_unless($this->canEdit($group), 403);

        $action = $request->validate(['action' => ['required', 'in:start,cancel,reopen']])['action'];

        match (true) {
            $action === 'start' && $group->status === 'planned' => $group->update([
                'status' => 'active', 'start_date' => $group->start_date ?? today(),
            ]),
            $action === 'cancel' && $group->isOpen() => $group->update(['status' => 'cancelled']),
            $action === 'reopen' && in_array($group->status, ['completed', 'cancelled'], true) => $group->update([
                'status' => 'active', 'completed_at' => null,
            ]),
            default => null,
        };

        $group->refresh();

        $told = $action === 'start' && $group->status === 'active' ? $this->tellParents($group) : 0;

        return back()->with('success', 'Group updated: ' . $group->statusMeta()[0] . '.'
            . ($told ? " Parents of {$told} " . ($told === 1 ? 'learner were' : 'learners were') . ' told.' : ''));
    }

    public function addMember(Request $request, RemedialGroup $group): RedirectResponse
    {
        abort_unless($this->canEdit($group), 403);

        $data = $request->validate(['students' => ['required', 'array', 'min:1'], 'students.*' => ['integer']], [
            'students.required' => 'Choose at least one learner.',
        ]);

        $signals = Remedial::signals($group->school_class_id, $group->subject_id, $group->year, $group->term);
        $ids     = array_values(array_unique(array_map('intval', $data['students'])));

        if (array_diff($ids, $signals['students']->keys()->all()) !== []) {
            throw ValidationException::withMessages(['students' => 'Some of the chosen learners are not active in this class.']);
        }

        $flagged = $signals['rows']->where('sub', (int) $group->sub_strand_id)->where('flag', true)->keyBy('student_id');
        $added   = $this->addMembers($group, $ids, $flagged);

        return back()->with('success', "{$added} " . ($added === 1 ? 'learner was' : 'learners were') . ' added.');
    }

    public function removeMember(RemedialGroup $group, RemedialMember $member): RedirectResponse
    {
        abort_unless($this->canEdit($group) && (int) $member->remedial_group_id === (int) $group->id, 403);

        $member->update(['status' => 'dropped']);

        return back()->with('success', 'Learner removed from the group. Their history is kept.');
    }

    /* ================================================================
     |  Sessions and outcomes
     * ================================================================ */

    public function recordSession(Request $request, RemedialGroup $group): RedirectResponse
    {
        abort_unless($this->canEdit($group), 403);

        $data = $request->validate([
            'session_date' => ['required', 'date', 'before_or_equal:today'],
            'minutes'      => ['required', 'integer', 'between:10,240'],
            'activity'     => ['nullable', 'string', 'max:3000'],
            'notes'        => ['nullable', 'string', 'max:3000'],
            'present'      => ['nullable', 'array'],
            'present.*'    => ['integer'],
        ], [
            'session_date.before_or_equal' => 'You can only record a session that has already happened.',
        ]);

        $members = $group->members()->where('status', '!=', 'dropped')->get();

        if ($members->isEmpty()) {
            return back()->with('error', 'The group has no learners yet.');
        }

        $present = array_map('intval', $data['present'] ?? []);
        $wasPlanned = $group->status === 'planned';

        DB::transaction(function () use ($group, $data, $members, $present) {
            $session = RemedialSession::create([
                'remedial_group_id' => $group->id,
                'session_date'      => $data['session_date'],
                'minutes'           => $data['minutes'],
                'activity'          => $data['activity'] ?? null,
                'notes'             => $data['notes'] ?? null,
                'recorded_by'       => auth()->id(),
            ]);

            foreach ($members as $m) {
                $session->students()->attach($m->student_id, ['present' => in_array((int) $m->student_id, $present, true)]);
            }

            // The first session starts the group
            if ($group->status === 'planned') {
                $group->update(['status' => 'active', 'start_date' => $group->start_date ?? $data['session_date']]);
            }
        });

        $told = $wasPlanned && $group->refresh()->status === 'active' ? $this->tellParents($group) : 0;

        return back()->with('success', 'Session recorded.'
            . ($told ? " The group has started, and parents of {$told} " . ($told === 1 ? 'learner were' : 'learners were') . ' told.' : ''));
    }

    public function deleteSession(RemedialGroup $group, RemedialSession $session): RedirectResponse
    {
        abort_unless($this->canEdit($group) && (int) $session->remedial_group_id === (int) $group->id, 403);

        $session->delete();

        return back()->with('success', 'Session deleted.');
    }

    /**
     * Record how each learner got on and close the group.
     */
    public function outcomes(Request $request, RemedialGroup $group): RedirectResponse
    {
        abort_unless($this->canEdit($group), 403);

        $data = $request->validate([
            'outcome'      => ['required', 'array'],
            'outcome.*'    => ['in:supported,improved,same,needs_more'],
            'note'         => ['nullable', 'array'],
            'note.*'       => ['nullable', 'string', 'max:300'],
            'closing_note' => ['nullable', 'string', 'max:3000'],
            'parent_note'  => ['nullable', 'string', 'max:300'],
        ]);

        $members  = $group->members()->where('status', '!=', 'dropped')->get();
        $standing = Remedial::standing($group, $members->pluck('student_id')->all());

        $share      = $request->boolean('show_portal');
        $parentNote = trim((string) ($data['parent_note'] ?? '')) ?: null;

        DB::transaction(function () use ($group, $data, $members, $standing, $share, $parentNote) {
            foreach ($members as $m) {
                $status = $data['outcome'][$m->id] ?? 'supported';

                $m->update([
                    'status'        => $status,
                    'outcome_level' => $standing[$m->student_id]['level'] ?? $m->outcome_level,
                    'outcome_note'  => trim((string) ($data['note'][$m->id] ?? '')) ?: null,
                ]);
            }

            $group->update([
                'status'       => 'completed',
                'completed_at' => now(),
                'closing_note'   => $data['closing_note'] ?? null,
                'parent_note'    => $parentNote,
                'share_progress' => $share,
            ]);
        });

        $group->refresh();
        $told = 0;

        if ($request->boolean('send_notes')) {
            try {
                $told = SupportNotices::progress($group, trim((string) ($data['parent_note'] ?? '')))
                    ->pluck('student_id')->unique()->count();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Outcomes recorded. The group is complete.'
            . ($told ? " Progress notes are on their way to the parents of {$told} " . ($told === 1 ? 'learner' : 'learners') . '. See Notifications for delivery.' : ''));
    }

    /* ---------------------------------------------------------------- */

        /**
     * Tell the parents of every learner not told yet, and retry any that failed.
     */
    public function tell(RemedialGroup $group): RedirectResponse
    {
        abort_unless($this->canEdit($group), 403);

        if (! $group->isOpen()) {
            return back()->with('error', 'This group is closed, so there is nothing to tell parents about.');
        }

        if (! SupportNotices::enabled()) {
            return back()->with('error', 'Support group messages are switched off in Notification Settings.');
        }

        $rows   = SupportNotices::overview($group)['rows'];
        $new    = $rows->filter(fn ($r) => $r['joined']['code'] === 'none')->pluck('member');
        $failed = $rows->filter(fn ($r) => $r['joined']['code'] === 'failed')->pluck('member');

        $told = $this->tellParents($group, $new) + $this->tellParents($group, $failed, true);

        return $told > 0
            ? back()->with('success', "Parents of {$told} " . ($told === 1 ? 'learner were' : 'learners were') . ' told. See Notifications for delivery.')
            : back()->with('error', 'Nobody new to tell. Either every parent has been told, the learners have no parent phone number or email, or their parents have switched messages off.');
    }

    /**
     * Tell (or tell again) the parents of one learner.
     */
    public function tellMember(RemedialGroup $group, RemedialMember $member): RedirectResponse
    {
        abort_unless($this->canEdit($group) && (int) $member->remedial_group_id === (int) $group->id, 403);

        if (! $group->isOpen()) {
            return back()->with('error', 'This group is closed, so there is nothing to tell parents about.');
        }

        if (! SupportNotices::enabled()) {
            return back()->with('error', 'Support group messages are switched off in Notification Settings.');
        }

        $told = $this->tellParents($group, collect([$member]), true);

        return $told > 0
            ? back()->with('success', 'The parents of ' . $member->student->first_name . ' were told.')
            : back()->with('error', 'No parent could be reached. Check the phone number or email on the learner or parent account, and the parents\' notification choices.');
    }

    /**
     * @param  iterable|null $members null means everyone in the group
     * @return int learners whose parents were queued a message
     */
    private function tellParents(RemedialGroup $group, $members = null, bool $resend = false): int
    {
        if ($members !== null && collect($members)->isEmpty()) {
            return 0;
        }

        try {
            return SupportNotices::joined($group, $members, $resend)->pluck('student_id')->unique()->count();
        } catch (\Throwable $e) {
            report($e);

            return 0;
        }
    }

    private function addMembers(RemedialGroup $group, array $ids, $flagged): int
    {
        $added = 0;
        $new   = collect();

        foreach ($ids as $studentId) {
            $row    = $flagged->get($studentId);
            $member = RemedialMember::firstOrNew(['remedial_group_id' => $group->id, 'student_id' => $studentId]);

            if ($member->exists && $member->status !== 'dropped') {
                continue;
            }

            $member->fill([
                'priority'       => $row['priority'] ?? 'low',
                'reason'         => $row['reason'] ?? 'Added by the teacher.',
                'baseline_level' => $row['latest'] ?? null,
                'status'         => 'supported',
                'outcome_level'  => null,
                'outcome_note'   => null,
            ])->save();

            $new->push($member);
            $added++;
        }

        // A learner joining a group that is already running is told straight away.
        // A group that has not started yet tells everyone together when it starts.
        if ($group->status === 'active' && $new->isNotEmpty()) {
            $this->tellParents($group, $new);
        }

        return $added;
    }

    private function leader(): bool
    {
        return auth()->user()->hasAnyRole(['admin', 'headteacher']);
    }

    private function teacher(): ?Teacher
    {
        return Teacher::where('user_id', auth()->id())->first();
    }

    private function teachers()
    {
        return Teacher::with('user')->where('status', 'active')->get()->sortBy(fn ($t) => $t->user?->name)->values();
    }

    private function canEdit(RemedialGroup $group): bool
    {
        return $this->leader() || ($this->teacher() && (int) $this->teacher()->id === (int) $group->teacher_id);
    }

    private function canView(RemedialGroup $group): bool
    {
        return $this->canEdit($group)
            || Analysis::allows(Analysis::scopeFor(auth()->user()), (int) $group->school_class_id, (int) $group->subject_id);
    }
}