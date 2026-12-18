<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringTemplate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date', 'end_date' => 'date', 'next_due' => 'date', 'last_generated_at' => 'datetime',
            'active' => 'boolean', 'amount' => 'float',
        ];
    }

    public function isExpense(): bool
    {
        return $this->kind === 'expense';
    }

    public function holder(): string
    {
        return $this->isExpense()
            ? ($this->vendor?->name ?: ($this->payee ?: '-'))
            : ($this->payer?->name ?: ($this->payer_name ?: '-'));
    }

    public function category(): BelongsTo { return $this->belongsTo(ExpenseCategory::class, 'expense_category_id'); }
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function source(): BelongsTo { return $this->belongsTo(IncomeSource::class, 'income_source_id'); }
    public function payer(): BelongsTo { return $this->belongsTo(IncomePayer::class, 'income_payer_id'); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function feeItem(): BelongsTo { return $this->belongsTo(FeeItem::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function occurrences(): HasMany { return $this->hasMany(RecurringOccurrence::class); }
}