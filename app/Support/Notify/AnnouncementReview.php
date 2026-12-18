<?php

namespace App\Support\Notify;

use App\Models\Announcement;
use App\Models\NotificationMessage;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Class teacher announcements wait for the headteacher before parents see them.
 */
class AnnouncementReview
{
    public static function enabled(): bool
    {
        return (bool) config('notify.announcement_approval', true);
    }

    /**
     * Administrators and the headteacher send directly. Everyone else is checked first.
     */
    public static function needsApproval(?User $user = null): bool
    {
        $user ??= auth()->user();

        return self::enabled() && $user !== null && ! $user->hasAnyRole(['admin', 'headteacher']);
    }

    public static function pendingCount(): int
    {
        return Announcement::where('status', 'pending')->count();
    }

    public static function returnedCount(int $userId): int
    {
        return Announcement::where('created_by', $userId)->where('status', 'returned')->count();
    }

    /* ================================================================
     |  Teacher actions
     * ================================================================ */

    public static function submit(Announcement $a): void
    {
        $a->update([
            'status'          => 'pending',
            'submitted_at'    => now(),
            'reviewed_by'     => null,
            'reviewed_at'     => null,
            'review_comment'  => null,
            'reviewer_edited' => false,
        ]);

        $title  = $a->title;
        $sender = $a->sender_label ?: $a->author?->name;

        self::email(
            self::reviewers(),
            "Announcement waiting for your approval: {$title}",
            "{$sender} has submitted an announcement for your approval.\n\n"
            . "Title: {$title}\nTo: " . ($a->audience_label ?: 'Whole school') . "\n\n"
            . "Parents will see nothing until you approve it. Review it here:\n" . route('announce.show', $a),
            $a->id
        );
    }

    public static function withdraw(Announcement $a): void
    {
        $a->update(['status' => 'draft', 'submitted_at' => null]);
    }

    /* ================================================================
     |  Reviewer actions
     * ================================================================ */

    /**
     * Approve and send. Safe if two reviewers click at once: only one wins.
     *
     * @param  array $edits optional new 'title' and 'body'
     * @return array{ok: bool, reason?: string, result?: array, announcement?: Announcement}
     */
    public static function approve(Announcement $announcement, User $by, array $edits, ?string $comment): array
    {
        $outcome = DB::transaction(function () use ($announcement, $by, $edits, $comment) {
            $a = Announcement::lockForUpdate()->findOrFail($announcement->id);

            if ($a->status !== 'pending') {
                return ['ok' => false, 'reason' => 'This announcement is no longer waiting for approval. Someone else may have decided it.'];
            }

            $a->update($edits + [
                'reviewed_by'     => $by->id,
                'reviewed_at'     => now(),
                'review_comment'  => $comment !== null && trim($comment) !== '' ? trim($comment) : null,
                'reviewer_edited' => $edits !== [],
            ]);

            $result = Announcer::publish($a);

            return ['ok' => true, 'result' => $result, 'announcement' => $a->refresh()];
        });

        if ($outcome['ok']) {
            $a = $outcome['announcement'];

            self::email(
                self::author($a),
                "Your announcement was approved: {$a->title}",
                "{$by->name} approved your announcement \"{$a->title}\" and it has been sent to " . ($a->audience_label ?: 'the whole school') . '.'
                . ($a->reviewer_edited ? "\n\nThe wording was edited slightly before it was sent." : '')
                . ($a->review_comment ? "\n\nComment: {$a->review_comment}" : '')
                . "\n\nSee how it is being delivered:\n" . route('announce.show', $a),
                $a->id
            );
        }

        return $outcome;
    }

    /**
     * Send it back to the teacher with a comment. Nothing is sent to parents.
     */
    public static function giveBack(Announcement $announcement, User $by, string $comment): bool
    {
        $done = DB::transaction(function () use ($announcement, $by, $comment) {
            $a = Announcement::lockForUpdate()->findOrFail($announcement->id);

            if ($a->status !== 'pending') {
                return false;
            }

            $a->update([
                'status'          => 'returned',
                'reviewed_by'     => $by->id,
                'reviewed_at'     => now(),
                'review_comment'  => trim($comment),
                'reviewer_edited' => false,
            ]);

            return true;
        });

        if ($done) {
            $a = $announcement->refresh();

            self::email(
                self::author($a),
                "Your announcement was returned: {$a->title}",
                "{$by->name} returned your announcement \"{$a->title}\" with this comment:\n\n" . trim($comment)
                . "\n\nNothing was sent to parents. Edit it and submit it again:\n" . route('announce.edit', $a),
                $a->id
            );
        }

        return $done;
    }

    /* ---------------------------------------------------------------- */

    /**
     * The headteacher(s), or the administrators if no headteacher is set up.
     */
    private static function reviewers(): Collection
    {
        $heads = User::whereHas('roles', fn ($q) => $q->where('name', 'headteacher'))->get();

        return $heads->isNotEmpty()
            ? $heads
            : User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->get();
    }

    private static function author(Announcement $a): Collection
    {
        return $a->author ? collect([$a->author]) : collect();
    }

    /**
     * Queue an email to staff through the notification outbox.
     * The announcement is kept in the payload only, so it never mixes with the parent delivery figures.
     */
    private static function email(iterable $users, string $subject, string $body, int $announcementId): void
    {
        $created = collect();

        foreach ($users as $user) {
            if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            try {
                $created->push(NotificationMessage::create([
                    'type'           => 'staff_notice',
                    'channel'        => 'email',
                    'recipient'      => $user->email,
                    'recipient_name' => $user->name,
                    'user_id'        => $user->id,
                    'subject'        => $subject,
                    'body'           => $body,
                    'status'         => 'queued',
                    'attempts'       => 0,
                    'payload'        => ['announcement_id' => $announcementId],
                    'created_by'     => auth()->id(),
                ]));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        Notifier::flushLater($created);
    }
}