<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function create(Request $request): View
    {
        return view('sections.create', [
            'classes'       => $this->classes(),
            'selectedClass' => $request->query('class'),
            'teachers'      => $this->teachers(),
            'taken'         => $this->takenTeachers(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Section::create($this->validated($request));

        return redirect()
            ->route('classes.index')
            ->with('success', 'Section added successfully.');
    }

    public function edit(Section $section): View
    {
        return view('sections.edit', [
            'section'  => $section,
            'classes'  => $this->classes(),
            'teachers' => $this->teachers($section->class_teacher_id),
            'taken'    => $this->takenTeachers(),
        ]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $section->update($this->validated($request, $section));

        return redirect()
            ->route('classes.index')
            ->with('success', 'Section updated successfully.');
    }

    public function destroy(Section $section): RedirectResponse
    {
        if ($section->students()->exists()) {
            return redirect()
                ->route('classes.index')
                ->with('error', 'This section still has students. Move or remove them before deleting it.');
        }

        $section->delete();

        return redirect()
            ->route('classes.index')
            ->with('success', 'Section deleted successfully.');
    }

    /* ---------------------------------------------------------------- */

    private function validated(Request $request, ?Section $section = null): array
    {
        return $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('sections', 'name')
                    ->where('school_class_id', $request->input('school_class_id'))
                    ->ignore($section?->id),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'class_teacher_id' => [
                'nullable', 'exists:teachers,id',
                Rule::unique('sections', 'class_teacher_id')->ignore($section?->id),
            ],
        ], [
            'name.unique'             => 'This class already has a section with that name.',
            'class_teacher_id.unique' => 'That teacher is already the class teacher of another section.',
        ]);
    }

    private function classes()
    {
        return SchoolClass::orderBy('name')->get()->sortBy('name', SORT_NATURAL)->values();
    }

    /**
     * Active teachers, plus the section's current class teacher even if no longer active.
     */
    private function teachers(?int $currentId = null)
    {
        return Teacher::with('user')
            ->where(function ($q) use ($currentId) {
                $q->where('status', 'active')
                  ->when($currentId, fn ($w) => $w->orWhere('id', $currentId));
            })
            ->get()
            ->sortBy(fn ($t) => $t->user?->name)
            ->values();
    }

    /**
     * Sections that already have a class teacher, keyed by teacher id.
     */
    private function takenTeachers()
    {
        return Section::with('schoolClass')
            ->whereNotNull('class_teacher_id')
            ->get()
            ->keyBy('class_teacher_id');
    }
}