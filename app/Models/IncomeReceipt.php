<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncomeReceipt extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'voided_at'   => 'datetime',
            'amount'      => 'decimal:2',
        ];
    }

    public function isVoid(): bool
    {
        return $this->status === 'void';
    }

    public function income(): BelongsTo { return $this->belongsTo(Income::class); }
    public function receiver(): BelongsTo { return $this->belongsTo(User::class, 'received_by'); }
    public function voider(): BelongsTo { return $this->belongsTo(User::class, 'voided_by'); }
    public function mpesaTransaction(): BelongsTo { return $this->belongsTo(MpesaTransaction::class); }
}