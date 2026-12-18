<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationMessage extends Model
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'queued'    => ['Queued', 'sm-badge-transferred'],
        'sending'   => ['Sending', 'sm-badge-transferred'],
        'sent'      => ['Sent', 'sm-badge-graduated'],
        'delivered' => ['Delivered', 'sm-badge-graduated'],
        'failed'    => ['Failed', 'sm-badge-active'],
        'skipped'   => ['Skipped', 'sm-badge-suspended'],
        'cancelled' => ['Cancelled', 'sm-badge-suspended'],
    ];

    public const TYPES = [
        'payment_receipt' => 'Payment receipt',
        'fee_reminder'    => 'Fee reminder',
        'absence_alert'   => 'Absence alert',
        'announcement'    => 'Announcement',
        'staff_notice'    => 'Staff notice',
        'report_ready'    => 'Report cards ready',
        'income_receipt'  => 'Receipt for money received',
        'support_joined'   => 'Support group: joined',
        'support_progress' => 'Support group: progress note',
        'transport_dropped' => 'School bus: dropped off', 'transport_boarded' => 'School bus: boarded', 'transport_delay' =>       'School bus: running late',
        'transport_cancelled' => 'School bus: cancelled', 'transport_decision' => 'School bus: application decision',
        'test'            => 'Test message',
    ];

    protected $fillable = [
        'type', 'channel', 'recipient', 'recipient_name', 'user_id', 'student_id', 'subject', 'body',
        'status', 'attempts', 'provider_id', 'cost', 'error', 'dedupe_key', 'payload',
        'send_after', 'sent_at', 'delivered_at', 'created_by', 'announcement_id',
    ];

    protected function casts(): array
    {
        return [
            'payload'      => 'array',
            'send_after'   => 'datetime',
            'sent_at'      => 'datetime',
            'delivered_at' => 'datetime',
            'attempts'     => 'integer',
        ];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}