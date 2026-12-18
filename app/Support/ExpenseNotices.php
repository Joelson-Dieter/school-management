<?php

namespace App\Support;

use App\Models\NotificationMessage;
use App\Support\Notify\Notifier;
use Illuminate\Support\Collection;

/**
 * Short emails to staff about approvals and requisitions, sent through the notification outbox.
 */
class ExpenseNotices
{
    public static function email(iterable $users, string $subject, string $body): void
    {
        $created = collect();

        foreach ($users as $user) {
            if (! $user || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            try {
                $created->push(NotificationMessage::create([
                    'type' => 'staff_notice', 'channel' => 'email', 'recipient' => $user->email, 'recipient_name' => $user->name,
                    'user_id' => $user->id, 'subject' => $subject, 'body' => $body, 'status' => 'queued', 'attempts' => 0,
                    'created_by' => auth()->id(),
                ]));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        Notifier::flushLater($created);
    }

    public static function to(?\App\Models\User $user): Collection
    {
        return $user ? collect([$user]) : collect();
    }
}