<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MediaConsentController extends Controller
{
    public function index(Request $request): View
    {
        $classes = SchoolClass::with('sections')->get()->sortBy('name', SORT_NATURAL)->values();
        $class   = $request->filled('school_class_id') ? $classes->firstWhere('id', (int) $request->input('school_class_id')) : null;

        $students = $class
            ? Student::with('section')->where('status', 'active')
                ->whereHas('section', fn ($q) => $q->where('school_class_id', $class->id))
                ->orderBy('first_name')->orderBy('last_name')->get()
            : collect();

        $active = Student::where('status', 'active');

        return view('evidence.consent', [
            'classes'  => $classes,
            'class'    => $class,
            'students' => $students,
            'totals'   => [
                'yes'     => (clone $active)->where('media_consent', true)->count(),
                'no'      => (clone $active)->where('media_consent', false)->count(),
                'unknown' => (clone $active)->whereNull('media_consent')->count(),
            ],
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'consent'         => ['required', 'array'],
            'consent.*'       => ['in:yes,no,unset'],
        ]);

        $allowed = Student::where('status', 'active')
            ->whereHas('section', fn ($q) => $q->where('school_class_id', $data['school_class_id']))
            ->pluck('id')->all();

        $changed = 0;

        DB::transaction(function () use ($data, $allowed, &$changed) {
            foreach ($data['consent'] as $studentId => $value) {
                if (! in_array((int) $studentId, $allowed, true)) {
                    continue;
                }

                $changed += DB::table('students')->where('id', $studentId)->update([
                    'media_consent' => match ($value) { 'yes' => true, 'no' => false, default => null },
                ]);
            }
        });

        return redirect()->route('evidence.consent', ['school_class_id' => $data['school_class_id']])
            ->with('success', 'Photo consent saved.');
    }
}