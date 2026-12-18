<?php

namespace App\Http\Controllers;

use App\Models\CalendarEntry;
use App\Models\CalendarTerm;
use App\Models\SchoolClass;
use App\Support\Calendar\SchoolCalendar;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CalendarAdminController extends Controller
{
    public function manage(Request $request): View
    {
        $year = max(2020, min(2100, (int) $request->input('year', today()->year)));

        $terms = CalendarTerm::where('year', $year)->orderBy('term')->get()->keyBy('term');

        return view('calendar.manage', [
            'year' => $year, 'terms' => $terms, 'complete' => $terms->count() >= 3,
            'days' => $terms->map(fn ($t) => SchoolCalendar::schoolDays($t->opens_on, $t->closes_on)->count()),
            'entries' => CalendarEntry::with('schoolClass')->whereDate('starts_on', '<=', "{$year}-12-31")->whereDate('ends_on', '>=', "{$year}-01-01")->orderBy('starts_on')->get(),
            'classes' => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(), 'attendance' => SchoolCalendar::setting('attendance'), 'holidayCount' => CalendarEntry::where('source', 'holidays')->whereYear('starts_on', $year)->count(),
        ]);
    }

    /* ================================================================
     |  Term dates
     * ================================================================ */

    public function saveTerms(Request $request): RedirectResponse
    {
        $d = $request->validate(['year' => ['required', 'integer', 'between:2020,2100'], 'terms' => ['required', 'array'], 'terms.*.opens_on' => ['nullable', 'date'], 'terms.*.closes_on' => ['nullable', 'date']]);

        $year = (int) $d['year'];
        $rows = [];

        foreach ([1, 2, 3] as $n) {
            $o = $d['terms'][$n]['opens_on'] ?? null;
            $c = $d['terms'][$n]['closes_on'] ?? null;

            if (! $o && ! $c) {
                continue;
            }

            if (! $o || ! $c) {
                throw ValidationException::withMessages(["terms.{$n}.closes_on" => "Enter both the opening and the closing date for Term {$n}."]);
            }

            [$open, $close] = [Carbon::parse($o), Carbon::parse($c)];

            if ($close->lte($open)) {
                throw ValidationException::withMessages(["terms.{$n}.closes_on" => "Term {$n} must close after it opens."]);
            }

            if ($open->year !== $year || $close->year !== $year) {
                throw ValidationException::withMessages(["terms.{$n}.opens_on" => "Term {$n} must open and close in {$year}."]);
            }

            $rows[$n] = [$open, $close];
        }

        $prev = null;

        foreach ($rows as $n => [$open, $close]) {
            if ($prev && $open->lte($prev)) {
                throw ValidationException::withMessages(["terms.{$n}.opens_on" => "Term {$n} must open after the previous term closes."]);
            }

            $prev = $close;
        }

        DB::transaction(function () use ($year, $rows) {
            CalendarTerm::where('year', $year)->delete();

            foreach ($rows as $n => [$open, $close]) {
                CalendarTerm::create(['year' => $year, 'term' => $n, 'opens_on' => $open, 'closes_on' => $close]);
            }
        });

        SchoolCalendar::flush();

        return redirect()->route('calendar.manage', ['year' => $year])->with('success', count($rows) === 3 ? 'Term dates saved. Trips, attendance and meal forecasts now follow them.' : 'Term dates saved. Enter all three terms, and only then will days between terms count as holidays.');
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $d = $request->validate(['attendance' => ['required', 'in:block,allow']]);

        SchoolCalendar::put('attendance', $d['attendance']);

        return back()->with('success', 'Saved.');
    }

    /* ================================================================
     |  Kenya's public holidays
     * ================================================================ */

    public function holidays(Request $request): View
    {
        $year = max(2020, min(2100, (int) $request->input('year', today()->year)));

        $have = CalendarEntry::whereYear('starts_on', $year)->where('effect', 'closed')->get()->map(fn ($e) => $e->starts_on->toDateString() . '|' . $e->title)->all();

        $rows = collect(SchoolCalendar::publicHolidays($year))->map(fn ($h) => $h + ['key' => $h['date']->toDateString() . '|' . $h['title'], 'exists' => in_array($h['date']->toDateString() . '|' . $h['title'], $have, true),
            'weekend' => in_array($h['date']->dayOfWeekIso, [6, 7], true)]);

        return view('calendar.holidays', ['year' => $year, 'rows' => $rows, 'election' => ($year - 2027) % 5 === 0]);
    }

    public function addHolidays(Request $request): RedirectResponse
    {
        $d = $request->validate(['year' => ['required', 'integer'], 'items' => ['required', 'array', 'min:1'], 'items.*' => ['string']], ['items.required' => 'Tick at least one holiday.']);

        $added = 0;

        foreach ($d['items'] as $item) {
            [$date, $title] = array_pad(explode('|', $item, 2), 2, null);

            if (! $date || ! $title || CalendarEntry::whereDate('starts_on', $date)->where('title', $title)->exists()) {
                continue;
            }

            $e = CalendarEntry::create(['title' => $title, 'category' => 'holiday', 'effect' => 'closed', 'starts_on' => $date, 'ends_on' => $date, 'audience' => 'all', 'source' => 'holidays', 'created_by' => $request->user()->id]);

            SchoolCalendar::afterChange($e);
            $added++;
        }

        return redirect()->route('calendar.manage', ['year' => $d['year']])->with('success', "{$added} public " . ($added === 1 ? 'holiday was' : 'holidays were') . ' added. Remember to add Idd and any election day when they are gazetted.');
    }

    /* ================================================================
     |  Entries
     * ================================================================ */

    private function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(CalendarEntry::PRESETS))], 'title' => ['required', 'string', 'max:150'], 'starts_on' => ['required', 'date'], 'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'start_time' => ['nullable', 'date_format:H:i'], 'end_time' => ['nullable', 'date_format:H:i'], 'dismissal_time' => ['nullable', 'date_format:H:i', 'required_if:type,half_day'],
            'audience' => ['nullable', Rule::in(array_keys(config('calendar.audiences')))], 'school_class_id' => ['nullable', 'exists:school_classes,id', 'required_if:audience,class'],
            'location' => ['nullable', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function data(array $d): array
    {
        [, $category, $effect] = CalendarEntry::PRESETS[$d['type']];

        return [
            'title' => trim($d['title']), 'category' => $category, 'effect' => $effect, 'starts_on' => $d['starts_on'], 'ends_on' => $d['ends_on'] ?? $d['starts_on'],
            'start_time' => $d['start_time'] ?? null, 'end_time' => $d['end_time'] ?? null, 'dismissal_time' => $effect === 'half_day' ? ($d['dismissal_time'] ?? null) : null,
            // Anything that changes the school day is for everyone
            'audience' => $effect !== 'none' ? 'all' : ($d['audience'] ?? 'all'), 'school_class_id' => ($d['audience'] ?? 'all') === 'class' && $effect === 'none' ? $d['school_class_id'] : null,
            'location' => $d['location'] ?? null, 'description' => $d['description'] ?? null,
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate($this->rules(), ['dismissal_time.required_if' => 'Enter the time learners leave.', 'school_class_id.required_if' => 'Choose the grade.']);

        $e = CalendarEntry::create($this->data($d) + ['created_by' => $request->user()->id, 'source' => 'manual']);

        $r = SchoolCalendar::afterChange($e);

        return redirect()->route('calendar.manage', ['year' => $e->starts_on->year])->with('success', 'Added.'
            . ($r['cancelled'] ? " {$r['cancelled']} school bus " . ($r['cancelled'] === 1 ? 'trip was' : 'trips were') . ' cancelled and the parents were told.' : '')
            . ($r['noted'] ? " {$r['noted']} afternoon bus " . ($r['noted'] === 1 ? 'trip was' : 'trips were') . ' given an early-dismissal note.' : '')
            . ($e->changesDay() ? ' Tell families too: use Announcements.' : ''));
    }

    public function update(Request $request, CalendarEntry $entry): RedirectResponse
    {
        $d = $request->validate($this->rules());

        $entry->update($this->data($d));

        SchoolCalendar::afterChange($entry);

        return back()->with('success', 'Updated.');
    }

    public function destroy(CalendarEntry $entry): RedirectResponse
    {
        $entry->delete();

        SchoolCalendar::flush();

        return back()->with('success', 'Removed. Bus trips that were already cancelled stay cancelled.');
    }
}