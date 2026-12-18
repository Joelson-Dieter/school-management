<?php

namespace App\Support\Calendar;

use App\Models\CalendarEntry;
use App\Models\CalendarTerm;
use App\Models\Student;
use App\Models\TransportTrip;
use App\Models\User;
use App\Support\Transport\Transport;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The one place that answers "is school open on this day?". Real teaching dates live here.
 * ReportCard::termDates is left alone: it is the accounting split of the year, and must cover every day.
 */
class SchoolCalendar
{
    private static array $years = [];
    private static ?array $settings = null;
    private static array $classes = [];

    public static function flush(): void
    {
        self::$years = [];
        self::$settings = null;
        self::$classes = [];
    }

    /* ================================================================
     |  Settings
     * ================================================================ */

    public static function setting(string $key)
    {
        self::$settings ??= DB::table('calendar_settings')->pluck('value', 'key')->all();

        return self::$settings[$key] ?? config("calendar.settings.{$key}");
    }

    public static function put(string $key, $value): void
    {
        DB::table('calendar_settings')->updateOrInsert(['key' => $key], ['value' => (string) $value]);
        self::$settings = null;
    }

    /* ================================================================
     |  What a day is
     * ================================================================ */

    private static function year(int $y): array
    {
        if (! isset(self::$years[$y])) {
            $terms = CalendarTerm::where('year', $y)->orderBy('term')->get();

            self::$years[$y] = [
                'terms'   => $terms,
                'entries' => CalendarEntry::whereDate('starts_on', '<=', "{$y}-12-31")->whereDate('ends_on', '>=', "{$y}-01-01")->orderBy('starts_on')->get(),
                'complete' => $terms->pluck('term')->unique()->count() >= 3,
            ];
        }

        return self::$years[$y];
    }

    /** Have all three terms been entered for the year? Until then every weekday is assumed to be a school day. */
    public static function complete(int $year): bool
    {
        return self::year($year)['complete'];
    }

    /**
     * @return array{date: Carbon, open: bool, staff: bool, kind: string, label: string, dismissal: ?string, term: ?int, entries: Collection, configured: bool}
     */
    public static function day(Carbon $date): array
    {
        $d    = $date->copy()->startOfDay();
        $y    = self::year($d->year);
        $list = $y['entries']->filter(fn ($e) => $e->starts_on->lte($d) && $e->ends_on->gte($d))->values();
        $term = $y['terms']->first(fn ($t) => $t->opens_on->lte($d) && $t->closes_on->gte($d));

        $out = ['date' => $d, 'open' => false, 'staff' => false, 'kind' => 'weekend', 'label' => '', 'dismissal' => null, 'term' => $term?->term, 'entries' => $list, 'configured' => $y['complete']];

        if ($closed = $list->firstWhere('effect', 'closed')) {
            return [...$out, 'kind' => $closed->category === 'closure' ? 'closure' : 'holiday', 'label' => $closed->title];
        }

        if ($staff = $list->firstWhere('effect', 'staff_only')) {
            return [...$out, 'staff' => true, 'kind' => 'staff_only', 'label' => $staff->title];
        }

        if ($extra = $list->firstWhere('effect', 'open')) {
            return [...$out, 'open' => true, 'staff' => true, 'kind' => 'extra', 'label' => $extra->title];
        }

        if (! in_array((string) $d->dayOfWeekIso, str_split((string) config('calendar.school_days', '12345')), true)) {
            return [...$out, 'label' => $d->format('l')];
        }

        if ($y['complete'] && ! $term) {
            $next = self::nextTerm($d);

            return [...$out, 'kind' => 'break', 'label' => 'School holiday' . ($next ? '. Term ' . $next->term . ' opens on ' . $next->opens_on->format('D j M') : '')];
        }

        $out = [...$out, 'open' => true, 'staff' => true, 'kind' => 'school'];

        if ($half = $list->firstWhere('effect', 'half_day')) {
            return [...$out, 'kind' => 'half_day', 'label' => $half->title, 'dismissal' => $half->dismissal_time];
        }

        return $out;
    }

    /** @param string $for learners | staff */
    public static function isSchoolDay(Carbon $date, string $for = 'learners'): bool
    {
        $day = self::day($date);

        return $for === 'staff' ? $day['staff'] : $day['open'];
    }

    public static function nextTerm(Carbon $after): ?CalendarTerm
    {
        return CalendarTerm::whereDate('opens_on', '>', $after->toDateString())->orderBy('opens_on')->first();
    }

    public static function nextOpening(Carbon $from): ?Carbon
    {
        $d = $from->copy()->addDay()->startOfDay();

        for ($i = 0; $i < 400; $i++, $d->addDay()) {
            if (self::day($d)['open']) {
                return $d;
            }
        }

        return null;
    }

    public static function schoolDays(Carbon $from, Carbon $to, string $for = 'learners'): Collection
    {
        $out = collect();

        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            if (self::isSchoolDay($d, $for)) {
                $out->push($d->copy());
            }
        }

        return $out;
    }

    /* ================================================================
     |  Who sees what
     * ================================================================ */

    private static function classIds(User $u): Collection
    {
        return self::$classes[$u->id] ??= Student::with('section')
            ->where(fn ($q) => $q->whereHas('guardians', fn ($g) => $g->where('users.id', $u->id))->orWhere('user_id', $u->id))->get()
            ->map(fn ($s) => (int) $s->section?->school_class_id)->filter()->unique()->values();
    }

    public static function sees(User $u, CalendarEntry $e): bool
    {
        // Anything that changes whether learners come to school is for everyone
        if ($e->effect !== 'none' || $u->hasAnyRole(['admin', 'headteacher'])) {
            return true;
        }

        $staff = $u->hasAnyRole(['teacher', 'bursar', 'counsellor', 'storekeeper', 'maintenance', 'fundraiser', 'transport', 'driver']);

        return match ($e->audience) {
            'all'     => true,
            'staff'   => $staff,
            'parents' => $u->hasRole('parent'),
            'class'   => $staff || self::classIds($u)->contains((int) $e->school_class_id),
            default   => false,
        };
    }

    public static function visibleEntries(User $u, Carbon $from, Carbon $to, ?string $category = null): Collection
    {
        return CalendarEntry::whereDate('starts_on', '<=', $to->toDateString())->whereDate('ends_on', '>=', $from->toDateString())
            ->when($category, fn ($q, $c) => $q->where('category', $c))->orderBy('starts_on')->orderBy('start_time')->get()->filter(fn ($e) => self::sees($u, $e))->values();
    }

    public static function keyDates(User $u): array
    {
        $today = today();

        $current = CalendarTerm::whereDate('opens_on', '<=', $today)->whereDate('closes_on', '>=', $today)->first();
        $next    = self::nextTerm($today);

        return [
            'current' => $current, 'next' => $next, 'today' => self::day($today),
            'holidays' => CalendarEntry::where('effect', 'closed')->whereDate('ends_on', '>=', $today)->orderBy('starts_on')->limit(4)->get(),
            'events'   => self::visibleEntries($u, $today, $today->copy()->addDays(75))->where('effect', 'none')->take(8)->values(),
        ];
    }

    /* ================================================================
     |  When the calendar changes
     * ================================================================ */

    /** A closure or half day was added: cancel or note the school bus trips that have not started yet */
    public static function afterChange(CalendarEntry $e): array
    {
        self::flush();

        $cancelled = $noted = 0;

        if (! in_array($e->effect, ['closed', 'staff_only', 'half_day'], true) || $e->ends_on->lt(today())) {
            return ['cancelled' => 0, 'noted' => 0];
        }

        $from = $e->starts_on->lt(today()) ? today() : $e->starts_on;

        foreach (TransportTrip::with('route')->whereBetween('trip_date', [$from->toDateString(), $e->ends_on->toDateString()])->where('status', 'scheduled')->get() as $trip) {
            try {
                if ($e->effect === 'half_day') {
                    if ($trip->direction === 'pm') {
                        $trip->update(['notes' => 'Early dismissal at ' . $e->dismissal_time]);
                        $noted++;
                    }
                } else {
                    Transport::cancel($trip, 'School closed: ' . $e->title);
                    $cancelled++;
                }
            } catch (\Throwable $ex) {
                report($ex);
            }
        }

        return ['cancelled' => $cancelled, 'noted' => $noted];
    }

    /* ================================================================
     |  Kenya's public holidays
     * ================================================================ */

    public static function easter(int $y): Carbon
    {
        $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100; $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $n = $h + $l - 7 * $m + 114;

        return Carbon::create($y, intdiv($n, 31), ($n % 31) + 1)->startOfDay();
    }

    /**
     * The fixed holidays and Good Friday and Easter Monday. A holiday that falls on a Sunday moves to the first
     * following day that is not already a holiday. Idd and election day depend on the moon or a Gazette notice, so they are added by hand.
     *
     * @return array<int, array{date: Carbon, title: string, note: ?string}>
     */
    public static function publicHolidays(int $year): array
    {
        $easter = self::easter($year);

        $base = collect([
            [Carbon::create($year, 1, 1), "New Year's Day"], [$easter->copy()->subDays(2), 'Good Friday'], [$easter->copy()->addDay(), 'Easter Monday'], [Carbon::create($year, 5, 1), 'Labour Day'],
            [Carbon::create($year, 6, 1), 'Madaraka Day'], [Carbon::create($year, 10, 10), 'Mazingira Day'], [Carbon::create($year, 10, 20), 'Mashujaa Day'],
            [Carbon::create($year, 12, 12), 'Jamhuri Day'], [Carbon::create($year, 12, 25), 'Christmas Day'], [Carbon::create($year, 12, 26), 'Boxing Day'],
        ])->map(fn ($x) => ['date' => $x[0]->startOfDay(), 'title' => $x[1]])->sortBy(fn ($x) => $x['date']->timestamp)->values();

        $taken = $base->map(fn ($x) => $x['date']->toDateString())->all();
        $out   = [];

        foreach ($base as $h) {
            if ($h['date']->isSunday()) {
                $next = $h['date']->copy()->addDay();

                while (in_array($next->toDateString(), $taken, true)) {
                    $next->addDay();
                }

                $taken[] = $next->toDateString();
                $out[]   = ['date' => $next, 'title' => $h['title'] . ' (observed)', 'note' => $h['date']->format('j F') . ' is a Sunday'];
            } else {
                $out[] = $h + ['note' => null];
            }
        }

        return collect($out)->sortBy(fn ($x) => $x['date']->timestamp)->values()->all();
    }

    /* ================================================================
     |  A calendar file for phones
     * ================================================================ */

    public static function ics(Collection $entries, Collection $terms, string $name): string
    {
        $esc  = fn (?string $s) => str_replace(["\\", ';', ',', "\r\n", "\n"], ['\\\\', '\\;', '\\,', '\\n', '\\n'], (string) $s);
        $fold = function (string $line) {
            $out = '';

            while (strlen($line) > 73) {
                $out .= substr($line, 0, 73) . "\r\n ";
                $line = substr($line, 73);
            }

            return $out . $line;
        };

        $host  = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'school';
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//' . $esc($name) . '//School calendar//EN', 'CALSCALE:GREGORIAN', 'X-WR-CALNAME:' . $esc($name), 'X-WR-TIMEZONE:Africa/Nairobi'];
        $stamp = gmdate('Ymd\THis\Z');

        $allDay = function (string $uid, string $title, Carbon $from, Carbon $to, ?string $where = null, ?string $about = null) use (&$lines, $esc, $stamp, $host) {
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:{$uid}@{$host}";
            $lines[] = "DTSTAMP:{$stamp}";
            $lines[] = 'DTSTART;VALUE=DATE:' . $from->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:' . $to->copy()->addDay()->format('Ymd');
            $lines[] = 'SUMMARY:' . $esc($title);
            $where && $lines[] = 'LOCATION:' . $esc($where);
            $about && $lines[] = 'DESCRIPTION:' . $esc($about);
            $lines[] = 'END:VEVENT';
        };

        foreach ($terms as $t) {
            $allDay("term-{$t->id}-open", "Term {$t->term} opens", $t->opens_on, $t->opens_on);
            $allDay("term-{$t->id}-close", "Term {$t->term} closes", $t->closes_on, $t->closes_on);
        }

        foreach ($entries as $e) {
            $title = $e->title . ($e->effect === 'closed' ? ' (no school)' : ($e->effect === 'half_day' ? ' (learners leave at ' . $e->dismissal_time . ')' : ''));

            if ($e->start_time && ! $e->isMultiDay()) {
                $day   = $e->starts_on->format('Ymd');
                $lines = array_merge($lines, ['BEGIN:VEVENT', "UID:entry-{$e->id}@{$host}", "DTSTAMP:{$stamp}", "DTSTART:{$day}T" . str_replace(':', '', $e->start_time) . '00',
                    "DTEND:{$day}T" . str_replace(':', '', $e->end_time ?: $e->start_time) . '00', 'SUMMARY:' . $esc($title)]);
                $e->location && $lines[] = 'LOCATION:' . $esc($e->location);
                $e->description && $lines[] = 'DESCRIPTION:' . $esc($e->description);
                $lines[] = 'END:VEVENT';
            } else {
                $allDay("entry-{$e->id}", $title, $e->starts_on, $e->ends_on, $e->location, $e->description);
            }
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map($fold, $lines)) . "\r\n";
    }
}