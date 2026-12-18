<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockReceipt extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['received_on' => 'date', 'voided_at' => 'datetime', 'total' => 'float'];
    }

    public function isVoid(): bool { return $this->status === 'void'; }
    public function supplierName(): string { return $this->vendor?->name ?: ($this->supplier ?: '-'); }

    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function expense(): BelongsTo { return $this->belongsTo(Expense::class); }
    public function receiver(): BelongsTo { return $this->belongsTo(User::class, 'received_by'); }
    public function movements(): HasMany { return $this->hasMany(StockMovement::class, 'receipt_id')->where('type', 'receipt'); }
}