<?php

namespace App\Support\Transport;

use App\Models\Student;
use App\Models\TransportBoarding;
use App\Models\TransportEnrolment;
use App\Models\TransportTrip;
use App\Support\Notify\Notifier;

/**
 * Messages to families. A failure here must never stop a driver's tap, so everything is caught.
 */
class TransportNotices
{
    public const PLACEHOLDERS = [
        'transport_dropped'   => ['school', 'parent', 'learner', 'route', 'stop', 'time'],
        'transport_boarded'   => ['school', 'parent', 'learner', 'route', 'stop', 'time'],
        'transport_delay'     => ['school', 'parent', 'learner', 'route', 'minutes', 'reason'],
        'transport_cancelled' => ['school', 'parent', 'learner', 'route', 'when', 'reason'],
        'transport_decision'  => ['school', 'parent', 'learner', 'decision'],
    ];

    public static function defaults(string $type, string $channel): ?array
    {
        $text = [
            'transport_dropped' => [
                'sms' => ['subject' => null, 'body' => '{school}: {learner} was dropped off at {stop} at {time}.'],
                'email' => ['subject' => '{learner} was dropped off', 'body' => "Dear {parent},\n\n{learner} was dropped off at {stop} at {time} from the school bus ({route}).\n\n{school}"],
            ],
            'transport_boarded' => [
                'sms' => ['subject' => null, 'body' => '{school}: {learner} boarded the school bus ({route}) at {stop} at {time}.'],
                'email' => ['subject' => '{learner} boarded the school bus', 'body' => "Dear {parent},\n\n{learner} boarded the school bus ({route}) at {stop} at {time}.\n\n{school}"],
            ],
            'transport_delay' => [
                'sms' => ['subject' => null, 'body' => '{school}: the {route} bus is running about {minutes} minutes late. {reason}'],
                'email' => ['subject' => 'The {route} bus is running late', 'body' => "Dear {parent},\n\nThe {route} bus, which {learner} travels on, is running about {minutes} minutes late.\n\n{reason}\n\n{school}"],
            ],
            'transport_cancelled' => [
                'sms' => ['subject' => null, 'body' => '{school}: the {route} bus will not run {when}. {reason} Please make other arrangements for {learner}.'],
                'email' => ['subject' => 'The {route} bus will not run {when}', 'body' => "Dear {parent},\n\nThe {route} bus will not run {when}. {reason}\n\nPlease make other arrangements for {learner}.\n\n{school}"],
            ],
            'transport_decision' => [
                'sms' => ['subject' => null, 'body' => '{school}: {decision}'],
                'email' => ['subject' => 'School bus for {learner}', 'body' => "Dear {parent},\n\n{decision}\n\n{school}"],
            ],
        ];

        return $text[$type][$channel] ?? null;
    }

    private static function send(Student $student, string $type, array $vars, string $dedupe): void
    {
        try {
            $messages = Notifier::toStudent($student, $type, $vars, ['dedupe' => $dedupe, 'send_after' => null]);

            if ($messages && count($messages) > 0) {
                Notifier::flushLater($messages);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function dropped(TransportBoarding $b): void
    {
        if (! Transport::on('notify_dropped')) {
            return;
        }

        $b->loadMissing(['student', 'stop', 'trip.route']);

        self::send($b->student, 'transport_dropped', ['learner' => $b->student->first_name, 'route' => $b->trip->route->name, 'stop' => $b->stop?->name ?? 'the stop', 'time' => $b->alighted_at?->format('H:i')], "transport:{$b->id}:dropped");
    }

    public static function boarded(TransportBoarding $b): void
    {
        if (! Transport::on('notify_boarded')) {
            return;
        }

        $b->loadMissing(['student', 'stop', 'trip.route']);

        self::send($b->student, 'transport_boarded', ['learner' => $b->student->first_name, 'route' => $b->trip->route->name, 'stop' => $b->stop?->name ?? 'the stop', 'time' => $b->boarded_at?->format('H:i')], "transport:{$b->id}:boarded");
    }

    public static function delay(TransportTrip $t, int $minutes, ?string $reason): void
    {
        if (! Transport::on('notify_delay') || $minutes < (int) Transport::setting('delay_minutes')) {
            return;
        }

        foreach ($t->boardings()->with('student')->whereIn('status', ['expected', 'boarded'])->get() as $b) {
            self::send($b->student, 'transport_delay', ['learner' => $b->student->first_name, 'route' => $t->route->name, 'minutes' => $minutes, 'reason' => $reason ?: ''], "transport:{$t->id}:delay:{$minutes}:{$b->student_id}");
        }
    }

    public static function cancelled(TransportTrip $t): void
    {
        if (! Transport::on('notify_cancelled')) {
            return;
        }

        $when = $t->trip_date->isToday() ? ($t->direction === 'am' ? 'this morning' : 'this afternoon') : 'on ' . $t->trip_date->format('D j M');

        foreach ($t->boardings()->with('student')->whereIn('status', ['expected', 'skipped'])->get() as $b) {
            self::send($b->student, 'transport_cancelled', ['learner' => $b->student->first_name, 'route' => $t->route->name, 'when' => $when, 'reason' => (string) $t->cancel_reason], "transport:{$t->id}:cancel:{$b->student_id}");
        }
    }

    public static function decision(TransportEnrolment $e): void
    {
        if (! Transport::on('notify_decision')) {
            return;
        }

        $e->loadMissing(['student', 'route', 'pickup']);

        $text = $e->status === 'active'
            ? "{$e->student->first_name} has a place on the school bus: {$e->route?->name}, picked up at " . ($e->pickup?->name ?? 'the agreed stop') . '. You can see the times and today\'s bus on the parent portal.'
            : "We are sorry: we could not offer {$e->student->first_name} a school bus place. " . ($e->decision_note ?: 'Please contact the school office.');

        self::send($e->student, 'transport_decision', ['learner' => $e->student->first_name, 'decision' => $text], "transport:enrol:{$e->id}:{$e->status}");
    }
}