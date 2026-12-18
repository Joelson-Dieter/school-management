<?php

namespace App\Http\Controllers;
        \App\Support\Audit::note('export', 'Exported the alumni list');

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentExit;
use App\Support\Alumni;
use App\Support\LearnerCsv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AlumniController extends Controller
{
    public function index(Request $request): View
    {
        $filters  = $this->filters($request);
        $students = Alumni::query($filters)->with('section.schoolClass')->paginate(20)->withQueryString();

        return view('alumni.index', [
            'students' => $students,
            'terms'    => $this->academic() ? Alumni::termSummary($students->pluck('id')->all()) : collect(),
            'filters'  => $filters,
            'stats'    => Alumni::stats(),
            'years'    => Alumni::years(),
            'classes'  => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'academic' => $this->academic(),
        ]);
    }

    /**
     * The same list, with the current filters, for the bursar or the office.
     */
    public function export(Request $request): StreamedResponse
    {
        $academic = $this->academic();
        $students = Alumni::query($this->filters($request))->with('section.schoolClass')->limit(5000)->get();
        $terms    = $academic ? Alumni::termSummary($students->pluck('id')->all()) : collect();

        $header = ['Admission No', 'Learner', 'Status', 'Last class', 'Year left', 'Guardian', 'Guardian phone', 'Final balance (KES)', 'Credit (KES)'];

        if ($academic) {
            $header[] = 'Terms with results';
            $header[] = 'Last term on record';
        }

        $rows = $students->map(function ($s) use ($academic, $terms) {
            $row = [
                $s->admission_no,
                $s->full_name,
                ucfirst($s->status),
                trim(($s->section?->schoolClass?->name ?? '') . ' ' . ($s->section?->name ?? '')),
                $s->left_year,
                $s->guardian_name,
                $s->guardian_phone,
                number_format((float) $s->balance, 2, '.', ''),
                number_format((float) $s->credit, 2, '.', ''),
            ];

            if ($academic) {
                $t = $terms->get($s->id);

                $row[] = $t['terms'] ?? 0;
                $row[] = $t ? "Term {$t['last_term']} {$t['last_year']}" : '';
            }

            return $row;
        })->all();

        return response()->streamDownload(function () use ($header, $rows) {
            $handle = fopen('php://output', 'w');
            LearnerCsv::write($handle, $header, $rows);
            fclose($handle);
        }, 'alumni-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Student $student): View
    {
        abort_unless(
            array_key_exists($student->status, Alumni::STATUSES),
            404,
            'Only graduated and transferred learners have a record here.'
        );

        $student->load(['section.schoolClass', 'guardians']);

        $user = auth()->user();

        return view('alumni.show', Alumni::record($student) + [
            'student'  => $student,
            'academic' => $this->academic(),
            'canFees'  => $user->hasAnyRole(['admin', 'bursar']),
            'canEdit'  => $user->hasAnyRole(['admin', 'headteacher']),
            'isAdmin'  => $user->hasRole('admin'),
        ]);
    }

    public function saveExit(Request $request, Student $student): RedirectResponse
    {
        abort_unless(array_key_exists($student->status, Alumni::STATUSES), 404);

        $data = $request->validate([
            'left_on'     => ['nullable', 'date', 'before_or_equal:today'],
            'destination' => ['nullable', 'string', 'max:150'],
            'reason'      => ['nullable', 'string', 'max:200'],
            'notes'       => ['nullable', 'string', 'max:2000'],
        ], [
            'left_on.before_or_equal' => 'The date left cannot be in the future.',
        ]);

        StudentExit::updateOrCreate(
            ['student_id' => $student->id],
            [
                'left_on'     => $data['left_on'] ?? null,
                'destination' => filled($data['destination'] ?? null) ? trim($data['destination']) : null,
                'reason'      => filled($data['reason'] ?? null) ? trim($data['reason']) : null,
                'notes'       => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
                'recorded_by' => $request->user()->id,
            ]
        );

        return redirect()->route('alumni.show', $student)->with('success', 'Leaving details saved.');
    }

    /* ---------------------------------------------------------------- */

    /**
     * Report card history is for administrators and the headteacher. The bursar sees fees only.
     */
    private function academic(): bool
    {
        return auth()->user()->hasAnyRole(['admin', 'headteacher']);
    }

    private function filters(Request $request): array
    {
        return [
            'q'      => trim((string) $request->input('q', '')),
            'status' => in_array($request->input('status'), array_keys(Alumni::STATUSES), true) ? $request->input('status') : null,
            'year'   => $request->filled('year') ? (int) $request->input('year') : null,
            'class'  => $request->filled('school_class_id') ? (int) $request->input('school_class_id') : null,
            'fees'   => in_array($request->input('fees'), ['owing', 'credit', 'clear'], true) ? $request->input('fees') : null,
            'sort'   => in_array($request->input('sort'), ['name', 'left', 'balance', 'admission'], true) ? $request->input('sort') : 'name',
        ];
    }
}