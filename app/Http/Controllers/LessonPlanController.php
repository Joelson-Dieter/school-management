<?php

namespace App\Http\Controllers;

use App\Models\LessonPlan;
use App\Models\LessonRecord;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\TimetableEntry;
use App\Support\LessonKit;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LessonPlanController extends Controller
{
    /* ================================================================
     |  Week planner
     * ================================================================ */

    public function week(Request $request): View
    {
        $leader   = LessonKit::isLeader();
        $teachers = $leader
            ? Teacher::with('user')->where('status', 'active')->get()->sortBy(fn ($t) => $t->user?->name)->values()
            : collect();

        $teacher = $leader
            ? ($request->filled('teacher_id') ? $teachers->firstWhere('id', (int) $request->input('teacher_id')) : LessonKit::teacher())
            : LessonKit::actingTeacher();

        $monday = LessonKit::weekStart($request->input('week'));
        $friday = $monday->copy()->addDays(4);

        $days  = [];
        $stats = ['lessons' => 0, 'planned' => 0, 'delivered' => 0, 'missed' => 0];
        $extra = collect();

        if ($teacher) {
            $entries = TimetableEntry::with(['section.schoolClass', 'subject', 'timeSlot'])
                ->where('teacher_id', $teacher->id)->get()->groupBy('day');

            $range   = [$monday->toDateString(), $friday->toDateString()];
            $plans   = LessonPlan::with('subStrand')->where('teacher_id', $teacher->id)->whereBetween('lesson_date', $range)->get();
            $records = LessonRecord::where('teacher_id', $teacher->id)->whereBetween('lesson_date', $range)->get();

            $usedPlans   = [];
            $usedRecords = [];

            // Match each timetabled lesson to the plan and record made for it
            $match = function ($collection, array &$used, $entry, Carbon $date) {
                $day  = $date->toDateString();
                $cand = $collection->filter(fn ($x) => $x->lesson_date->toDateString() === $day
                    && (int) $x->subject_id === (int) $entry->subject_id
                    && (int) $x->school_class_id === (int) $entry->section?->school_class_id
                    && ($x->section_id === null || (int) $x->section_id === (int) $entry->section_id)
                    && ! isset($used[$x->id]));

                $hit = $cand->first(fn ($x) => (int) $x->time_slot_id === (int) $entry->time_slot_id)
                    ?? $cand->first(fn ($x) => $x->time_slot_id === null);

                if ($hit) {
                    $used[$hit->id] = true;
                }

                return $hit;
            };

            for ($i = 0; $i < 5; $i++) {
                $date = $monday->copy()->addDays($i);

                $rows = collect($entries->get($i + 1, []))
                    ->filter(fn ($e) => $e->timeSlot && $e->section)
                    ->sortBy(fn ($e) => $e->timeSlot->start_time)
                    ->map(function ($e) use ($match, $plans, $records, &$usedPlans, &$usedRecords, $date) {
                        return [
                            'entry'  => $e,
                            'plan'   => $match($plans, $usedPlans, $e, $date),
                            'record' => $match($records, $usedRecords, $e, $date),
                        ];
                    })->values();

                foreach ($rows as $r) {
                    $stats['lessons']++;
                    $stats['planned']   += $r['plan'] ? 1 : 0;
                    $stats['delivered'] += $r['record'] && $r['record']->status !== 'not_delivered' ? 1 : 0;
                    $stats['missed']    += $r['record'] && $r['record']->status === 'not_delivered' ? 1 : 0;
                }

                $days[] = ['date' => $date, 'rows' => $rows];
            }

            $extra = $plans->reject(fn ($p) => isset($usedPlans[$p->id]))->values();
        }

        return view('lessons.week', [
            'teacher'  => $teacher,
            'teachers' => $teachers,
            'leader'   => $leader,
            'monday'   => $monday,
            'days'     => $days,
            'stats'    => $stats,
            'extra'    => $extra,
        ]);
    }

    /* ================================================================
     |  Plans
     * ================================================================ */

    public function plans(Request $request): View
    {
        $leader  = LessonKit::isLeader();
        $teacher = $leader ? null : LessonKit::actingTeacher();

        $query = LessonPlan::with(['teacher.user', 'subject', 'schoolClass', 'section', 'subStrand'])
            ->when($teacher, fn ($q) => $q->where('teacher_id', $teacher->id))
            ->when($leader && $request->teacher_id, fn ($q, $id) => $q->where('teacher_id', $id))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->school_class_id, fn ($q, $c) => $q->where('school_class_id', $c))
            ->when($request->term, fn ($q, $t) => $q->where('term', $t))
            ->when($request->year, fn ($q, $y) => $q->where('year', $y))
            ->when($request->search, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"));

        $counts = LessonPlan::when($teacher, fn ($q) => $q->where('teacher_id', $teacher->id))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('lessons.plans', [
            'plans'    => $query->orderByDesc('lesson_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'counts'   => $counts,
            'leader'   => $leader,
            'teachers' => $leader ? Teacher::with('user')->get()->sortBy(fn ($t) => $t->user?->name)->values() : collect(),
            'classes'  => \App\Models\SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'canCreate' => LessonKit::teacher() !== null,
        ]);
    }

    public function create(Request $request): View
    {
        $teacher = LessonKit::actingTeacher();

        $plan = new LessonPlan([
            'duration'             => 40,
            'introduction_minutes' => 5,
            'conclusion_minutes'   => 5,
            'development'          => [['activity' => '', 'learners' => '', 'minutes' => 25]],
            'time_slot_id'         => $request->input('time_slot_id'),
        ]);

        try {
            $plan->lesson_date = $request->filled('date') ? Carbon::parse($request->input('date')) : today();
        } catch (\Throwable) {
            $plan->lesson_date = today();
        }

        $assignmentId = LessonKit::assignmentId(
            $teacher->id, $request->input('subject_id'), $request->input('school_class_id'), $request->input('section_id')
        );

        $plan->section_id = $request->input('section_id');

        return view('lessons.plan_form', LessonKit::formData($teacher->id) + [
            'plan'         => $plan,
            'editing'      => false,
            'assignmentId' => $assignmentId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function show(LessonPlan $plan): View
    {
        $this->authorizeView($plan);

        $plan->load(['teacher.user', 'subject', 'schoolClass', 'section', 'strand', 'subStrand', 'timeSlot', 'reviewer']);

        return view('lessons.plan_show', [
            'plan'    => $plan,
            'records' => $plan->records()->orderBy('lesson_date')->get(),
            'owner'   => $this->owns($plan),
            'leader'  => LessonKit::isLeader(),
            'sections' => Section::where('school_class_id', $plan->school_class_id)->orderBy('name')->get(),
        ]);
    }

    public function edit(LessonPlan $plan): View
    {
        $this->authorizeOwner($plan);

        $teacher = LessonKit::actingTeacher();

        return view('lessons.plan_form', LessonKit::formData($teacher->id) + [
            'plan'         => $plan,
            'editing'      => true,
            'assignmentId' => LessonKit::assignmentId($teacher->id, $plan->subject_id, $plan->school_class_id, $plan->section_id),
        ]);
    }

    public function update(Request $request, LessonPlan $plan): RedirectResponse
    {
        $this->authorizeOwner($plan);

        return $this->save($request, $plan);
    }

    public function destroy(LessonPlan $plan): RedirectResponse
    {
        $this->authorizeOwner($plan);

        if (! in_array($plan->status, ['draft', 'returned'], true)) {
            return back()->with('error', 'Only a draft or returned plan can be deleted.');
        }

        $plan->delete();

        return redirect()->route('lessons.plans')->with('success', 'Lesson plan deleted.');
    }

    /* ================================================================
     |  Review workflow
     * ================================================================ */

    public function submit(LessonPlan $plan): RedirectResponse
    {
        $this->authorizeOwner($plan);

        if (! in_array($plan->status, ['draft', 'returned'], true)) {
            return back()->with('error', 'This plan has already been submitted.');
        }

        $this->markSubmitted($plan);

        return back()->with('success', config('lessons.require_approval')
            ? 'Submitted for review.'
            : 'Plan is ready.');
    }

    public function review(Request $request, LessonPlan $plan): RedirectResponse
    {
        abort_unless(LessonKit::isLeader(), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approve,return'],
            'comment'  => ['nullable', 'required_if:decision,return', 'string', 'max:500'],
        ], ['comment.required_if' => 'Tell the teacher what to change.']);

        if ($plan->status !== 'submitted') {
            return back()->with('error', 'Only a submitted plan can be reviewed.');
        }

        $plan->update([
            'status'         => $data['decision'] === 'approve' ? 'approved' : 'returned',
            'reviewed_by'    => auth()->id(),
            'reviewed_at'    => now(),
            'review_comment' => $data['comment'] ?? null,
        ]);

        return back()->with('success', $data['decision'] === 'approve' ? 'Plan approved.' : 'Plan returned to the teacher with your comment.');
    }

    public function copy(Request $request, LessonPlan $plan): RedirectResponse
    {
        $this->authorizeOwner($plan);

        $data = $request->validate([
            'date'       => ['required', 'date'],
            'section_id' => ['nullable', 'integer'],
        ]);

        $sectionId = $data['section_id'] ?? $plan->section_id;

        if ($sectionId && ! Section::where('id', $sectionId)->where('school_class_id', $plan->school_class_id)->exists()) {
            throw ValidationException::withMessages(['section_id' => 'That section is not in this grade.']);
        }

        $copy = $plan->replicate(['status', 'submitted_at', 'reviewed_by', 'reviewed_at', 'review_comment']);
        $copy->fill([
            'lesson_date'    => Carbon::parse($data['date']),
            'section_id'     => $sectionId,
            'term'           => LessonKit::term($data['date']),
            'year'           => Carbon::parse($data['date'])->year,
            'status'         => 'draft',
            'copied_from_id' => $plan->id,
        ])->save();

        return redirect()->route('lessons.plans.edit', $copy)
            ->with('success', 'Copied. Adjust the date, time slot and anything that changes for this class.');
    }

    /* ---------------------------------------------------------------- */

    private function save(Request $request, ?LessonPlan $plan): RedirectResponse
    {
        $teacher = LessonKit::actingTeacher();
        $scope   = LessonKit::scope($request, $teacher);

        $keys = fn (string $name) => array_keys(config("lessons.{$name}"));

        $data = $request->validate([
            'title'                  => ['required', 'string', 'max:200'],
            'lesson_date'            => ['required', 'date'],
            'time_slot_id'           => ['nullable', 'exists:time_slots,id'],
            'duration'               => ['required', 'integer', 'between:10,240'],
            'learning_outcomes'      => ['nullable', 'string', 'max:4000'],
            'key_inquiry_questions'  => ['nullable', 'string', 'max:2000'],
            'competencies'           => ['nullable', 'array'],
            'competencies.*'         => [Rule::in($keys('competencies'))],
            'learning_values'        => ['nullable', 'array'],
            'learning_values.*'      => [Rule::in($keys('values'))],
            'pcis'                   => ['nullable', 'array'],
            'pcis.*'                 => [Rule::in($keys('pcis'))],
            'resources'              => ['nullable', 'string', 'max:2000'],
            'organisation'           => ['nullable', 'string', 'max:2000'],
            'introduction'           => ['nullable', 'string', 'max:3000'],
            'introduction_minutes'   => ['nullable', 'integer', 'between:0,120'],
            'steps'                  => ['nullable', 'array', 'max:12'],
            'steps.*.activity'       => ['nullable', 'string', 'max:3000'],
            'steps.*.learners'       => ['nullable', 'string', 'max:3000'],
            'steps.*.minutes'        => ['nullable', 'integer', 'between:0,240'],
            'conclusion'             => ['nullable', 'string', 'max:3000'],
            'conclusion_minutes'     => ['nullable', 'integer', 'between:0,120'],
            'assessment'             => ['nullable', 'string', 'max:3000'],
            'extended_activities'    => ['nullable', 'string', 'max:3000'],
            'action'                 => ['nullable', 'in:save,submit'],
        ]);

        $steps = collect($data['steps'] ?? [])
            ->map(fn ($s) => [
                'activity' => trim((string) ($s['activity'] ?? '')),
                'learners' => trim((string) ($s['learners'] ?? '')),
                'minutes'  => (int) ($s['minutes'] ?? 0),
            ])
            ->filter(fn ($s) => $s['activity'] !== '' || $s['learners'] !== '')
            ->values()
            ->all();

        if ($steps === [] && blank($data['introduction'] ?? null)) {
            throw ValidationException::withMessages(['steps' => 'Add the lesson steps: an introduction or at least one development step.']);
        }

        $fields = [
            'title'                 => trim($data['title']),
            'lesson_date'           => Carbon::parse($data['lesson_date']),
            'time_slot_id'          => $data['time_slot_id'] ?? null,
            'duration'              => $data['duration'],
            'term'                  => LessonKit::term($data['lesson_date']),
            'year'                  => Carbon::parse($data['lesson_date'])->year,
            'learning_outcomes'     => $data['learning_outcomes'] ?? null,
            'key_inquiry_questions' => $data['key_inquiry_questions'] ?? null,
            'competencies'          => array_values($data['competencies'] ?? []),
            'learning_values'       => array_values($data['learning_values'] ?? []),
            'pcis'                  => array_values($data['pcis'] ?? []),
            'resources'             => $data['resources'] ?? null,
            'organisation'          => $data['organisation'] ?? null,
            'introduction'          => $data['introduction'] ?? null,
            'introduction_minutes'  => $data['introduction_minutes'] ?? 0,
            'development'           => $steps,
            'conclusion'            => $data['conclusion'] ?? null,
            'conclusion_minutes'    => $data['conclusion_minutes'] ?? 0,
            'assessment'            => $data['assessment'] ?? null,
            'extended_activities'   => $data['extended_activities'] ?? null,
        ] + $scope;

        if ($plan) {
            // Changing a plan that was submitted or approved means it needs checking again
            $plan->update($fields + ['status' => in_array($plan->status, ['returned', 'draft'], true) ? $plan->status : 'draft']);
        } else {
            $plan = LessonPlan::create($fields + ['teacher_id' => $teacher->id, 'status' => 'draft']);
        }

        if (($data['action'] ?? 'save') === 'submit') {
            $this->markSubmitted($plan);

            return redirect()->route('lessons.plans.show', $plan)
                ->with('success', config('lessons.require_approval') ? 'Saved and submitted for review.' : 'Saved. The plan is ready.');
        }

        return redirect()->route('lessons.plans.show', $plan)->with('success', 'Lesson plan saved.');
    }

    private function markSubmitted(LessonPlan $plan): void
    {
        if (config('lessons.require_approval')) {
            $plan->update(['status' => 'submitted', 'submitted_at' => now(), 'review_comment' => null]);
        } else {
            $plan->update(['status' => 'approved', 'submitted_at' => now(), 'reviewed_at' => now()]);
        }
    }

    private function owns(LessonPlan $plan): bool
    {
        $teacher = LessonKit::teacher();

        return $teacher !== null && (int) $teacher->id === (int) $plan->teacher_id;
    }

    private function authorizeOwner(LessonPlan $plan): void
    {
        abort_unless($this->owns($plan), 403, 'Only the teacher who wrote this plan can change it.');
    }

    private function authorizeView(LessonPlan $plan): void
    {
        abort_unless(LessonKit::isLeader() || $this->owns($plan), 403);
    }
}