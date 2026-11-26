<?php

namespace App\Http\Controllers;

use App\Models\LessonPlan;
use App\Models\LessonRecord;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Support\LessonKit;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LessonRecordController extends Controller
{
    public function index(Request $request): View
    {
        $leader  = LessonKit::isLeader();
        $teacher = $leader ? null : LessonKit::actingTeacher();
        $print   = $request->boolean('print');

        $query = LessonRecord::with(['teacher.user', 'subject', 'schoolClass', 'section', 'subStrand', 'strand'])
            ->when($teacher, fn ($q) => $q->where('teacher_id', $teacher->id))
            ->when($leader && $request->teacher_id, fn ($q, $id) => $q->where('teacher_id', $id))
            ->when($request->school_class_id, fn ($q, $c) => $q->where('school_class_id', $c))
            ->when($request->subject_id, fn ($q, $s) => $q->where('subject_id', $s))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->term, fn ($q, $t) => $q->where('term', $t))
            ->when($request->year, fn ($q, $y) => $q->where('year', $y))
            ->when($request->boolean('follow_up'), fn ($q) => $q->where('follow_up_needed', true))
            ->orderBy('lesson_date', $print ? 'asc' : 'desc')->orderBy('id');

        $stats = (clone $query)->reorder()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $records = $print ? $query->limit(600)->get() : $query->paginate(25)->withQueryString();

        return view('lessons.records', [
            'records'   => $records,
            'print'     => $print,
            'stats'     => $stats,
            'leader'    => $leader,
            'teachers'  => $leader ? Teacher::with('user')->get()->sortBy(fn ($t) => $t->user?->name)->values() : collect(),
            'classes'   => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'subjects'  => Subject::orderBy('name')->get(),
            'canCreate' => LessonKit::teacher() !== null,
        ]);
    }

    public function create(Request $request): View
    {
        $teacher = LessonKit::actingTeacher();
        $record  = new LessonRecord(['status' => 'delivered', 'coverage' => 100]);
        $plan    = null;

        if ($request->filled('plan')) {
            $plan = LessonPlan::where('teacher_id', $teacher->id)->find($request->input('plan'));
        }

        if ($plan) {
            $record->fill([
                'lesson_plan_id'  => $plan->id,
                'subject_id'      => $plan->subject_id,
                'school_class_id' => $plan->school_class_id,
                'section_id'      => $plan->section_id,
                'strand_id'       => $plan->strand_id,
                'sub_strand_id'   => $plan->sub_strand_id,
                'time_slot_id'    => $plan->time_slot_id,
                'covered'         => $plan->title,
            ]);
            $record->lesson_date = $plan->lesson_date->isFuture() ? today() : $plan->lesson_date;
        } else {
            $record->fill([
                'subject_id'      => $request->input('subject_id'),
                'school_class_id' => $request->input('school_class_id'),
                'section_id'      => $request->input('section_id'),
                'time_slot_id'    => $request->input('time_slot_id'),
            ]);

            try {
                $date = $request->filled('date') ? Carbon::parse($request->input('date')) : today();
            } catch (\Throwable) {
                $date = today();
            }

            $record->lesson_date = $date->isFuture() ? today() : $date;
        }

        return view('lessons.record_form', LessonKit::formData($teacher->id) + [
            'record'       => $record,
            'editing'      => false,
            'plan'         => $plan,
            'assignmentId' => LessonKit::assignmentId($teacher->id, $record->subject_id, $record->school_class_id, $record->section_id),
            'plans'        => $this->plansFor($teacher),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function edit(LessonRecord $record): View
    {
        $teacher = $this->authorizeOwner($record);

        return view('lessons.record_form', LessonKit::formData($teacher->id) + [
            'record'       => $record,
            'editing'      => true,
            'plan'         => $record->plan,
            'assignmentId' => LessonKit::assignmentId($teacher->id, $record->subject_id, $record->school_class_id, $record->section_id),
            'plans'        => $this->plansFor($teacher),
        ]);
    }

    public function update(Request $request, LessonRecord $record): RedirectResponse
    {
        $this->authorizeOwner($record);

        return $this->save($request, $record);
    }

    public function destroy(LessonRecord $record): RedirectResponse
    {
        $this->authorizeOwner($record);
        $record->delete();

        return redirect()->route('lessons.records')->with('success', 'Record deleted.');
    }

    /* ---------------------------------------------------------------- */

    private function save(Request $request, ?LessonRecord $record): RedirectResponse
    {
        $teacher = LessonKit::actingTeacher();
        $scope   = LessonKit::scope($request, $teacher);

        $data = $request->validate([
            'lesson_date'    => ['required', 'date', 'before_or_equal:today'],
            'time_slot_id'   => ['nullable', 'exists:time_slots,id'],
            'lesson_plan_id' => ['nullable', 'integer'],
            'status'         => ['required', 'in:delivered,partial,not_delivered'],
            'reason'         => ['nullable', 'required_if:status,not_delivered', Rule::in(array_keys(config('lessons.reasons')))],
            'coverage'       => ['nullable', 'integer', 'between:0,100'],
            'covered'        => ['nullable', 'string', 'max:3000'],
            'resources_used' => ['nullable', 'string', 'max:2000'],
            'went_well'      => ['nullable', 'string', 'max:3000'],
            'challenges'     => ['nullable', 'string', 'max:3000'],
            'follow_up'      => ['nullable', 'string', 'max:3000'],
        ], [
            'lesson_date.before_or_equal' => 'You can only record a lesson that has already happened.',
            'reason.required_if'          => 'Say why the lesson did not take place.',
        ]);

        $planId = null;

        if (! empty($data['lesson_plan_id'])) {
            $plan = LessonPlan::where('teacher_id', $teacher->id)->find($data['lesson_plan_id']);
            abort_unless($plan, 403);
            $planId = $plan->id;
        }

        $duplicate = LessonRecord::where('teacher_id', $teacher->id)
            ->where('subject_id', $scope['subject_id'])
            ->where('school_class_id', $scope['school_class_id'])
            ->where('section_id', $scope['section_id'])
            ->whereDate('lesson_date', $data['lesson_date'])
            ->where('time_slot_id', $data['time_slot_id'] ?? null)
            ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'lesson_date' => 'This lesson has already been recorded for that date and slot. Open it from Records of Work to change it.',
            ]);
        }

        $status   = $data['status'];
        $coverage = match ($status) {
            'delivered'     => 100,
            'not_delivered' => 0,
            default         => max(10, min(90, (int) ($data['coverage'] ?? 50))),
        };

        [$present, $total] = $status === 'not_delivered'
            ? [null, null]
            : LessonKit::attendance($scope['school_class_id'], $scope['section_id'], $data['lesson_date']);

        $fields = $scope + [
            'lesson_plan_id'   => $planId,
            'lesson_date'      => Carbon::parse($data['lesson_date']),
            'time_slot_id'     => $data['time_slot_id'] ?? null,
            'term'             => LessonKit::term($data['lesson_date']),
            'year'             => Carbon::parse($data['lesson_date'])->year,
            'status'           => $status,
            'reason'           => $status === 'not_delivered' ? $data['reason'] : null,
            'coverage'         => $coverage,
            'covered'          => $data['covered'] ?? null,
            'resources_used'   => $data['resources_used'] ?? null,
            'went_well'        => $data['went_well'] ?? null,
            'challenges'       => $data['challenges'] ?? null,
            'follow_up'        => $data['follow_up'] ?? null,
            'follow_up_needed' => $request->boolean('follow_up_needed'),
            'learners_present' => $present,
            'learners_total'   => $total,
        ];

        if ($record) {
            $record->update($fields);
        } else {
            $record = LessonRecord::create($fields + ['teacher_id' => $teacher->id]);
        }

        return redirect()->route('lessons.records')
            ->with('success', 'Lesson recorded. You can now add learner evidence for it.')
            ->with('record_id', $record->id);
    }

    private function plansFor(Teacher $teacher)
    {
        return LessonPlan::where('teacher_id', $teacher->id)
            ->where('lesson_date', '>=', today()->subDays(45))
            ->orderByDesc('lesson_date')->limit(60)->get(['id', 'title', 'lesson_date', 'subject_id', 'school_class_id']);
    }

    private function authorizeOwner(LessonRecord $record): Teacher
    {
        $teacher = LessonKit::teacher();

        abort_unless($teacher && (int) $teacher->id === (int) $record->teacher_id, 403, 'Only the teacher who made this record can change it.');

        return $teacher;
    }
}