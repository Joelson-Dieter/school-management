<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Support\Calendar\SchoolCalendar;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class CalendarServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Only a day that does not exist yet. Existing days can still be corrected.
        Attendance::creating(function (Attendance $a) {
            if (SchoolCalendar::setting('attendance') !== 'block') {
                return;
            }

            $date = Carbon::parse($a->date);
            $day  = SchoolCalendar::day($date);

            if ($day['open']) {
                return;
            }

            $msg = 'There is no school on ' . $date->format('l j F') . ($day['label'] ? ' (' . $day['label'] . ')' : '') . ', so attendance cannot be taken for it. '
                . 'If learners did come in, add an Extra school day to the School Calendar first.';

            if (app()->runningInConsole()) {
                throw new RuntimeException($msg);
            }

            if (request()->expectsJson()) {
                throw new HttpResponseException(response()->json(['message' => $msg], 422));
            }

            throw new HttpResponseException(redirect()->back()->withInput()->with('error', $msg));
        });
    }
}