<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Strand;
use App\Models\Student;
use App\Models\SubStrand;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Support\Cbc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $this->currentTeacher();

        $base = Assessment::query()
            ->when($teacher, fn ($q) => $q->where('teacher_id', $teacher->id));

        $assessments = (clone $base)
            ->with(['subject', 'schoolClass', 'section', 'strand', 'subStrand', 'teacher.user'])
            ->withCount('results')
            ->when($request->school_class_id, fn ($q, $id) => $q->where('school_class_id', $id))
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->term, fn ($q, $term) => $q->where('term', $term))
            ->latest('assessed_on')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $classes = SchoolClass::whereIn('id', (clone $base)->pluck('school_class_id')->unique())
            ->get()
            ->sortBy('name', SORT_NATURAL)
            ->values();

        return view('assessments.index', [
            'assessments' => $assessments,
            'classes'     => $classes,
            'stats' => [
                'total'     => (clone $base)->count(),
                'formative' => (clone $base)->where('type', 'formative')->count(),
                'summative' => (clone $base)->where('type', 'summative')->count(),
                'learners'  => AssessmentResult::whereHas('assessment', function ($q) use ($teacher) {
                    $q->when($teacher, fn ($w) => $w->where('teacher_id', $teacher->id));
                })->distinct()->count('student_id'),
            ],
        ]);
    }

    public function create(): View
    {
        $assignments = $this->assignmentsQuery()->get()
            ->sortBy(fn ($a) => $a->schoolClass?->name . $a->subject?->name, SORT_NATURAL)
            ->values();

        $strands = Strand::with('subStrands')
            ->whereIn('subject_id', $assignments->pluck('subject_id')->unique())
            ->orderBy('sort_order')
            ->get();

        // Kenyan school terms: Jan-Apr, May-Aug, Sep-Dec
        $month = now()->month;
        $term  = $month <= 4 ? 1 : ($month <= 8 ? 2 : 3);

        return view('assessments.create', [
            'assignments' => $assignments,
            'strands'     => $strands,
            'isAdmin'     => $this->currentTeacher() === null,
            'defaultTerm' => $term,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'integer'],
            'strand_id'     => ['nullable', 'exists:strands,id'],
            'sub_strand_id' => ['nullable', 'exists:sub_strands,id'],
            'title'         => ['required', 'string', 'max:200'],
            'type'          => ['required', Rule::in(array_keys(Assessment::TYPES))],
            'method'        => ['nullable', Rule::in(array_keys(Assessment::METHODS))],
            'term'          => ['required', 'integer', 'between:1,3'],
            'year'          => ['required', 'integer', 'between:2020,2100'],
            'assessed_on'   => ['required', 'date'],
            'max_score'     => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $assignment = $this->assignmentsQuery()->with('schoolClass')->find($data['assignment_id']);
        abort_unless($assignment, 403, 'You are not assigned to that class and learning area.');

        if (! empty($data['strand_id'])) {
            $strand = Strand::find($data['strand_id']);

            if ($strand->subject_id !== $assignment->subject_id
                || ($strand->school_class_id && $strand->school_class_id !== $assignment->school_class_id)) {
                throw ValidationException::withMessages([
                    'strand_id' => 'That strand does not belong to this learning area and grade.',
                ]);
            }
        }

        if (! empty($data['sub_strand_id'])) {
            $sub = SubStrand::find($data['sub_strand_id']);

            if (empty($data['strand_id']) || $sub->strand_id !== (int) $data['strand_id']) {
                throw ValidationException::withMessages([
                    'sub_strand_id' => 'Pick the strand first, then one of its sub-strands.',
                ]);
            }
        }

        $assessment = Assessment::create([
            'teacher_id'      => $assignment->teacher_id,
            'subject_id'      => $assignment->subject_id,
            'school_class_id' => $assignment->school_class_id,
            'section_id'      => $assignment->section_id,
            'strand_id'       => $data['strand_id'] ?? null,
            'sub_strand_id'   => $data['sub_strand_id'] ?? null,
            'title'           => $data['title'],
            'type'            => $data['type'],
            'method'          => $data['method'] ?? null,
            'term'            => $data['term'],
            'year'            => $data['year'],
            'assessed_on'     => $data['assessed_on'],
            'max_score'       => $data['max_score'],
            'scale'           => Cbc::scaleForLevel($assignment->schoolClass?->level),
        ]);

        return redirect()
            ->route('assessments.show', $assessment)
            ->with('success', 'Assessment created. Record each learner\'s performance below.');
    }

    public function show(Assessment $assessment): View
    {
        $this->authorizeAssessment($assessment);

        $assessment->load(['subject', 'strand', 'subStrand', 'schoolClass', 'section', 'teacher.user', 'results']);

        $students = $this->learnersFor($assessment);
        $results  = $assessment->results->keyBy('student_id');

        // Distribution of levels and class average
        $distribution = collect(Cbc::ratings($assessment->scale))
            ->map(fn ($r, $code) => $assessment->results->where('level', $code)->count());

        $scored  = $assessment->results->whereNotNull('score');
        $average = $scored->isNotEmpty()
            ? round($scored->avg('score') / $assessment->max_score * 100, 1)
            : null;

        return view('assessments.show', [
            'assessment'   => $assessment,
            'students'     => $students,
            'results'      => $results,
            'ratings'      => Cbc::ratings($assessment->scale),
            'distribution' => $distribution,
            'average'      => $average,
            'bands'        => collect(Cbc::ratings($assessment->scale))
                ->map(fn ($r, $code) => ['code' => $code, 'min' => $r['min']])
                ->values(),
        ]);
    }

    public function saveResults(Request $request, Assessment $assessment): RedirectResponse
    {
        $this->authorizeAssessment($assessment);

        $request->validate([
            'results'           => ['nullable', 'array'],
            'results.*.score'   => ['nullable', 'numeric', 'min:0', 'max:' . $assessment->max_score],
            'results.*.level'   => ['nullable', Rule::in(array_keys(Cbc::ratings($assessment->scale)))],
            'results.*.remarks' => ['nullable', 'string', 'max:500'],
        ], [
            'results.*.score.max' => "A score cannot be higher than {$assessment->max_score}.",
        ]);

        $validIds = $this->learnersFor($assessment)->pluck('id');

        DB::transaction(function () use ($request, $assessment, $validIds) {
            foreach ($request->input('results', []) as $studentId => $row) {
                if (! $validIds->contains((int) $studentId)) {
                    continue;
                }

                $score   = isset($row['score']) && $row['score'] !== '' ? (float) $row['score'] : null;
                $level   = ! empty($row['level']) ? $row['level'] : null;
                $remarks = ! empty(trim((string) ($row['remarks'] ?? ''))) ? trim($row['remarks']) : null;

                $match = ['assessment_id' => $assessment->id, 'student_id' => (int) $studentId];

                if ($score === null && $level === null && $remarks === null) {
                    AssessmentResult::where($match)->get()->each->delete();
                    continue;
                }

                // No level picked: work it out from the score
                if ($level === null && $score !== null) {
                    $level = Cbc::ratingFromPercentage($score / $assessment->max_score * 100, $assessment->scale);
                }

                AssessmentResult::updateOrCreate($match, [
                    'score'   => $score,
                    'level'   => $level,
                    'remarks' => $remarks,
                ]);
            }
        });

        return redirect()
            ->route('assessments.show', $assessment)
            ->with('success', 'Results saved successfully.');
    }

    public function destroy(Assessment $assessment): RedirectResponse
    {
        $this->authorizeAssessment($assessment);

        $assessment->delete();

        return redirect()
            ->route('assessments.index')
            ->with('success', 'Assessment and its results deleted.');
    }

    /* ---------------------------------------------------------------- */

    /**
     * null for admins (they see everything); the Teacher record for teachers.
     */
    private function currentTeacher(): ?Teacher
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return null;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();
        abort_unless($teacher, 403, 'Your account has no teacher profile.');

        return $teacher;
    }

    private function assignmentsQuery()
    {
        $teacher = $this->currentTeacher();

        return TeacherAssignment::with(['teacher.user', 'subject', 'schoolClass', 'section'])
            ->when($teacher, fn ($q) => $q->where('teacher_id', $teacher->id));
    }

    private function authorizeAssessment(Assessment $assessment): void
    {
        $teacher = $this->currentTeacher();

        abort_if($teacher && $assessment->teacher_id !== $teacher->id, 403);
    }

    private function learnersFor(Assessment $assessment)
    {
        $sectionIds = $assessment->section_id
            ? [$assessment->section_id]
            : Section::where('school_class_id', $assessment->school_class_id)->pluck('id');

        return Student::with('section')
            ->whereIn('section_id', $sectionIds)
            ->where('status', 'active')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }
}