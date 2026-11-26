<?php

namespace App\Http\Controllers;

use App\Models\TimeSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TimeSlotController extends Controller
{
    public function index(): View
    {
        return view('timetable.periods', [
            'slots' => TimeSlot::orderBy('start_time')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->assertNoOverlap($data);

        TimeSlot::create($data);

        return redirect()->route('periods.index')->with('success', 'Period added.');
    }

    public function update(Request $request, TimeSlot $timeSlot): RedirectResponse
    {
        $data = $this->validated($request);
        $this->assertNoOverlap($data, $timeSlot->id);

        $timeSlot->update($data);

        return redirect()->route('periods.index')->with('success', 'Period updated.');
    }

    public function destroy(TimeSlot $timeSlot): RedirectResponse
    {
        $timeSlot->delete();

        return redirect()
            ->route('periods.index')
            ->with('success', 'Period deleted, together with any lessons scheduled in it.');
    }

    /**
     * Load a typical school day. Only when no periods exist yet.
     */
    public function defaults(): RedirectResponse
    {
        if (TimeSlot::exists()) {
            return redirect()->route('periods.index')
                ->with('error', 'Periods already exist. Edit or delete them instead.');
        }

        $day = [
            ['Lesson 1',    '08:00', '08:40', false],
            ['Lesson 2',    '08:40', '09:20', false],
            ['Lesson 3',    '09:20', '10:00', false],
            ['Short break', '10:00', '10:30', true],
            ['Lesson 4',    '10:30', '11:10', false],
            ['Lesson 5',    '11:10', '11:50', false],
            ['Lesson 6',    '11:50', '12:30', false],
            ['Lunch break', '12:30', '14:00', true],
            ['Lesson 7',    '14:00', '14:40', false],
            ['Lesson 8',    '14:40', '15:20', false],
        ];

        foreach ($day as [$name, $start, $end, $break]) {
            TimeSlot::create([
                'name'       => $name,
                'start_time' => $start,
                'end_time'   => $end,
                'is_break'   => $break,
            ]);
        }

        return redirect()->route('periods.index')
            ->with('success', 'Standard periods loaded. Adjust the times to match your school.');
    }

    /* ---------------------------------------------------------------- */

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:50'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $data['is_break'] = $request->boolean('is_break');

        return $data;
    }

    private function assertNoOverlap(array $data, ?int $ignoreId = null): void
    {
        $clash = TimeSlot::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $data['end_time'] . ':00')
            ->where('end_time', '>', $data['start_time'] . ':00')
            ->first();

        if ($clash) {
            throw ValidationException::withMessages([
                'start_time' => "That time overlaps with {$clash->name} ({$clash->label}).",
            ]);
        }
    }
}