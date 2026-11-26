<?php

namespace App\Support\Notify;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NotifySettings
{
    private const CACHE = 'notify.settings';

    public const DEFAULTS = [
        'receipts'             => true,   // send a message when a payment is recorded
        'absence_alerts'       => true,   // tell parents when a learner is marked absent
        'absence_after'        => '09:00', // hold absence alerts until this time (empty = send at once)
        'auto_reminders'       => false,  // send fee reminders every day by themselves
        'reminder_days_before' => 3,      // also remind this many days before the due date
        'reminder_every_days'  => 7,      // never remind the same learner more often than this
        'reminder_max'         => 4,      // most reminders per learner in 60 days
        'reminder_min_balance' => 500,    // do not remind for balances below this (KES)
        'quiet_from'           => '20:00', // no reminders or alerts from this time...
        'quiet_to'             => '06:00', // ...until this time
        'fallback_guardian'    => true,   // learners with no parent login: use the guardian number on file
        'support_notices'      => true,   // tell parents when a learner joins a support group, and when it finishes
    ];

    public static function all(): array
    {
        return Cache::remember(self::CACHE, 300, function () {
            $stored = DB::table('notification_settings')->pluck('value', 'key')->all();
            $out    = [];

            foreach (self::DEFAULTS as $key => $default) {
                $out[$key] = array_key_exists($key, $stored) ? self::cast($stored[$key], $default) : $default;
            }

            return $out;
        });
    }

    public static function get(string $key)
    {
        return self::all()[$key] ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }

            DB::table('notification_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value, 'updated_at' => now()]
            );
        }

        Cache::forget(self::CACHE);
    }

    /**
     * The scheduler records every run so the settings page can tell when it has stopped.
     */
    public static function beat(): void
    {
        DB::table('notification_settings')->updateOrInsert(
            ['key' => 'scheduler_last_run'],
            ['value' => now()->toDateTimeString(), 'updated_at' => now()]
        );
    }

    public static function lastBeat(): ?Carbon
    {
        $value = DB::table('notification_settings')->where('key', 'scheduler_last_run')->value('value');

        return $value ? Carbon::parse($value) : null;
    }

    public static function schedulerAlive(): bool
    {
        $beat = self::lastBeat();

        return $beat !== null && $beat->gt(now()->subMinutes(10));
    }

    private static function cast($value, $default)
    {
        if (is_bool($default)) {
            return in_array((string) $value, ['1', 'true'], true);
        }

        if (is_int($default)) {
            return (int) $value;
        }

        return (string) $value;
    }
}