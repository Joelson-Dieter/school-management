<?php

namespace App\Http\Controllers;

use App\Models\CalendarTerm;
use App\Models\User;
use App\Support\Calendar\SchoolCalendar;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        try {
            $month = $request->filled('month') ? Carbon::createFromFormat('Y-m', $request->input('month'))->startOfMonth() : today()->startOfMonth();
        } catch (\Throwable) {
            $month = today()->startOfMonth();
        }

        $category = array_key_exists((string) $request->input('category'), config('calendar.categories')) ? $request->input('category') : null;

        $start   = $month->copy()->startOfWeek(Carbon::MONDAY);
        $end     = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $entries = SchoolCalendar::visibleEntries($user, $start, $end, $category);

        $weeks = [];

        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $weeks[(int) floor($d->diffInDays($start) / 7)][] = [
                'date' => $d->copy(), 'day' => SchoolCalendar::day($d), 'entries' => $entries->filter(fn ($e) => $e->starts_on->lte($d) && $e->ends_on->gte($d))->values(),
            ];
        }

        return view('calendar.index', [
            'month' => $month, 'weeks' => $weeks, 'category' => $category, 'key' => SchoolCalendar::keyDates($user),
            'agenda' => $entries->filter(fn ($e) => $e->ends_on->gte($month) && $e->starts_on->lte($month->copy()->endOfMonth()))->values(),
            'feed' => route('calendar.feed', $this->token($user)), 'canManage' => $user->hasAnyRole(['admin', 'headteacher']),
        ]);
    }

    public function year(Request $request): View
    {
        $year = max(2020, min(2100, (int) $request->input('year', today()->year)));

        $months = collect(range(1, 12))->map(function ($m) use ($year, $request) {
            $first = Carbon::create($year, $m, 1);
            $days  = [];

            for ($d = $first->copy(); $d->month === $m; $d->addDay()) {
                $days[] = ['date' => $d->copy(), 'day' => SchoolCalendar::day($d)];
            }

            return ['first' => $first, 'days' => $days, 'events' => SchoolCalendar::visibleEntries($request->user(), $first, $first->copy()->endOfMonth())->where('effect', 'none')->count()];
        });

        return view('calendar.year', ['year' => $year, 'months' => $months, 'terms' => CalendarTerm::where('year', $year)->orderBy('term')->get()]);
    }

    /** The events a person may see, as a file for their calendar app */
    public function export(Request $request)
    {
        return $this->file($request->user());
    }

    /** The same file through a private link, so a phone's calendar can subscribe and stay up to date */
    public function feed(string $token)
    {
        $user = User::where('calendar_token', $token)->whereNull('disabled_at')->firstOrFail();

        return $this->file($user, true);
    }

    public function resetFeed(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['calendar_token' => Str::random(40)])->save();

        return back()->with('success', 'You have a new subscription link. The old one has stopped working, so add the new one to your phone.');
    }

    private function token(User $user): string
    {
        if (! $user->calendar_token) {
            $user->forceFill(['calendar_token' => Str::random(40)])->save();
        }

        return $user->calendar_token;
    }

    private function file(User $user, bool $inline = false)
    {
        $from = today()->subMonths(2);
        $to   = today()->addMonths(18);

        $body = SchoolCalendar::ics(SchoolCalendar::visibleEntries($user, $from, $to), CalendarTerm::whereDate('closes_on', '>=', $from)->whereDate('opens_on', '<=', $to)->orderBy('opens_on')->get(), (string) config('app.name'));

        return response($body, 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="school-calendar.ics"', 'Cache-Control' => 'private, max-age=900']);
    }
}