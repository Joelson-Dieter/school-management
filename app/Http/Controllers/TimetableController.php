<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\TimeSlot;
use App\Models\TimetableEntry;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TimetableController extends Controller
{
    /**
     * Section timetable: editable for admins, read-only for teachers.
     */
    public function index(Request $request): View
    {
        $sections = Section::with(['schoolClass', 'classTeacher.user'])->get()
            ->sortBy(fn ($s) => ($s->schoolClass?->name ?? '') . ' ' . $s->name, SORT_NATURAL)
            ->values();

        $section = $request->filled('section_id')
            ? $sections->firstWhere('id', (int) $request->input('section_id'))
            : null;

        $slots   = TimeSlot::orderBy('start_time')->get();
        $isAdmin = auth()->user()->hasRole('admin');
        $canEdit = $isAdmin && ! $request->boolean('view');

        $pairs    = collect();
        $entries  = collect();
        $summary  = [];
        $busy     = [];
        $roomBusy = [];
        $stats    = null;

        $lessonSlots = $slots->where('is_break', false)->count();

        if ($section && $lessonSlots > 0) {
            $pairs   = $this->pairsFor($section);
            $entries = TimetableEntry::with(['subject', 'teacher.user'])
                ->where('section_id', $section->id)
                ->get()
                ->keyBy(fn ($e) => $e->day . '-' . $e->time_slot_id);

            $summary = $pairs->map(fn ($p) => [
                'key'      => $p['key'],
                'subject'  => $p['subject']->name,
                'teacher'  => $p['teacher']?->user?->name ?? 'Unknown',
                'placed'   => $entries->filter(
                    fn ($e) => $e->subject_id == $p['subject_id'] && $e->teacher_id == $p['teacher_id']
                )->count(),
                'required' => (int) $p['subject']->lessons_per_week,
            ])->all();

            $capacity = $lessonSlots * count(TimetableEntry::DAYS);

            $stats = [
                'placed'   => $entries->count(),
                'free'     => max(0, $capacity - $entries->count()),
                'required' => (int) $pairs->unique('subject_id')->sum(fn ($p) => $p['subject']->lessons_per_week),
                'capacity' => $capacity,
                'teachers' => $pairs->pluck('teacher_id')->unique()->count(),
            ];

            if ($canEdit) {
                [$busy, $roomBusy] = $this->busyMaps($section, $pairs);
            }
        }

        return view('timetable.index', [
            'sections' => $sections,
            'section'  => $section,
            'slots'    => $slots,
            'days'     => TimetableEntry::DAYS,
            'pairs'    => $pairs,
            'entries'  => $entries,
            'summary'  => $summary,
            'busy'     => $busy,
            'roomBusy' => $roomBusy,
            'stats'    => $stats,
            'isAdmin'  => $isAdmin,
            'canEdit'  => $canEdit,
        ]);
    }

    /**
     * Save a section's whole weekly grid. Rejects teacher and room clashes.
     */
    public function save(Request $request): RedirectResponse
    {
        $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'cells'      => ['nullable', 'array'],
            'rooms'      => ['nullable', 'array'],
        ]);

        $section = Section::with('schoolClass')->findOrFail($request->input('section_id'));
        $slots   = TimeSlot::where('is_break', false)->get()->keyBy('id');
        $pairs   = $this->pairsFor($section)->keyBy('key');
        $days    = array_keys(TimetableEntry::DAYS);

        $proposed = [];
        $errors   = [];

        foreach ($request->input('cells', []) as $day => $row) {
            if (! in_array((int) $day, $days, true) || ! is_array($row)) {
                continue;
            }

            foreach ($row as $slotId => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $slot = $slots->get((int) $slotId);
                if (! $slot) {
                    continue;
                }

                $label = TimetableEntry::DAYS[(int) $day] . ', ' . $slot->name;
                $pair  = $pairs->get($value);

                if (! $pair) {
                    $errors[] = "{$label}: that learning area and teacher is not assigned to this section. Pick again or clear the cell.";
                    continue;
                }

                $room = trim((string) ($request->input("rooms.{$day}.{$slotId}") ?? ''));

                $proposed[] = [
                    'day'   => (int) $day,
                    'slot'  => $slot,
                    'pair'  => $pair,
                    'room'  => $room !== '' ? mb_substr($room, 0, 50) : null,
                    'label' => $label,
                ];
            }
        }

        // Clash detection against every other section
        $teacherIds = collect($proposed)->pluck('pair.teacher_id')->unique()->values();

        $others = TimetableEntry::with(['section.schoolClass', 'subject', 'teacher.user'])
            ->where('section_id', '!=', $section->id)
            ->where(function ($q) use ($teacherIds) {
                $q->whereIn('teacher_id', $teacherIds)->orWhereNotNull('room');
            })
            ->get();

        $byTeacher = $others->groupBy(fn ($e) => $e->day . '-' . $e->time_slot_id . '-' . $e->teacher_id);
        $byRoom    = $others->filter(fn ($e) => filled($e->room))
            ->groupBy(fn ($e) => $e->day . '-' . $e->time_slot_id . '-' . mb_strtolower($e->room));

        foreach ($proposed as $p) {
            $slotKey = $p['day'] . '-' . $p['slot']->id;

            $teacherHit = $byTeacher->get($slotKey . '-' . $p['pair']['teacher_id'])?->first();
            if ($teacherHit) {
                $who   = $p['pair']['teacher']?->user?->name ?? 'This teacher';
                $where = trim(($teacherHit->section?->schoolClass?->name ?? '') . ' ' . ($teacherHit->section?->name ?? ''));
                $errors[] = "{$p['label']}: {$who} is already teaching {$where} ({$teacherHit->subject?->name}) at this time.";
            }

            if ($p['room']) {
                $roomHit = $byRoom->get($slotKey . '-' . mb_strtolower($p['room']))?->first();
                if ($roomHit) {
                    $where = trim(($roomHit->section?->schoolClass?->name ?? '') . ' ' . ($roomHit->section?->name ?? ''));
                    $errors[] = "{$p['label']}: room {$p['room']} is already used by {$where} at this time.";
                }
            }
        }

        if ($errors) {
            return back()->withInput()->withErrors(['timetable' => $errors]);
        }

        try {
            DB::transaction(function () use ($section, $proposed) {
                TimetableEntry::where('section_id', $section->id)->delete();

                foreach ($proposed as $p) {
                    TimetableEntry::create([
                        'section_id'   => $section->id,
                        'day'          => $p['day'],
                        'time_slot_id' => $p['slot']->id,
                        'subject_id'   => $p['pair']['subject_id'],
                        'teacher_id'   => $p['pair']['teacher_id'],
                        'room'         => $p['room'],
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors([
                'timetable' => ['Someone else just scheduled one of these teachers at the same time. Reload the page and try again.'],
            ]);
        }

        return redirect()
            ->route('timetable.index', ['section_id' => $section->id])
            ->with('success', 'Timetable saved successfully.');
    }

    /**
     * One teacher's week across all sections.
     */
    public function teacher(Request $request): View
    {
        $user    = auth()->user();
        $isAdmin = $user->hasRole('admin');

        $teachers = Teacher::with('user')->get()
            ->sortBy(fn ($t) => $t->user?->name)
            ->values();

        if ($isAdmin) {
            $teacher = $request->filled('teacher_id')
                ? $teachers->firstWhere('id', (int) $request->input('teacher_id'))
                : null;
        } else {
            $teacher = $teachers->firstWhere('user_id', $user->id);
            abort_unless($teacher, 403, 'Your account has no teacher profile.');
        }

        $slots    = TimeSlot::orderBy('start_time')->get();
        $entries  = collect();
        $expected = 0;

        if ($teacher) {
            $entries = TimetableEntry::with(['section.schoolClass', 'subject'])
                ->where('teacher_id', $teacher->id)
                ->get()
                ->keyBy(fn ($e) => $e->day . '-' . $e->time_slot_id);

            $expected = (int) TeacherAssignment::with(['subject', 'schoolClass.sections'])
                ->where('teacher_id', $teacher->id)
                ->get()
                ->sum(function ($a) {
                    $multiplier = $a->section_id ? 1 : max(1, $a->schoolClass?->sections->count() ?? 1);

                    return ($a->subject?->lessons_per_week ?? 0) * $multiplier;
                });
        }

        return view('timetable.teacher', [
            'teachers' => $teachers,
            'teacher'  => $teacher,
            'slots'    => $slots,
            'days'     => TimetableEntry::DAYS,
            'entries'  => $entries,
            'expected' => $expected,
            'isAdmin'  => $isAdmin,
        ]);
    }

    /* ---------------------------------------------------------------- */

    /**
     * The learning area + teacher pairs that may be timetabled for a section,
     * taken from Teacher Assignments (whole-grade or this section only).
     */
    private function pairsFor(Section $section): Collection
    {
        return TeacherAssignment::with(['subject', 'teacher.user'])
            ->where('school_class_id', $section->school_class_id)
            ->where(function ($q) use ($section) {
                $q->whereNull('section_id')->orWhere('section_id', $section->id);
            })
            ->get()
            ->filter(fn ($a) => $a->subject && $a->teacher)
            ->map(fn ($a) => [
                'key'        => $a->subject_id . ':' . $a->teacher_id,
                'subject_id' => $a->subject_id,
                'teacher_id' => $a->teacher_id,
                'subject'    => $a->subject,
                'teacher'    => $a->teacher,
                'label'      => $a->subject->name . ' - ' . ($a->teacher->user?->name ?? 'Unknown'),
            ])
            ->unique('key')
            ->sortBy('label')
            ->values();
    }

    /**
     * What the other sections already use, so the form can grey out clashes.
     *
     * @return array{0: array, 1: array} [teacher busy map, room busy map]
     */
    private function busyMaps(Section $section, Collection $pairs): array
    {
        $others = TimetableEntry::with(['section.schoolClass', 'subject'])
            ->where('section_id', '!=', $section->id)
            ->where(function ($q) use ($pairs) {
                $q->whereIn('teacher_id', $pairs->pluck('teacher_id')->unique())
                  ->orWhereNotNull('room');
            })
            ->get();

        $busy     = [];
        $roomBusy = [];
        $teacherIds = $pairs->pluck('teacher_id')->unique()->all();

        foreach ($others as $e) {
            $where = trim(($e->section?->schoolClass?->name ?? '') . ' ' . ($e->section?->name ?? ''));

            if (in_array($e->teacher_id, $teacherIds, true)) {
                $busy[$e->day][$e->time_slot_id][$e->teacher_id] = $where . ' (' . ($e->subject?->name ?? '') . ')';
            }

            if (filled($e->room)) {
                $roomBusy[$e->day][$e->time_slot_id][mb_strtolower($e->room)] = $where;
            }
        }

        return [$busy, $roomBusy];
    }
}