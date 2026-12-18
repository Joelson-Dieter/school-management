<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialStatement extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'as_at' => 'date', 'requested_at' => 'datetime', 'finalised_at' => 'datetime'];
    }

    public function isFinal(): bool
    {
        return $this->status === 'final';
    }

    public function preparer(): BelongsTo { return $this->belongsTo(User::class, 'prepared_by'); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'finalised_by'); }
}