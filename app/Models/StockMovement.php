<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = [
        'receipt' => 'Received', 'issue' => 'Issued', 'meal' => 'Used in a meal', 'adjustment' => 'Stock-take adjustment',
        'wastage' => 'Wastage', 'reversal' => 'Reversal',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['moved_on' => 'date', 'quantity' => 'float', 'unit_cost' => 'float', 'value' => 'float', 'created_at' => 'datetime'];
    }

    public function typeLabel(): string { return self::TYPES[$this->type] ?? ucfirst($this->type); }

    public function item(): BelongsTo { return $this->belongsTo(StockItem::class, 'stock_item_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function receipt(): BelongsTo { return $this->belongsTo(StockReceipt::class, 'receipt_id'); }
}