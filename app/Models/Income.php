<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Income extends Model
{
    /** status => [label, badge class] */
    public const STATUSES = [
        'expected'  => ['Expected', 'sm-badge-transferred'],
        'partial'   => ['Part received', 'sm-badge-active'],
        'received'  => ['Received', 'sm-badge-graduated'],
        'cancelled' => ['Cancelled', 'sm-badge-suspended'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'income_date'  => 'date',
            'due_date'     => 'date',
            'hire_from'    => 'date',
            'hire_to'      => 'date',
            'cancelled_at' => 'datetime',
            'in_kind'      => 'boolean',
            'restricted'   => 'boolean',
            'amount'       => 'decimal:2',
        ];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended'];
    }

    public function payerName(): string
    {
        return $this->payer?->name ?: ($this->payer_name ?: '-');
    }

    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->lt(today()) && in_array($this->status, ['expected', 'partial'], true);
    }

    /** Money actually received (an in-kind gift counts at its stated value) */
    public function receivedTotal(): float
    {
        if ($this->status === 'cancelled') {
            return 0.0;
        }

        if ($this->in_kind) {
            return (float) $this->amount;
        }

        return round((float) $this->receipts()->where('status', 'valid')->sum('amount'), 2);
    }

    public function balance(): float
    {
        if ($this->in_kind || $this->status === 'cancelled') {
            return 0.0;
        }

        return max(0.0, round((float) $this->amount - $this->receivedTotal(), 2));
    }

    public function source(): BelongsTo { return $this->belongsTo(IncomeSource::class, 'income_source_id'); }
    public function payer(): BelongsTo { return $this->belongsTo(IncomePayer::class, 'income_payer_id'); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function remedialGroup(): BelongsTo { return $this->belongsTo(RemedialGroup::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function canceller(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by'); }
    public function receipts(): HasMany { return $this->hasMany(IncomeReceipt::class); }
    public function files(): HasMany { return $this->hasMany(IncomeFile::class); }
    public function expenses(): HasMany { return $this->hasMany(Expense::class); }
    public function pledge(): BelongsTo { return $this->belongsTo(Pledge::class); }
    public function campaign(): BelongsTo { return $this->belongsTo(DonorCampaign::class, 'campaign_id'); }
}