<?php

namespace App\Http\Controllers;

use App\Models\Strand;
use App\Models\SubStrand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubStrandController extends Controller
{
    public function store(Request $request, Strand $strand): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort_order'] = ((int) $strand->subStrands()->max('sort_order')) + 1;

        $strand->subStrands()->create($data);

        return redirect()
            ->route('subjects.show', $strand->subject_id)
            ->with('success', 'Sub-strand added successfully.');
    }

    public function update(Request $request, SubStrand $subStrand): RedirectResponse
    {
        $subStrand->update($this->validated($request));

        return redirect()
            ->route('subjects.show', $subStrand->strand->subject_id)
            ->with('success', 'Sub-strand updated successfully.');
    }

    public function destroy(SubStrand $subStrand): RedirectResponse
    {
        $subjectId = $subStrand->strand->subject_id;
        $subStrand->delete();

        return redirect()
            ->route('subjects.show', $subjectId)
            ->with('success', 'Sub-strand deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'code'                  => ['nullable', 'string', 'max:10'],
            'name'                  => ['required', 'string', 'max:255'],
            'suggested_lessons'     => ['nullable', 'integer', 'min:0', 'max:200'],
            'learning_outcomes'     => ['nullable', 'string', 'max:5000'],
            'key_inquiry_questions' => ['nullable', 'string', 'max:3000'],
            'learning_experiences'  => ['nullable', 'string', 'max:5000'],
        ]);

        $data['suggested_lessons'] = (int) ($data['suggested_lessons'] ?? 0);

        return $data;
    }
}