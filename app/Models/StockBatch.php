<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBatch extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['received_on' => 'date', 'expiry_date' => 'date', 'qty_in' => 'float', 'qty_left' => 'float', 'unit_cost' => 'float'];
    }

    public function item(): BelongsTo { return $this->belongsTo(StockItem::class, 'stock_item_id'); }
    public function receipt(): BelongsTo { return $this->belongsTo(StockReceipt::class, 'receipt_id'); }
}