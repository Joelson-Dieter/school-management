<?php

namespace App\Http\Controllers;

use App\Models\ReportComment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Support\ReportCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Support\Placement;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $classes = $this->accessibleClasses();
        [$term, $year] = $this->period($request);

        $class = $request->filled('school_class_id')
            ? $classes->firstWhere('id', (int) $request->input('school_class_id'))
            : null;

        $students = collect();
        $report   = null;

        if ($class) {
            $students = $this->learners($class, $request->input('section_id'));
            $report   = ReportCard::build($class, $students, $term, $year);
        }

        return view('reports.index', compact('classes', 'class', 'students', 'report', 'term', 'year'));
    }

    public function student(Request $request, Student $student): View
    {
        $student->load('section.schoolClass', 'section.classTeacher.user');

        $class = $student->section?->schoolClass;
        abort_unless($class, 404);
        $this->authorizeClass($class);

        [$term, $year] = $this->period($request);

        // After a promotion, show the class the learner was in during that year
        $class = Placement::apply($student, $year) ?? $class;

        $report = ReportCard::build($class, collect([$student]), $term, $year);

        return view('reports.student', compact('student', 'class', 'report', 'term', 'year'));
    }

    public function classSheet(Request $request): View
    {
        $request->validate(['school_class_id' => ['required', 'exists:school_classes,id']]);

        $class = SchoolClass::with('sections')->findOrFail($request->input('school_class_id'));
        $this->authorizeClass($class);

        [$term, $year] = $this->period($request);

        $students = $this->learners($class, $request->input('section_id'));
        $report   = ReportCard::build($class, $students, $term, $year);

        return view('reports.class', compact('class', 'students', 'report', 'term', 'year'));
    }

    /**
     * Comment entry sheet for a whole grade.
     */
    public function comments(Request $request): View
    {
        $classes = $this->accessibleClasses();
        [$term, $year] = $this->period($request);

        $class = $request->filled('school_class_id')
            ? $classes->firstWhere('id', (int) $request->input('school_class_id'))
            : null;

        $students = collect();
        $comments = collect();
        $report   = null;

        if ($class) {
            $students = $this->learners($class, $request->input('section_id'));
            $comments = ReportComment::whereIn('student_id', $students->pluck('id'))
                ->where('term', $term)
                ->where('year', $year)
                ->get()
                ->keyBy('student_id');
            $report = ReportCard::build($class, $students, $term, $year);
        }

        return view('reports.comments', [
            'classes'     => $classes,
            'class'       => $class,
            'students'    => $students,
            'comments'    => $comments,
            'report'      => $report,
            'term'        => $term,
            'year'        => $year,
            // True for anyone who may write the head teacher's comment
            'isAdmin'     => $this->fullAccess(),
            'editableIds' => $this->classCommentStudentIds($students),
        ]);
    }

    public function saveComments(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id'          => ['required', 'exists:school_classes,id'],
            'section_id'               => ['nullable', 'integer'],
            'term'                     => ['required', 'integer', 'between:1,3'],
            'year'                     => ['required', 'integer', 'between:2020,2100'],
            'comments'                 => ['nullable', 'array'],
            'comments.*.class_teacher' => ['nullable', 'string', 'max:500'],
            'comments.*.head_teacher'  => ['nullable', 'string', 'max:500'],
        ]);

        $class = SchoolClass::with('sections')->findOrFail($data['school_class_id']);
        $this->authorizeClass($class);

        $canWriteHead = $this->fullAccess();
        $students     = $this->learners($class);
        $validIds     = $students->pluck('id');
        $classEditIds = $this->classCommentStudentIds($students);

        DB::transaction(function () use ($data, $canWriteHead, $validIds, $classEditIds) {
            foreach ($data['comments'] ?? [] as $studentId => $row) {
                if (! $validIds->contains((int) $studentId)) {
                    continue;
                }

                $comment = ReportComment::firstOrNew([
                    'student_id' => (int) $studentId,
                    'term'       => $data['term'],
                    'year'       => $data['year'],
                ]);

                // Only an admin or the learner's designated class teacher may write this
                if ($classEditIds->contains((int) $studentId) && array_key_exists('class_teacher', $row)) {
                    $value = trim((string) $row['class_teacher']) ?: null;

                    if ($value !== $comment->class_teacher_comment) {
                        $comment->class_teacher_comment = $value;
                        $comment->class_teacher_by      = $value ? auth()->id() : null;
                    }
                }

                // Only an admin or the headteacher may write the head teacher's comment
                if ($canWriteHead && array_key_exists('head_teacher', $row)) {
                    $value = trim((string) $row['head_teacher']) ?: null;

                    if ($value !== $comment->head_teacher_comment) {
                        $comment->head_teacher_comment = $value;
                        $comment->head_teacher_by      = $value ? auth()->id() : null;
                    }
                }

                if (blank($comment->class_teacher_comment) && blank($comment->head_teacher_comment)) {
                    if ($comment->exists) {
                        $comment->delete();
                    }
                    continue;
                }

                $comment->save();
            }
        });

        return redirect()
            ->route('reports.comments', array_filter([
                'school_class_id' => $class->id,
                'section_id'      => $data['section_id'] ?? null,
                'term'            => $data['term'],
                'year'            => $data['year'],
            ]))
            ->with('success', 'Comments saved successfully.');
    }

    /* ---------------------------------------------------------------- */

    /**
     * Administrators and the headteacher see every grade.
     */
    private function fullAccess(): bool
    {
        return auth()->user()->hasAnyRole(['admin', 'headteacher']);
    }

    /**
     * Grades the user may open. Teachers see grades they are assigned to,
     * plus grades where they are a section's class teacher.
     */
    private function accessibleClasses()
    {
        $user = auth()->user();

        $query = SchoolClass::with('sections');

        if (! $this->fullAccess()) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            abort_unless($teacher, 403, 'Your account has no teacher profile.');

            $query->whereIn(
                'id',
                TeacherAssignment::where('teacher_id', $teacher->id)->pluck('school_class_id')
                    ->merge(Section::where('class_teacher_id', $teacher->id)->pluck('school_class_id'))
                    ->unique()
                    ->values()
            );
        }

        return $query->get()->sortBy('name', SORT_NATURAL)->values();
    }

    private function authorizeClass(SchoolClass $class): void
    {
        if ($this->fullAccess()) {
            return;
        }

        $teacher = Teacher::where('user_id', auth()->id())->first();

        abort_unless(
            $teacher && (
                TeacherAssignment::where('teacher_id', $teacher->id)
                    ->where('school_class_id', $class->id)->exists()
                || Section::where('class_teacher_id', $teacher->id)
                    ->where('school_class_id', $class->id)->exists()
            ),
            403
        );
    }

    /**
     * Learners whose class teacher comment the current user may write:
     * everyone for admins, only their own section for a designated class teacher.
     */
    private function classCommentStudentIds($students)
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return collect($students)->pluck('id');
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        if (! $teacher) {
            return collect();
        }

        return collect($students)
            ->filter(fn ($s) => $s->section?->class_teacher_id === $teacher->id)
            ->pluck('id');
    }

    private function learners(SchoolClass $class, $sectionId = null)
    {
        $class->loadMissing('sections');

        return Student::with('section.classTeacher.user')
            ->whereIn('section_id', $class->sections->pluck('id'))
            ->when($sectionId, fn ($q, $id) => $q->where('section_id', $id))
            ->where('status', 'active')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    /**
     * @return array{0:int, 1:int} [term, year]
     */
    private function period(Request $request): array
    {
        $month = now()->month;
        $defaultTerm = $month <= 4 ? 1 : ($month <= 8 ? 2 : 3);

        $term = max(1, min(3, (int) $request->input('term', $defaultTerm)));
        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));

        return [$term, $year];
    }
}