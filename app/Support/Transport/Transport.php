<?php

namespace App\Support\Transport;

use App\Models\Asset;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Student;
use App\Models\TransportBoarding;
use App\Models\TransportCheck;
use App\Models\TransportEnrolment;
use App\Models\TransportFuelLog;
use App\Models\TransportIncident;
use App\Models\TransportRoute;
use App\Models\TransportRouteStop;
use App\Models\TransportSkip;
use App\Models\TransportStaff;
use App\Models\TransportTrip;
use App\Models\TransportVehicle;
use App\Models\User;
use App\Support\Assets\Maintenance;
use App\Support\ExpenseNotices;
use App\Support\Finance;
use App\Support\LessonKit;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Transport
{
    /* ================================================================
     |  Settings
     * ================================================================ */

    private static ?array $settings = null;

    public static function setting(string $key)
    {
        self::$settings ??= DB::table('transport_settings')->pluck('value', 'key')->all();

        return self::$settings[$key] ?? config("transport.settings.{$key}");
    }

    public static function on(string $key): bool { return (bool) (int) self::setting($key); }

    public static function put(string $key, $value): void
    {
        DB::table('transport_settings')->updateOrInsert(['key' => $key], ['value' => (string) $value]);
        self::$settings = null;
    }

    private static function managers(bool $withHead = false): Collection
    {
        $roles = $withHead ? ['admin', 'transport', 'headteacher'] : ['admin', 'transport'];

        return User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))->get();
    }

    /* ================================================================
     |  Enrolment
     * ================================================================ */

    public static function checkStop(?int $routeId, ?int $stopId): void
    {
        if ($stopId && ! TransportRouteStop::where('route_id', $routeId)->where('stop_id', $stopId)->exists()) {
            throw new RuntimeException('That stop is not on the chosen route. Add it to the route first.');
        }
    }

    public static function live(int $studentId): ?TransportEnrolment
    {
        return TransportEnrolment::where('student_id', $studentId)->whereIn('status', ['pending', 'active', 'paused'])->first();
    }

    /** Staff enrol a learner on a route. Returns the enrolment. */
    public static function enrol(array $d, User $by): TransportEnrolment
    {
        $student = Student::findOrFail($d['student_id']);

        if ($student->status !== 'active') {
            throw new RuntimeException($student->full_name . ' is not an active learner.');
        }

        if (self::live($student->id)) {
            throw new RuntimeException($student->full_name . ' already has a school bus place or application.');
        }

        $route = TransportRoute::findOrFail($d['route_id']);

        self::checkStop($route->id, $d['pickup_stop_id'] ?? null);
        self::checkStop($route->id, $d['drop_stop_id'] ?? null);

        return TransportEnrolment::create([
            'student_id' => $student->id, 'route_id' => $route->id, 'pickup_stop_id' => $d['pickup_stop_id'] ?? null, 'drop_stop_id' => $d['drop_stop_id'] ?? ($d['pickup_stop_id'] ?? null),
            'mode' => $d['mode'] ?? 'both', 'days' => self::days($d['days'] ?? null), 'status' => 'active', 'start_date' => $d['start_date'] ?? today(), 'end_date' => $d['end_date'] ?? null,
            'fee' => array_key_exists('fee', $d) && $d['fee'] !== null && $d['fee'] !== '' ? (float) $d['fee'] : (float) $route->fee_per_term, 'fee_note' => $d['fee_note'] ?? null,
            'source' => 'staff', 'decided_by' => $by->id, 'decided_at' => now(),
        ]);
    }

    public static function days($value): string
    {
        $d = collect((array) ($value ?? [1, 2, 3, 4, 5]))->map(fn ($x) => (int) $x)->filter(fn ($x) => $x >= 1 && $x <= 7)->unique()->sort()->implode('');

        return $d !== '' ? $d : '12345';
    }

    /** A parent asks for a place. The coordinator chooses the route and the stops. */
    public static function apply(Student $student, array $d, User $by): TransportEnrolment
    {
        if (! self::on('accept_applications')) {
            throw new RuntimeException('The school is not taking bus applications online right now. Please contact the school office.');
        }

        if (self::live($student->id)) {
            throw new RuntimeException($student->first_name . ' already has a school bus place or an application waiting.');
        }

        $e = TransportEnrolment::create([
            'student_id' => $student->id, 'mode' => $d['mode'], 'days' => self::days($d['days'] ?? null), 'status' => 'pending', 'source' => 'parent',
            'requested_by' => $by->id, 'request_note' => trim($d['note']), 'start_date' => $d['start_date'] ?? null,
        ]);

        ExpenseNotices::email(self::managers(), 'A school bus application needs a decision', "A parent has applied for a school bus place:\n" . route('transport.enrolments', ['status' => 'pending']));

        return $e;
    }

    public static function approve(TransportEnrolment $e, array $d, User $by): TransportEnrolment
    {
        $route = TransportRoute::findOrFail($d['route_id']);

        self::checkStop($route->id, $d['pickup_stop_id'] ?? null);
        self::checkStop($route->id, $d['drop_stop_id'] ?? null);

        $e->update([
            'route_id' => $route->id, 'pickup_stop_id' => $d['pickup_stop_id'] ?? null, 'drop_stop_id' => $d['drop_stop_id'] ?? ($d['pickup_stop_id'] ?? null), 'mode' => $d['mode'], 'days' => self::days($d['days'] ?? null),
            'fee' => ($d['fee'] ?? '') !== '' ? (float) $d['fee'] : (float) $route->fee_per_term, 'start_date' => $d['start_date'] ?? today(), 'status' => 'active',
            'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $d['note'] ?? null,
        ]);

        TransportNotices::decision($e->refresh());

        return $e;
    }

    public static function decline(TransportEnrolment $e, string $note, User $by): void
    {
        $e->update(['status' => 'declined', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);

        TransportNotices::decision($e->refresh());
    }

    public static function setStatus(TransportEnrolment $e, string $status): void
    {
        $e->update(['status' => $status, 'end_date' => $status === 'ended' ? today() : $e->end_date]);
        self::refreshToday($e->student_id);
    }

    /* ================================================================
     |  Skipping a day
     * ================================================================ */

    public static function skip(Student $s, Carbon $date, string $direction, ?string $reason, ?User $by): TransportSkip
    {
        if ($date->lt(today()) || $date->gt(today()->addDays(30))) {
            throw new RuntimeException('Choose today or a day in the next 30 days.');
        }
        if (! \App\Support\Calendar\SchoolCalendar::isSchoolDay($date)) {
            throw new RuntimeException('There is no school on ' . $date->format('l j F') . ', so there is no bus to skip.');
        }

        foreach (['am', 'pm'] as $dir) {
            if (($direction === 'both' || $direction === $dir) && TransportTrip::whereDate('trip_date', $date)->where('direction', $dir)->whereIn('status', ['in_progress', 'completed'])
                ->whereHas('boardings', fn ($q) => $q->where('student_id', $s->id))->exists()) {
                throw new RuntimeException('The ' . ($dir === 'am' ? 'morning' : 'afternoon') . ' bus has already left, so it cannot be skipped.');
            }
        }

        $skip = TransportSkip::firstOrCreate(['student_id' => $s->id, 'skip_date' => $date->toDateString(), 'direction' => $direction], ['reason' => $reason, 'by_user' => $by?->id]);

        self::refreshToday($s->id, $date);

        return $skip;
    }

    public static function unskip(TransportSkip $k): void
    {
        $k->delete();

        self::refreshToday($k->student_id, $k->skip_date);
    }

    /** After an enrolment or skip changes, bring the trips that are not started up to date */
    private static function refreshToday(int $studentId, ?Carbon $date = null): void
    {
        foreach (TransportTrip::whereDate('trip_date', $date ?? today())->where('status', 'scheduled')->get() as $trip) {
            self::syncBoardings($trip);
        }
    }

    /* ================================================================
     |  Trips
     * ================================================================ */

    private static function expected(int $routeId, Carbon $date, string $dir): Collection
    {
        return TransportEnrolment::where('route_id', $routeId)->where('status', 'active')->whereIn('mode', ['both', $dir])->where('days', 'like', '%' . $date->dayOfWeekIso . '%')
            ->where(fn ($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', $date))->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $date))
            ->whereHas('student', fn ($q) => $q->where('status', 'active'))->get();
    }

    public static function syncBoardings(TransportTrip $trip): int
    {
        if (! $trip->isOpen()) {
            return 0;
        }

        $enrols = self::expected($trip->route_id, $trip->trip_date, $trip->direction);
        $skips  = TransportSkip::whereDate('skip_date', $trip->trip_date)->whereIn('direction', [$trip->direction, 'both'])->pluck('student_id')->all();
        $have   = $trip->boardings()->get()->keyBy('student_id');

        foreach ($enrols as $e) {
            $stop   = $trip->direction === 'am' ? $e->pickup_stop_id : $e->drop_stop_id;
            $status = in_array($e->student_id, $skips, true) ? 'skipped' : 'expected';

            if (! $have->has($e->student_id)) {
                TransportBoarding::create(['trip_id' => $trip->id, 'student_id' => $e->student_id, 'stop_id' => $stop, 'status' => $status]);
            } elseif (in_array($have[$e->student_id]->status, ['expected', 'skipped'], true)) {
                $have[$e->student_id]->update(['status' => $status, 'stop_id' => $stop]);
            }
        }

        $trip->boardings()->whereIn('status', ['expected', 'skipped'])->whereNotIn('student_id', $enrols->pluck('student_id'))->delete();

        return $enrols->count();
    }

    /** @return array{made: int, existing: int} */
    public static function createTrips(Carbon $date, ?int $routeId = null): array
    {
        $made = $existing = 0;

        $calendar = \App\Support\Calendar\SchoolCalendar::day($date);

        if (! $calendar['open']) {
            return ['made' => 0, 'existing' => 0, 'closed' => $calendar['label'] ?: 'no school'];
        }

        foreach (TransportRoute::where('active', true)->when($routeId, fn ($q) => $q->where('id', $routeId))->get() as $route) {
            foreach (['am', 'pm'] as $dir) {
                if (TransportTrip::where(['route_id' => $route->id, 'trip_date' => $date->toDateString(), 'direction' => $dir])->exists()) {
                    $existing++;

                    continue;
                }

                if (self::expected($route->id, $date, $dir)->isEmpty()) {
                    continue;
                }

                $trip = TransportTrip::create(['route_id' => $route->id, 'trip_date' => $date->toDateString(), 'direction' => $dir, 'vehicle_id' => $route->vehicle_id,
                    'driver_id' => $route->driver_id, 'conductor_id' => $route->conductor_id, 'status' => 'scheduled',
                    'notes' => $dir === 'pm' && $calendar['dismissal'] ? 'Early dismissal at ' . $calendar['dismissal'] : null]);

                self::syncBoardings($trip);
                $made++;
            }
        }

        return ['made' => $made, 'existing' => $existing];
    }

    public static function counts(TransportTrip $t): array
    {
        $by = $t->boardings()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return ['expected' => (int) ($by['expected'] ?? 0), 'boarded' => (int) ($by['boarded'] ?? 0), 'alighted' => (int) ($by['alighted'] ?? 0), 'absent' => (int) ($by['absent'] ?? 0), 'skipped' => (int) ($by['skipped'] ?? 0)];
    }

    public static function checkedToday(TransportVehicle $v): ?TransportCheck
    {
        return TransportCheck::where('vehicle_id', $v->id)->whereDate('check_date', today())->orderByDesc('id')->first();
    }

    public static function start(TransportTrip $t, ?int $odometer, User $by): void
    {
        if ($t->status !== 'scheduled') {
            throw new RuntimeException('This trip has already started or finished.');
        }

        if (! $t->driver_id) {
            throw new RuntimeException('Choose a driver before the trip starts.');
        }

        $problems = Compliance::tripProblems($t);

        if ($problems) {
            throw new RuntimeException('This trip cannot start: ' . implode(' ', $problems));
        }

        if (self::on('require_check')) {
            $check = self::checkedToday($t->vehicle);

            if (! $check) {
                throw new RuntimeException('Do the vehicle check first. It takes a minute.');
            }

            if ($check->critical_failed) {
                throw new RuntimeException('The vehicle failed an important check today, so it cannot be used until it is put right.');
            }
        }

        $t->update(['status' => 'in_progress', 'started_at' => now(), 'start_odometer' => $odometer ?: $t->vehicle->odometer ?: null]);
    }

    /** Tap a learner on or off the bus */
    public static function mark(TransportTrip $t, TransportBoarding $b, string $action, User $by): TransportBoarding
    {
        if ($t->status !== 'in_progress') {
            throw new RuntimeException('Start the trip first.');
        }

        $now = now();

        match ($action) {
            'board'  => $b->update(['status' => 'boarded', 'boarded_at' => $now, 'alighted_at' => null, 'marked_by' => $by->id]),
            'alight' => $b->status === 'boarded' ? $b->update(['status' => 'alighted', 'alighted_at' => $now, 'marked_by' => $by->id]) : throw new RuntimeException('That learner is not marked on the bus.'),
            'absent' => $b->update(['status' => 'absent', 'marked_by' => $by->id]),
            'undo'   => $b->update(['status' => $b->status === 'alighted' ? 'boarded' : 'expected', 'alighted_at' => null, 'boarded_at' => $b->status === 'alighted' ? $b->boarded_at : null, 'marked_by' => $by->id]),
            default  => throw new RuntimeException('Unknown action.'),
        };

        $b->refresh();

        if ($action === 'alight' && $t->direction === 'pm') {
            TransportNotices::dropped($b);
        }

        if ($action === 'board') {
            TransportNotices::boarded($b);
        }

        return $b;
    }

    /** At school in the morning: everyone gets off */
    public static function alightAll(TransportTrip $t, User $by): int
    {
        if ($t->status !== 'in_progress') {
            throw new RuntimeException('Start the trip first.');
        }

        return $t->boardings()->where('status', 'boarded')->update(['status' => 'alighted', 'alighted_at' => now(), 'marked_by' => $by->id]);
    }

    public static function complete(TransportTrip $t, ?int $endOdometer, bool $confirmed, User $by): void
    {
        if ($t->status !== 'in_progress') {
            throw new RuntimeException('This trip is not running.');
        }

        $on = $t->boardings()->with('student')->where('status', 'boarded')->get();

        if ($on->isNotEmpty() && ! $confirmed) {
            throw new RuntimeException($on->count() . ' ' . ($on->count() === 1 ? 'learner is' : 'learners are') . ' still marked on the bus: ' . $on->map(fn ($b) => $b->student->first_name)->implode(', ')
                . '. Mark them off, or tick the box to confirm everyone has left the bus.');
        }

        DB::transaction(function () use ($t, $endOdometer, $by, $on) {
            if ($on->isNotEmpty()) {
                $t->boardings()->where('status', 'boarded')->update(['status' => 'alighted', 'alighted_at' => now(), 'marked_by' => $by->id, 'note' => 'Confirmed off the bus at the end of the trip']);
            }

            $t->boardings()->where('status', 'expected')->update(['status' => 'absent']);

            $t->update(['status' => 'completed', 'ended_at' => now(), 'end_odometer' => $endOdometer ?: $t->end_odometer]);

            if ($endOdometer && $t->vehicle && $endOdometer > $t->vehicle->odometer) {
                $t->vehicle->update(['odometer' => $endOdometer]);
            }
        });
    }

    public static function delay(TransportTrip $t, int $minutes, ?string $reason): void
    {
        if (! $t->isOpen()) {
            throw new RuntimeException('This trip is over.');
        }

        $t->update(['delay_minutes' => $minutes, 'delay_reason' => $reason]);

        TransportNotices::delay($t->loadMissing('route'), $minutes, $reason);
    }

    public static function cancel(TransportTrip $t, string $reason): void
    {
        if (! $t->isOpen()) {
            throw new RuntimeException('This trip is already over.');
        }

        $t->update(['status' => 'cancelled', 'cancel_reason' => $reason]);

        TransportNotices::cancelled($t->loadMissing('route'));
    }

    /* ================================================================
     |  Vehicle checks
     * ================================================================ */

    /** @param array<string, bool> $answers key => passed */
    public static function recordCheck(TransportVehicle $v, array $answers, ?string $notes, ?TransportStaff $staff, User $by): TransportCheck
    {
        $items    = [];
        $failed   = [];
        $critical = [];

        foreach (config('transport.checklist') as $key => [$label, $isCritical]) {
            $ok = (bool) ($answers[$key] ?? false);
            $items[$key] = $ok;

            if (! $ok) {
                $failed[] = $label;

                if ($isCritical) {
                    $critical[] = $label;
                }
            }
        }

        $check = TransportCheck::create(['vehicle_id' => $v->id, 'check_date' => today(), 'staff_id' => $staff?->id, 'items' => $items, 'notes' => $notes, 'failed' => count($failed),
            'critical_failed' => $critical !== [], 'created_by' => $by->id]);

        if ($critical) {
            $v->update(['blocked_reason' => 'Failed the check on ' . today()->format('j M') . ': ' . implode(', ', $critical), 'blocked_source' => 'check']);

            self::incident(['vehicle_id' => $v->id, 'type' => 'defect', 'severity' => 'high', 'description' => 'The daily check failed: ' . implode('; ', $failed) . ($notes ? ". {$notes}" : ''), 'maintenance' => true], $by);
        } elseif ($v->blocked_source === 'check') {
            $v->update(['blocked_reason' => null, 'blocked_source' => null]);
        }

        return $check;
    }

    /* ================================================================
     |  Incidents
     * ================================================================ */

    public static function incident(array $d, User $by): TransportIncident
    {
        $i = TransportIncident::create([
            'trip_id' => $d['trip_id'] ?? null, 'vehicle_id' => $d['vehicle_id'] ?? null, 'student_id' => $d['student_id'] ?? null, 'type' => $d['type'], 'severity' => $d['severity'],
            'occurred_at' => $d['occurred_at'] ?? now(), 'description' => trim($d['description']), 'action_taken' => $d['action_taken'] ?? null, 'status' => 'open', 'reported_by' => $by->id,
        ]);

        $i->update(['number' => 'TI-' . $i->created_at->year . '-' . str_pad((string) $i->id, 5, '0', STR_PAD_LEFT)]);

        $vehicle = $i->vehicle_id ? TransportVehicle::with('asset')->find($i->vehicle_id) : null;

        if (! empty($d['maintenance']) && $vehicle?->asset) {
            try {
                $job = Maintenance::report(['title' => 'School bus: ' . $i->typeLabel(), 'description' => $i->description, 'priority' => $i->severity === 'high' ? 'urgent' : 'high', 'asset_tag' => $vehicle->asset->tag], $by);
                $i->update(['job_id' => $job->id]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $serious = $i->severity === 'high' || in_array($i->type, ['accident', 'medical'], true);

        ExpenseNotices::email(self::managers($serious), ($serious ? 'URGENT: ' : '') . 'School bus incident: ' . $i->typeLabel(), "An incident was reported ({$i->number}):\n" . route('transport.incidents'));

        return $i;
    }

    /* ================================================================
     |  Fuel
     * ================================================================ */

    public static function logFuel(array $d, User $by, bool $makeExpense): TransportFuelLog
    {
        return DB::transaction(function () use ($d, $by, $makeExpense) {
            $v   = TransportVehicle::findOrFail($d['vehicle_id']);
            $log = TransportFuelLog::create(['vehicle_id' => $v->id, 'fuel_date' => $d['fuel_date'], 'litres' => $d['litres'], 'cost' => $d['cost'], 'odometer' => $d['odometer'] ?? null,
                'station' => $d['station'] ?? null, 'notes' => $d['notes'] ?? null, 'created_by' => $by->id]);

            if (! empty($d['odometer']) && (int) $d['odometer'] > $v->odometer) {
                $v->update(['odometer' => (int) $d['odometer']]);
            }

            if ($makeExpense) {
                $date  = Carbon::parse($d['fuel_date']);
                $cost  = round((float) $d['cost'], 2);
                $needs = Finance::needsApproval($cost, $by);

                $expense = Expense::create([
                    'expense_date' => $date, 'term' => LessonKit::term($date), 'year' => $date->year,
                    'expense_category_id' => ExpenseCategory::where('name', 'Fuel and gas')->value('id') ?: ExpenseCategory::where('name', 'Transport')->value('id') ?: ExpenseCategory::where('name', 'Miscellaneous')->value('id'),
                    'payee' => $d['station'] ?: 'Fuel station', 'description' => "Fuel: {$v->label()}, {$d['litres']} litres", 'notes' => null, 'amount' => $cost,
                    'status' => $needs ? 'pending' : 'approved', 'created_by' => $by->id, 'approved_by' => $needs ? null : ($by->hasAnyRole(['admin', 'headteacher']) ? $by->id : null),
                    'approved_at' => $needs ? null : now(), 'review_note' => $needs ? null : 'Fuel log', 'source' => 'transport', 'source_key' => 'fuel' . $log->id,
                ]);

                $expense->update(['number' => Finance::number($expense)]);
                $log->update(['expense_id' => $expense->id]);
            }

            return $log;
        });
    }

    /* ================================================================
     |  For dashboards and the parent card
     * ================================================================ */

    public static function snapshot(): array
    {
        $trips = TransportTrip::whereDate('trip_date', today())->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $docs  = Compliance::overview();

        $noStop = TransportEnrolment::where('status', 'active')->where(fn ($q) => $q->where(fn ($w) => $w->whereIn('mode', ['both', 'am'])->whereNull('pickup_stop_id'))
            ->orWhere(fn ($w) => $w->whereIn('mode', ['both', 'pm'])->whereNull('drop_stop_id')))->count();

        return [
            'trips' => (int) $trips->sum(), 'running' => (int) ($trips['in_progress'] ?? 0), 'done' => (int) ($trips['completed'] ?? 0), 'waiting' => (int) ($trips['scheduled'] ?? 0),
            'learners' => TransportEnrolment::where('status', 'active')->count(), 'pending' => TransportEnrolment::where('status', 'pending')->count(), 'no_stop' => $noStop,
            'incidents' => TransportIncident::where('status', 'open')->count(), 'blocked' => TransportVehicle::whereNotNull('blocked_reason')->count(),
            'expired' => $docs['expired'], 'expiring' => $docs['expiring'], 'missing' => $docs['missing'],
        ];
    }

    /** What a parent sees for one child */
    public static function childCard(Student $s): array
    {
        $e = TransportEnrolment::with(['route.vehicle', 'route.driver', 'route.conductor', 'route.routeStops', 'pickup', 'drop'])->where('student_id', $s->id)->whereIn('status', ['pending', 'active', 'paused'])->latest('id')->first();

        $trips = $e && $e->route_id
            ? TransportTrip::with(['boardings' => fn ($q) => $q->where('student_id', $s->id)->with('stop')])->whereDate('trip_date', today())->where('route_id', $e->route_id)->get()->keyBy('direction')
            : collect();

        return ['enrolment' => $e, 'trips' => $trips, 'skips' => TransportSkip::where('student_id', $s->id)->whereDate('skip_date', '>=', today())->orderBy('skip_date')->get(),
            'accepting' => self::on('accept_applications'), 'share_phone' => self::on('share_driver_phone'), 'office' => self::setting('contact_phone')];
    }
}