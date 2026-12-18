<?php

namespace App\Providers;

use App\Support\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Every create, change and delete on the records listed in config/audit.php
        foreach (['created', 'updated', 'deleted'] as $event) {
            Event::listen("eloquent.{$event}: *", function (string $name, array $payload) use ($event) {
                $model = $payload[0] ?? null;

                if ($model instanceof Model) {
                    Audit::model($event, $model);
                }
            });
        }

        // Who signed in, and who tried to
        Event::listen(Login::class, fn (Login $e) => Audit::signedIn($e->user));
        Event::listen(Logout::class, fn (Logout $e) => $e->user ? Audit::signedOut($e->user) : null);
        Event::listen(Failed::class, fn (Failed $e) => Audit::signInFailed((string) ($e->credentials['email'] ?? '')));
        Event::listen(Lockout::class, fn (Lockout $e) => Audit::note(
            'login_failed', 'Too many sign-in attempts from one address', null, [], [null, 'Visitor', null]
        ));
        Event::listen(PasswordReset::class, fn (PasswordReset $e) => Audit::note(
            'password_reset', 'Password was reset for ' . $e->user->email, null, [], [$e->user->id, $e->user->name, null]
        ));

        // Role assignments. The class names depend on the Spatie version, so both are tried.
        // These events only fire when events_enabled is true in config/permission.php.
        $roleEvents = [
            'RoleAttachedEvent' => 'assigned', 'RoleAttached' => 'assigned',
            'RoleDetachedEvent' => 'removed',  'RoleDetached' => 'removed',
        ];

        foreach ($roleEvents as $short => $action) {
            $class = "Spatie\\Permission\\Events\\{$short}";

            if (class_exists($class)) {
                Event::listen($class, fn ($e) => Audit::roleChange($e, $action));
            }
        }
    }
}