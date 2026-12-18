<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    protected $fillable = [
        'title', 'body', 'audience_type', 'audience_ids', 'audience_label', 'channels', 'urgent',
        'send_at', 'status', 'published_at', 'created_by', 'sender_label',
        'learner_count', 'sms_count', 'email_count', 'no_contact_count',
        'submitted_at', 'reviewed_by', 'reviewed_at', 'review_comment', 'reviewer_edited',
    ];

    protected function casts(): array
    {
        return [
            'audience_ids'    => 'array',
            'channels'        => 'array',
            'urgent'          => 'boolean',
            'reviewer_edited' => 'boolean',
            'send_at'         => 'datetime',
            'published_at'    => 'datetime',
            'submitted_at'    => 'datetime',
            'reviewed_at'     => 'datetime',
        ];
    }

    public function usesChannel(string $channel): bool
    {
        return in_array($channel, $this->channels ?? [], true);
    }

    /**
     * [label, badge class]. $queued is the number of messages still waiting to go out.
     */
    public function displayStatus(int $queued = 0): array
    {
        return match (true) {
            $this->status === 'draft'                    => ['Draft', 'sm-badge-suspended'],
            $this->status === 'pending'                  => ['Awaiting approval', 'sm-badge-transferred'],
            $this->status === 'returned'                 => ['Returned', 'sm-badge-active'],
            $this->status === 'cancelled'                => ['Cancelled', 'sm-badge-suspended'],
            $this->send_at && $this->send_at->isFuture() => ['Scheduled', 'sm-badge-transferred'],
            $queued > 0                                  => ['Sending', 'sm-badge-transferred'],
            default                                      => ['Sent', 'sm-badge-graduated'],
        };
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(NotificationMessage::class);
    }
}