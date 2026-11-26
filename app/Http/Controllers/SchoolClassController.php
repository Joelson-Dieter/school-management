<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(): View
    {
        $classes = SchoolClass::query()
            ->withCount('sections')
            ->with([
                'sections' => fn ($q) => $q
                    ->withCount([
                        'students' => fn ($s) => $s->where('status', 'active'),
                    ])
                    ->orderBy('name'),
            ])
            ->orderBy('name')
            ->get();

        return view('classes.index', [
            'classes' => $classes,
            'stats' => [
                'classes' => SchoolClass::count(),
                'sections' => Section::count(),
                'students' => Student::where('status', 'active')->count(),
                'capacity' => (int) Section::sum('capacity'),
            ],
        ]);
    }

    public function create(): View
    {
        return view('classes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'unique:school_classes,name',
            ],
        ]);

        SchoolClass::create($data);

        return redirect()
            ->route('classes.index')
            ->with('success', 'Class added successfully. You can now add sections to it.');
    }

    public function edit(SchoolClass $schoolClass): View
    {
        $schoolClass->load([
            'sections' => fn ($query) => $query->orderBy('name'),
        ]);

        $teachers = Teacher::with('user')
            ->orderBy('id')
            ->get();

        return view('classes.edit', compact(
            'schoolClass',
            'teachers'
        ));
    }

    public function update(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('school_classes', 'name')
                    ->ignore($schoolClass->id),
            ],

            'sections' => ['present', 'array'],

            'sections.*.id' => [
                'nullable',
                'integer',
                'distinct',
            ],

            'sections.*.name' => [
                'nullable',
                'string',
                'max:100',
            ],

            'sections.*.capacity' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'sections.*.class_teacher_id' => [
                'nullable',
                'integer',
                'exists:teachers,id',
            ],

            'sections.*._delete' => [
                'nullable',
                'boolean',
            ],
        ]);

        $sections = $data['sections'];

        $errors = [];
        $seenNames = [];
        $seenTeachers = [];
        $submittedSectionIds = [];

        /*
         * First pass:
         * Validate section ownership, names, teacher assignments
         * and deletion rules.
         */
        foreach ($sections as $index => $sectionData) {
            $sectionId = $sectionData['id'] ?? null;
            $deleting = !empty($sectionData['_delete']);

            $existingSection = null;

            if ($sectionId) {
                $existingSection = $schoolClass->sections()
                    ->whereKey($sectionId)
                    ->first();

                if (!$existingSection) {
                    $errors["sections.{$index}.id"] =
                        'This section does not belong to the selected class.';

                    continue;
                }

                $submittedSectionIds[] = $existingSection->id;
            }

            if ($deleting) {
                if (!$existingSection) {
                    continue;
                }

                if (
                    $existingSection->students()->exists() ||
                    $existingSection->timetableEntries()->exists()
                ) {
                    $errors["sections.{$index}._delete"] =
                        "Section {$existingSection->name} cannot be removed because it has students or timetable records.";
                }

                continue;
            }

            $sectionName = trim($sectionData['name'] ?? '');

            if ($sectionName === '') {
                $errors["sections.{$index}.name"] =
                    'Please enter a name for this section.';

                continue;
            }

            $normalizedName = mb_strtolower($sectionName);

            if (isset($seenNames[$normalizedName])) {
                $errors["sections.{$index}.name"] =
                    'Section names must be unique within a class.';
            } else {
                $seenNames[$normalizedName] = true;
            }

            $duplicate = $schoolClass->sections()
                ->where('name', $sectionName)
                ->when(
                    $sectionId,
                    fn ($query) => $query->where('id', '!=', $sectionId)
                )
                ->exists();

            if ($duplicate) {
                $errors["sections.{$index}.name"] =
                    "The section name '{$sectionName}' already exists in this class.";
            }

            /*
             * Ensure a teacher is not assigned to multiple
             * sections in the submitted final arrangement.
             */
            $teacherId = $sectionData['class_teacher_id'] ?? null;

            if ($teacherId) {
                if (isset($seenTeachers[$teacherId])) {
                    $errors["sections.{$index}.class_teacher_id"] =
                        'A teacher can only be assigned to one section.';
                } else {
                    $seenTeachers[$teacherId] = true;
                }
            }
        }

        /*
         * Check whether selected teachers are already assigned
         * to sections outside this update.
         *
         * Existing sections included in this submission are
         * excluded because their assignments will be released
         * before the new assignments are saved.
         */
        foreach ($sections as $index => $sectionData) {
            if (!empty($sectionData['_delete'])) {
                continue;
            }

            $teacherId = $sectionData['class_teacher_id'] ?? null;

            if (!$teacherId) {
                continue;
            }

            $assignedElsewhere = Section::query()
                ->where('class_teacher_id', $teacherId)
                ->when(
                    !empty($submittedSectionIds),
                    fn ($query) => $query->whereNotIn(
                        'id',
                        $submittedSectionIds
                    )
                )
                ->exists();

            if ($assignedElsewhere) {
                $teacher = Teacher::with('user')->find($teacherId);

                $teacherName = $teacher?->user?->name
                    ?? "Teacher #{$teacherId}";

                $errors["sections.{$index}.class_teacher_id"] =
                    "{$teacherName} is already assigned to another section.";
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        /*
         * Save everything in one transaction.
         *
         * Release current teacher assignments first so that
         * teachers can be moved between sections without
         * violating the unique database constraint.
         */
        DB::transaction(function () use (
            $schoolClass,
            $data,
            $sections,
            $submittedSectionIds
        ) {
            $schoolClass->update([
                'name' => $data['name'],
            ]);

            // Temporarily release existing assignments.
            if (!empty($submittedSectionIds)) {
                Section::query()
                    ->whereIn('id', $submittedSectionIds)
                    ->update([
                        'class_teacher_id' => null,
                    ]);
            }

            foreach ($sections as $sectionData) {
                $sectionId = $sectionData['id'] ?? null;
                $deleting = !empty($sectionData['_delete']);

                if ($sectionId) {
                    $section = $schoolClass->sections()
                        ->whereKey($sectionId)
                        ->firstOrFail();

                    if ($deleting) {
                        $section->delete();
                        continue;
                    }

                    $section->update([
                        'name' => trim($sectionData['name']),
                        'capacity' => $sectionData['capacity'] ?? null,
                        'class_teacher_id' => $sectionData['class_teacher_id'] ?? null,
                    ]);
                } else {
                    if (
                        $deleting ||
                        empty(trim($sectionData['name'] ?? ''))
                    ) {
                        continue;
                    }

                    $schoolClass->sections()->create([
                        'name' => trim($sectionData['name']),
                        'capacity' => $sectionData['capacity'] ?? null,
                        'class_teacher_id' => $sectionData['class_teacher_id'] ?? null,
                    ]);
                }
            }
        });

        return redirect()
            ->route('classes.index')
            ->with('success', 'Class and sections updated successfully.');
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        if ($schoolClass->students()->exists()) {
            return redirect()
                ->route('classes.index')
                ->with(
                    'error',
                    "{$schoolClass->name} still has students. Move or remove them before deleting the class."
                );
        }

        $schoolClass->delete();

        return redirect()
            ->route('classes.index')
            ->with('success', 'Class deleted successfully.');
    }
}
