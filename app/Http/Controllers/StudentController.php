<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Invoice;

class StudentController extends Controller
{
    /**
     * List students with search, filters and summary statistics.
     */
    public function index(Request $request): View
    {
        $students = Student::with('section.schoolClass')
            ->when($request->search, function ($query, $search) {
                // Grouped so the OR conditions don't override the other filters
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('admission_no', 'like', "%{$search}%");
                });
            })
            ->when($request->section_id, fn ($q, $id) => $q->where('section_id', $id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('students.index', [
            'students' => $students,
            'sections' => Section::with('schoolClass')->get(),
            'stats' => [
                'total'  => Student::count(),
                'active' => Student::where('status', 'active')->count(),
                'male'   => Student::where('gender', 'male')->count(),
                'female' => Student::where('gender', 'female')->count(),
            ],
        ]);
    }

    /**
     * Show the form for creating a student.
     */
    public function create(): View
    {
        return view('students.create', [
            'sections' => Section::with('schoolClass')->get(),
        ]);
    }

    /**
     * Store a new student.
     */
    public function store(StoreStudentRequest $request): RedirectResponse
    {
        Student::create($request->validated());

        return redirect()
            ->route('students.index')
            ->with('success', 'Student added successfully.');
    }

    /**
     * Show a student's profile.
     */
    public function show(Student $student): View
    {
        $student->load('section.schoolClass');

        return view('students.show', compact('student'));
    }

    /**
     * Show the form for editing a student.
     */
    public function edit(Student $student): View
    {
        return view('students.edit', [
            'student'  => $student,
            'sections' => Section::with('schoolClass')->get(),
        ]);
    }

    /**
     * Update a student.
     */
    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->validated());

        return redirect()
            ->route('students.index')
            ->with('success', 'Student updated successfully.');
    }

       /**
     * Delete a student.
     */
    public function destroy(Student $student): RedirectResponse
    {
        if (Invoice::where('student_id', $student->id)->exists()) {
            return redirect()
                ->route('students.index')
                ->with('error', "{$student->full_name} has fee records and cannot be deleted. Change their status to Transferred or Graduated instead.");
        }

        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully.');
    }
}