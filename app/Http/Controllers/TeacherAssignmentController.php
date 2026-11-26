<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $assignments = TeacherAssignment::with(['teacher.user', 'subject', 'schoolClass', 'section'])
            ->when($request->teacher_id, fn ($q, $id) => $q->where('teacher_id', $id))
            ->when($request->school_class_id, fn ($q, $id) => $q->where('school_class_id', $id))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // Approximate weekly workload per teacher.
        // "All sections" counts once per section of that class.
        $workload = TeacherAssignment::with(['teacher.user', 'subject', 'schoolClass.sections'])
            ->get()
            ->groupBy('teacher_id')
            ->map(function ($items) {
                return [
                    'teacher' => $items->first()->teacher,
                    'count'   => $items->count(),
                    'lessons' => $items->sum(function ($a) {
                        $multiplier = $a->section_id ? 1 : max(1, $a->schoolClass->sections->count());

                        return $a->subject->lessons_per_week * $multiplier;
                    }),
                ];
            })
            ->sortByDesc('lessons')
            ->values();

        return view('assignments.index', [
            'assignments' => $assignments,
            'workload'    => $workload,
            'teachers'    => Teacher::with('user')->get()->sortBy(fn ($t) => $t->user?->name)->values(),
            'classes'     => SchoolClass::orderBy('name')->get()->sortBy('name', SORT_NATURAL)->values(),
            'stats' => [
                'teachers'    => TeacherAssignment::distinct()->count('teacher_id'),
                'assignments' => TeacherAssignment::count(),
                'subjects'    => Subject::count(),
                'unstaffed'   => Subject::doesntHave('assignments')->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('assignments.create', [
            'teachers' => Teacher::with('user')
                ->where('status', 'active')
                ->get()
                ->sortBy(fn ($t) => $t->user?->name)
                ->values(),
            'classes' => SchoolClass::with('sections')->orderBy('name')->get()
                ->sortBy('name', SORT_NATURAL)->values(),
            'subjects'        => Subject::orderBy('name')->get(),
            'selectedTeacher' => $request->query('teacher'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'teacher_id'      => ['required', 'exists:teachers,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id'      => ['nullable', 'exists:sections,id'],
            'subject_id'      => ['required', 'exists:subjects,id'],
        ]);

        $class   = SchoolClass::findOrFail($data['school_class_id']);
        $subject = Subject::findOrFail($data['subject_id']);
        $sectionId = $data['section_id'] ?? null;

        if ($sectionId && Section::find($sectionId)?->school_class_id !== $class->id) {
            return back()->withInput()->withErrors([
                'section_id' => 'That section does not belong to the selected class.',
            ]);
        }

        if ($class->level === null) {
            return back()->withInput()->withErrors([
                'school_class_id' => "The CBC level of \"{$class->name}\" could not be recognised. Name classes like PP1, Grade 4 or Grade 10.",
            ]);
        }

        if ($class->level !== $subject->level) {
            return back()->withInput()->withErrors([
                'subject_id' => "{$subject->name} is a {$subject->level_short} learning area and cannot be assigned to {$class->name}.",
            ]);
        }

        // One teacher per learning area, class and section
        $conflict = TeacherAssignment::with('teacher.user')
            ->where('subject_id', $subject->id)
            ->where('school_class_id', $class->id)
            ->when($sectionId, function ($q) use ($sectionId) {
                $q->where(function ($w) use ($sectionId) {
                    $w->whereNull('section_id')->orWhere('section_id', $sectionId);
                });
            })
            ->first();

        if ($conflict) {
            $who = $conflict->teacher?->user?->name ?? 'another teacher';

            return back()->withInput()->withErrors([
                'subject_id' => "{$subject->name} is already assigned to {$who} for {$class->name}. Remove that assignment first.",
            ]);
        }

        TeacherAssignment::create([
            'teacher_id'      => $data['teacher_id'],
            'subject_id'      => $subject->id,
            'school_class_id' => $class->id,
            'section_id'      => $sectionId,
        ]);

        return redirect()
            ->route('assignments.index')
            ->with('success', 'Teacher assigned successfully.');
    }

    public function destroy(TeacherAssignment $assignment): RedirectResponse
    {
        $assignment->delete();

        return redirect()
            ->route('assignments.index')
            ->with('success', 'Assignment removed.');
    }
}