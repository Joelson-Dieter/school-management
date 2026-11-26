<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MpesaTransaction extends Model
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'matched'   => ['Matched', 'sm-badge-graduated'],
        'unmatched' => ['Needs attention', 'sm-badge-active'],
        'ignored'   => ['Ignored', 'sm-badge-suspended'],
    ];

    protected $fillable = [
        'trans_id', 'trans_type', 'trans_time', 'amount', 'shortcode', 'bill_ref', 'invoice_ref',
        'org_balance', 'msisdn', 'first_name', 'middle_name', 'last_name', 'status', 'student_id',
        'payment_id', 'match_method', 'note', 'resolved_by', 'resolved_at', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'trans_time'  => 'datetime',
            'resolved_at' => 'datetime',
            'amount'      => 'decimal:2',
            'payload'     => 'array',
        ];
    }

    protected function payerName(): Attribute
    {
        return Attribute::get(fn () => trim(implode(' ', array_filter([
            $this->first_name, $this->middle_name, $this->last_name,
        ]))));
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}