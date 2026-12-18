<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Attendance;
use App\Models\AttendanceRecord;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Strand;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\TimeSlot;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Support\FeeBilling;
use App\Support\ReportCard;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** First match wins when a user has several roles */
    private const PRIORITY = ['admin', 'headteacher', 'bursar', 'teacher', 'parent', 'student'];

    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $user  = $request->user();
        $roles = array_values(array_filter(self::PRIORITY, fn ($r) => $user->hasRole($r)));
        $role  = in_array($request->query('view'), $roles, true) ? $request->query('view') : ($roles[0] ?? null);

        $hour = now()->hour;
        $base = [
            'roles'     => $roles,
            'role'      => $role,
            'greeting'  => $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening'),
            'firstName' => explode(' ', trim($user->name))[0] ?: 'there',
        ];

        if (! $role) {
            // Staff with only a working role go straight to their own area
            if ($user->hasRole('storekeeper')) {
                return redirect()->route('stores.index');
            }

            if ($user->hasRole('counsellor')) {
                return redirect()->route('welfare.index');
            }
            if ($user->hasRole('fundraiser')) {
                return redirect()->route('donors.index');
            }
            if ($user->hasRole('maintenance')) {
                return redirect()->route('maintenance.index');
            }
            if ($user->hasRole('board')) {
                return redirect()->route('board.index');
            }
            if ($user->hasRole('driver')) {
                return redirect()->route('transport.driver');
            }

            if ($user->hasRole('transport')) {
                return redirect()->route('transport.index');
            }
            return view('dashboards.none', $base);
        }

        $data = match ($role) {
                        'admin'   => $this->admin(),
            'headteacher' => \App\Support\HeadteacherDashboard::data(),
            'bursar'  => $this->bursar(),
            'teacher' => $this->teacher($user),
            'parent'  => $this->parent($user, $request),
            'student' => $this->student($user),
        };

        return view("dashboards.{$role}", $base + $data);
    }

    /* ================================================================
     |  ADMIN
     * ================================================================ */

    private function admin(): array
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $learners = Student::where('status', 'active')->count();
        $teachers = Teacher::where('status', 'active')->count();
        $classes  = SchoolClass::count();
        $sections = Section::count();

        // Attendance today
        $counts = AttendanceRecord::join('attendances', 'attendances.id', '=', 'attendance_records.attendance_id')
            ->whereDate('attendances.date', today())
            ->selectRaw('attendance_records.status as status, count(*) as total')
            ->groupBy('attendance_records.status')
            ->pluck('total', 'status');

        $recorded = (int) $counts->sum();
        $attended = (int) ($counts['present'] ?? 0) + (int) ($counts['late'] ?? 0);

        $attendance = [
            'marked'   => Attendance::whereDate('date', today())->count(),
            'sections' => $sections,
            'absent'   => (int) ($counts['absent'] ?? 0),
            'rate'     => $recorded > 0 ? (int) round($attended / $recorded * 100) : null,
        ];

        // Fees snapshot
        $open = Invoice::where('status', 'open')
            ->selectRaw('coalesce(sum(total), 0) as t, coalesce(sum(paid), 0) as p')
            ->first();

        $fees = [
            'month'       => (float) Payment::where('status', 'valid')
                ->whereBetween('paid_on', [today()->startOfMonth()->toDateString(), today()->toDateString()])
                ->sum('amount'),
            'outstanding' => max(0, round((float) $open->t - (float) $open->p, 2)),
        ];

        // Setup checklist
        $classTeachers = Section::whereNotNull('class_teacher_id')->count();
        $parents       = User::role('parent')->count();

        $checklist = [
            ['label' => 'Create classes and sections', 'done' => $classes > 0 && $sections > 0,
             'detail' => "{$classes} classes, {$sections} sections", 'url' => route('classes.index')],
            ['label' => 'Admit learners', 'done' => $learners > 0,
             'detail' => "{$learners} active", 'url' => route('students.index')],
            ['label' => 'Add teachers', 'done' => $teachers > 0,
             'detail' => "{$teachers} active", 'url' => route('teachers.index')],
            ['label' => 'Set up CBC learning areas', 'done' => Subject::count() > 0,
             'detail' => Subject::count() . ' learning areas', 'url' => route('subjects.index')],
            ['label' => 'Add strands and sub-strands', 'done' => Strand::count() > 0,
             'detail' => Strand::count() . ' strands', 'url' => route('subjects.index')],
            ['label' => 'Assign teachers to learning areas', 'done' => TeacherAssignment::count() > 0,
             'detail' => TeacherAssignment::count() . ' assignments', 'url' => route('assignments.index')],
            ['label' => 'Designate class teachers', 'done' => $sections > 0 && $classTeachers >= $sections,
             'detail' => "{$classTeachers} of {$sections} sections", 'url' => route('classes.index')],
            ['label' => 'Set up timetable periods and lessons', 'done' => TimeSlot::count() > 0 && TimetableEntry::count() > 0,
             'detail' => TimetableEntry::count() . ' lessons placed', 'url' => route('timetable.index')],
            ['label' => "Create Term {$term} fee structures", 'done' => FeeStructure::where('term', $term)->where('year', $year)->count() > 0,
             'detail' => FeeStructure::where('term', $term)->where('year', $year)->count() . ' structures', 'url' => route('fee-structures.index')],
            ['label' => 'Create parent accounts', 'done' => $parents > 0,
             'detail' => "{$parents} parents", 'url' => route('parents.index')],
        ];

        return [
            'term'       => $term,
            'year'       => $year,
            'learners'   => $learners,
            'teachers'   => $teachers,
            'classes'    => $classes,
            'sections'   => $sections,
            'attendance' => $attendance,
            'fees'       => $fees,
            'checklist'  => $checklist,
            'enrolment'  => SchoolClass::withCount(['students' => fn ($q) => $q->where('students.status', 'active')])
                ->get()->sortBy('name', SORT_NATURAL)->values(),
            'payments'   => Payment::with('student')->where('status', 'valid')->orderByDesc('id')->limit(5)->get(),
            'newest'     => Student::with('section.schoolClass')->latest()->limit(5)->get(),
        ];
    }

    /* ================================================================
     |  BURSAR
     * ================================================================ */

    private function bursar(): array
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $todays = Payment::with('student')
            ->where('status', 'valid')
            ->whereDate('paid_on', today())
            ->orderByDesc('id')
            ->get();

        $monthRange = [today()->startOfMonth()->toDateString(), today()->toDateString()];

        $open        = Invoice::with('student.section.schoolClass')->where('status', 'open')->get();
        $withBalance = $open->filter(fn ($i) => $i->balance > 0);
        $overdue     = $withBalance->filter(fn ($i) => $i->display_status === 'overdue');

        $termInvoices = $open->filter(fn ($i) => $i->term === $term && $i->year === $year);
        $billed       = round($termInvoices->sum(fn ($i) => (float) $i->total), 2);
        $collected    = round($termInvoices->sum(fn ($i) => (float) $i->paid), 2);

        $byGrade = $termInvoices
            ->groupBy(fn ($i) => $i->student?->section?->schoolClass?->name ?? 'Unassigned')
            ->map(function ($group) {
                $b = round($group->sum(fn ($i) => (float) $i->total), 2);
                $c = round($group->sum(fn ($i) => (float) $i->paid), 2);

                return [
                    'billed'    => $b,
                    'collected' => $c,
                    'rate'      => $b > 0 ? (int) round($c / $b * 100) : 0,
                ];
            })
            ->sortKeys(SORT_NATURAL);

        $defaulters = $withBalance->groupBy('student_id')
            ->map(fn ($group) => [
                'student' => $group->first()->student,
                'balance' => round($group->sum('balance'), 2),
                'overdue' => $group->contains(fn ($i) => $i->display_status === 'overdue'),
            ])
            ->filter(fn ($row) => $row['student'])
            ->sortByDesc('balance')
            ->take(5)
            ->values();

        $structured   = FeeStructure::where('term', $term)->where('year', $year)->pluck('school_class_id');
        $invoiced     = Invoice::where('term', $term)->where('year', $year)->where('status', 'open')->distinct()->count('student_id');

        return [
            'term'          => $term,
            'year'          => $year,
            'todayTotal'    => round((float) $todays->sum('amount'), 2),
            'todays'        => $todays->take(8),
            'todayCount'    => $todays->count(),
            'monthTotal'    => (float) Payment::where('status', 'valid')->whereBetween('paid_on', $monthRange)->sum('amount'),
            'outstanding'   => round($withBalance->sum('balance'), 2),
            'overdue'       => round($overdue->sum('balance'), 2),
            'overdueCount'  => $overdue->pluck('student_id')->unique()->count(),
            'billed'        => $billed,
            'collected'     => $collected,
            'rate'          => $billed > 0 ? (int) round($collected / $billed * 100) : 0,
            'byGrade'       => $byGrade,
            'defaulters'    => $defaulters,
            'methods'       => Payment::where('status', 'valid')->whereBetween('paid_on', $monthRange)
                ->selectRaw('method, count(*) as receipts, sum(amount) as total')
                ->groupBy('method')->orderByDesc('total')->get(),
            'unstructured'  => SchoolClass::whereNotIn('id', $structured)->get()->sortBy('name', SORT_NATURAL)->values(),
            'uninvoiced'    => max(0, Student::where('status', 'active')->count() - $invoiced),
        ];
    }

    /* ================================================================
     |  TEACHER
     * ================================================================ */

    private function teacher(User $user): array
    {
        $teacher = Teacher::where('user_id', $user->id)->first();

        if (! $teacher) {
            return ['teacher' => null];
        }

        [$day, $isToday] = $this->scheduleDay();

        $entries = TimetableEntry::with(['section.schoolClass', 'subject', 'timeSlot'])
            ->where('teacher_id', $teacher->id)
            ->where('day', $day)
            ->get();

        $assignments = TeacherAssignment::with(['subject', 'schoolClass', 'section'])
            ->where('teacher_id', $teacher->id)
            ->get()
            ->sortBy(fn ($a) => ($a->schoolClass?->name ?? '') . ' ' . ($a->subject?->name ?? ''), SORT_NATURAL)
            ->values();

        $classSection = Section::with('schoolClass')
            ->withCount(['students' => fn ($q) => $q->where('status', 'active')])
            ->where('class_teacher_id', $teacher->id)
            ->first();

        // Registers to take today: sections taught today plus the class teacher's own
        $registers = collect();

        if ($isToday) {
            $ids = $entries->pluck('section_id');

            if ($classSection) {
                $ids = $ids->push($classSection->id);
            }

            $ids  = $ids->unique()->values();
            $done = Attendance::whereDate('date', today())->whereIn('section_id', $ids)->pluck('section_id');

            $registers = Section::with('schoolClass')->whereIn('id', $ids)->get()
                ->sortBy(fn ($s) => ($s->schoolClass?->name ?? '') . ' ' . $s->name, SORT_NATURAL)
                ->map(fn ($s) => [
                    'section' => $s,
                    'done'    => $done->contains($s->id),
                    'mine'    => $classSection?->id === $s->id,
                ])
                ->values();
        }

        $classAttendance = null;

        if ($classSection) {
            $counts = AttendanceRecord::join('attendances', 'attendances.id', '=', 'attendance_records.attendance_id')
                ->where('attendances.section_id', $classSection->id)
                ->whereDate('attendances.date', today())
                ->selectRaw('attendance_records.status as status, count(*) as total')
                ->groupBy('attendance_records.status')
                ->pluck('total', 'status');

            $classAttendance = [
                'taken'   => $counts->isNotEmpty(),
                'present' => (int) ($counts['present'] ?? 0),
                'late'    => (int) ($counts['late'] ?? 0),
                'absent'  => (int) ($counts['absent'] ?? 0),
                'excused' => (int) ($counts['excused'] ?? 0),
            ];
        }

        return [
            'teacher'         => $teacher,
            'dayLabel'        => TimetableEntry::DAYS[$day],
            'isToday'         => $isToday,
            'lessons'         => $this->lessonRows($entries, $isToday),
            'assignments'     => $assignments,
            'classCount'      => $assignments->pluck('school_class_id')->unique()->count(),
            'classSection'    => $classSection,
            'classAttendance' => $classAttendance,
            'registers'       => $registers,
            'awaiting'        => Assessment::where('teacher_id', $teacher->id)->doesntHave('results')->count(),
            'recent'          => Assessment::with(['subject', 'schoolClass', 'section'])
                ->withCount('results')
                ->where('teacher_id', $teacher->id)
                ->latest('assessed_on')->latest('id')
                ->limit(5)->get(),
        ];
    }

    /* ================================================================
     |  PARENT
     * ================================================================ */

    private function parent(User $user, Request $request): array
    {
        $children = Student::with('section.schoolClass')
            ->whereHas('guardians', fn ($q) => $q->where('users.id', $user->id))
            ->orderBy('first_name')
            ->get();

        $child = $children->firstWhere('id', (int) $request->query('child')) ?? $children->first();

        return [
            'children' => $children,
            'child'    => $child,
            'balances' => FeeBilling::balances($children->pluck('id')),
            'o'        => $child ? $this->childOverview($child, true) : null,
        ];
    }

    /* ================================================================
     |  LEARNER
     * ================================================================ */

    private function student(User $user): array
    {
        $child = Student::with('section.schoolClass')->where('user_id', $user->id)->first();

        return [
            'child' => $child,
            'o'     => $child ? $this->childOverview($child, false) : null,
        ];
    }

    /* ================================================================
     |  Shared helpers
     * ================================================================ */

    /**
     * Everything a learner or parent dashboard shows for one child.
     */
    private function childOverview(Student $student, bool $withFees): array
    {
        $student->loadMissing('section.schoolClass', 'section.classTeacher.user');

        $class = $student->section?->schoolClass;

        [$term, $year] = FeeBilling::defaultPeriod();
        [$from, $to]   = ReportCard::termDates($term, $year);
        [$day, $isToday] = $this->scheduleDay();

        // Attendance this term
        $counts = AttendanceRecord::join('attendances', 'attendances.id', '=', 'attendance_records.attendance_id')
            ->where('attendance_records.student_id', $student->id)
            ->whereBetween('attendances.date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('attendance_records.status as status, count(*) as total')
            ->groupBy('attendance_records.status')
            ->pluck('total', 'status');

        $present = (int) ($counts['present'] ?? 0);
        $late    = (int) ($counts['late'] ?? 0);
        $absent  = (int) ($counts['absent'] ?? 0);
        $excused = (int) ($counts['excused'] ?? 0);
        $marked  = $present + $late + $absent + $excused;

        $missed = AttendanceRecord::join('attendances', 'attendances.id', '=', 'attendance_records.attendance_id')
            ->where('attendance_records.student_id', $student->id)
            ->whereIn('attendance_records.status', ['absent', 'late'])
            ->orderByDesc('attendances.date')
            ->limit(5)
            ->get(['attendance_records.status', 'attendances.date']);

        // Report card summary for the current term
        $report = $class ? ReportCard::build($class, collect([$student]), $term, $year) : null;

        // Latest results
        $results = AssessmentResult::with(['assessment.subject', 'assessment.subStrand'])
            ->where('student_id', $student->id)
            ->whereNotNull('level')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->sortByDesc(fn ($r) => $r->assessment?->assessed_on?->timestamp ?? 0)
            ->take(6)
            ->values();

        // Lessons
        $entries = $student->section_id
            ? TimetableEntry::with(['subject', 'teacher.user', 'timeSlot'])
                ->where('section_id', $student->section_id)->where('day', $day)->get()
            : collect();

        $overview = [
            'term'       => $term,
            'year'       => $year,
            'attendance' => [
                'marked'  => $marked,
                'present' => $present,
                'late'    => $late,
                'absent'  => $absent,
                'excused' => $excused,
                'rate'    => $marked > 0 ? (int) round(($present + $late) / $marked * 100) : null,
            ],
            'missed'     => $missed,
            'card'       => $report['cards'][$student->id] ?? null,
            'results'    => $results,
            'lessons'    => $this->lessonRows($entries, $isToday),
            'dayLabel'   => TimetableEntry::DAYS[$day],
            'isToday'    => $isToday,
            'fees'       => null,
        ];

        if ($withFees) {
            $outstanding = FeeBilling::outstanding($student->id);

            $overview['fees'] = [
                'balance' => round($outstanding->sum('balance'), 2),
                'nextDue' => $outstanding->pluck('due_date')->filter()->min(),
                'overdue' => $outstanding->contains(fn ($i) => $i->display_status === 'overdue'),
                'last'    => Payment::where('student_id', $student->id)->where('status', 'valid')
                    ->orderByDesc('paid_on')->orderByDesc('id')->first(),
            ];
        }

        return $overview;
    }

    /**
     * Mon-Fri: today. Saturday and Sunday: show Monday's lessons instead.
     *
     * @return array{0:int, 1:bool} [day number, is it today]
     */
    private function scheduleDay(): array
    {
        $iso = now()->dayOfWeekIso;

        return $iso <= 5 ? [$iso, true] : [1, false];
    }

    /**
     * Order lessons by time and mark which one is happening now and which is next.
     */
    private function lessonRows(Collection $entries, bool $isToday): Collection
    {
        $now       = now()->format('H:i:s');
        $nextFound = false;

        return $entries
            ->sortBy(fn ($e) => $e->timeSlot->start_time)
            ->values()
            ->map(function ($entry) use ($isToday, $now, &$nextFound) {
                $state = 'later';

                if ($isToday) {
                    if ($entry->timeSlot->end_time <= $now) {
                        $state = 'done';
                    } elseif ($entry->timeSlot->start_time <= $now) {
                        $state = 'now';
                    } elseif (! $nextFound) {
                        $state = 'next';
                        $nextFound = true;
                    }
                }

                return ['entry' => $entry, 'state' => $state];
            });
    }
}