<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StrandController extends Controller
{
    public function store(Request $request, Subject $subject): RedirectResponse
    {
        $data = $this->validated($request, $subject);
        $data['sort_order'] = ((int) $subject->strands()->max('sort_order')) + 1;

        $subject->strands()->create($data);

        return redirect()
            ->route('subjects.show', $subject)
            ->with('success', 'Strand added successfully.');
    }

    public function update(Request $request, Strand $strand): RedirectResponse
    {
        $strand->update($this->validated($request, $strand->subject));

        return redirect()
            ->route('subjects.show', $strand->subject_id)
            ->with('success', 'Strand updated successfully.');
    }

    public function destroy(Strand $strand): RedirectResponse
    {
        $subjectId = $strand->subject_id;
        $strand->delete();

        return redirect()
            ->route('subjects.show', $subjectId)
            ->with('success', 'Strand and its sub-strands deleted.');
    }

    private function validated(Request $request, Subject $subject): array
    {
        $data = $request->validate([
            'number'          => ['nullable', 'string', 'max:10'],
            'name'            => ['required', 'string', 'max:255'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
        ]);

        if (! empty($data['school_class_id'])) {
            $class = SchoolClass::find($data['school_class_id']);

            if ($class?->level !== $subject->level) {
                throw ValidationException::withMessages([
                    'school_class_id' => 'That grade does not belong to the level of this learning area.',
                ]);
            }
        }

        return $data;
    }
}