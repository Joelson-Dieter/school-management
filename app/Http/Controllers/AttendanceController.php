<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceRecord;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Support\Notify\Notifier;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $sections = $this->accessibleSections();
        $date     = $this->parseDate($request->input('date'), today());
        $section  = $request->filled('section_id')
            ? $sections->firstWhere('id', (int) $request->input('section_id'))
            : null;

        $students   = collect();
        $attendance = null;
        $records    = collect();

        if ($section) {
            $students   = $this->learners($section);
            $attendance = Attendance::with(['records', 'taker'])
                ->where('section_id', $section->id)
                ->whereDate('date', $date)
                ->first();
            $records = $attendance ? $attendance->records->keyBy('student_id') : collect();
        }

        // Day overview across the sections this user can see
        $attendanceIds = Attendance::whereIn('section_id', $sections->pluck('id'))
            ->whereDate('date', $date)
            ->pluck('id');

        $counts = AttendanceRecord::whereIn('attendance_id', $attendanceIds)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('attendance.index', [
            'sections'   => $sections,
            'section'    => $section,
            'date'       => $date,
            'students'   => $students,
            'attendance' => $attendance,
            'records'    => $records,
            'stats' => [
                'marked'   => $attendanceIds->count(),
                'sections' => $sections->count(),
                'present'  => (int) ($counts['present'] ?? 0),
                'late'     => (int) ($counts['late'] ?? 0),
                'absent'   => (int) ($counts['absent'] ?? 0),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'section_id'         => ['required', 'exists:sections,id'],
            'date'               => ['required', 'date', 'before_or_equal:today'],
            'records'            => ['required', 'array'],
            'records.*.status'   => ['required', Rule::in(array_keys(AttendanceRecord::STATUSES))],
            'records.*.remarks'  => ['nullable', 'string', 'max:255'],
        ]);

        $section = $this->accessibleSections()->firstWhere('id', (int) $data['section_id']);
        abort_unless($section, 403, 'You are not allowed to take attendance for this section.');

        $date     = Carbon::parse($data['date'])->toDateString();
        $validIds = $this->learners($section)->pluck('id');

        DB::transaction(function () use ($data, $section, $date, $validIds) {
            $attendance = Attendance::updateOrCreate(
                ['section_id' => $section->id, 'date' => $date],
                ['taken_by' => auth()->id()]
            );

            foreach ($data['records'] as $studentId => $row) {
                if (! $validIds->contains((int) $studentId)) {
                    continue;
                }

                AttendanceRecord::updateOrCreate(
                    ['attendance_id' => $attendance->id, 'student_id' => (int) $studentId],
                    [
                        'status'  => $row['status'],
                        'remarks' => ! empty(trim((string) ($row['remarks'] ?? ''))) ? trim($row['remarks']) : null,
                    ]
                );
            }
        });
        try {
            Notifier::absencesForRegister($section->id, $date);
        } catch (\Throwable $e) {
            report($e);
        }
        return redirect()
            ->route('attendance.index', ['section_id' => $section->id, 'date' => $date])
            ->with('success', 'Attendance saved successfully.');
    }

    public function summary(Request $request): View
    {
        $sections = $this->accessibleSections();
        $section  = $request->filled('section_id')
            ? $sections->firstWhere('id', (int) $request->input('section_id'))
            : null;

        $from = $this->parseDate($request->input('from'), today()->startOfMonth());
        $to   = $this->parseDate($request->input('to'), today());

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $rows = collect();
        $days = 0;

        if ($section) {
            $attendanceIds = Attendance::where('section_id', $section->id)
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->pluck('id');

            $days = $attendanceIds->count();

            $grouped = AttendanceRecord::whereIn('attendance_id', $attendanceIds)
                ->selectRaw('student_id, status, count(*) as total')
                ->groupBy('student_id', 'status')
                ->get()
                ->groupBy('student_id');

            $rows = $this->learners($section)->map(function ($student) use ($grouped) {
                $c = ($grouped->get($student->id) ?? collect())->pluck('total', 'status');

                $present = (int) ($c['present'] ?? 0);
                $late    = (int) ($c['late'] ?? 0);
                $absent  = (int) ($c['absent'] ?? 0);
                $excused = (int) ($c['excused'] ?? 0);
                $marked  = $present + $late + $absent + $excused;

                return [
                    'student' => $student,
                    'present' => $present,
                    'late'    => $late,
                    'absent'  => $absent,
                    'excused' => $excused,
                    'marked'  => $marked,
                    'rate'    => $marked > 0 ? (int) round(($present + $late) / $marked * 100) : null,
                ];
            });
        }

        $rated = $rows->whereNotNull('rate');

        return view('attendance.summary', [
            'sections' => $sections,
            'section'  => $section,
            'from'     => $from,
            'to'       => $to,
            'rows'     => $rows,
            'days'     => $days,
            'stats' => [
                'days'     => $days,
                'average'  => $rated->isNotEmpty() ? (int) round($rated->avg('rate')) : null,
                'absences' => (int) $rows->sum('absent'),
                'low'      => $rated->where('rate', '<', 75)->count(),
            ],
        ]);
    }

    /* ---------------------------------------------------------------- */

    /**
     * Sections the current user may take attendance for.
     * Admins: all. Teachers: sections of grades they are assigned to
     * (or the specific section when the assignment names one).
     */
    private function accessibleSections()
    {
        $user  = auth()->user();
        $query = Section::with('schoolClass');

            if (! $user->hasAnyRole(['admin', 'headteacher'])) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            abort_unless($teacher, 403, 'Your account has no teacher profile.');

            $assignments = TeacherAssignment::where('teacher_id', $teacher->id)->get();
            $classIds    = $assignments->whereNull('section_id')->pluck('school_class_id');
                        $sectionIds  = $assignments->whereNotNull('section_id')->pluck('section_id')
                ->merge(Section::where('class_teacher_id', $teacher->id)->pluck('id'));

            $query->where(function ($q) use ($classIds, $sectionIds) {
                $q->whereIn('school_class_id', $classIds)
                  ->orWhereIn('id', $sectionIds);
            });
        }

        return $query->get()
            ->sortBy(fn ($s) => ($s->schoolClass?->name ?? '') . ' ' . $s->name, SORT_NATURAL)
            ->values();
    }

    private function learners(Section $section)
    {
        return Student::where('section_id', $section->id)
            ->where('status', 'active')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    private function parseDate(?string $value, CarbonInterface $default): Carbon
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : Carbon::instance($default)->startOfDay();
        } catch (\Throwable) {
            return Carbon::instance($default)->startOfDay();
        }
    }
}