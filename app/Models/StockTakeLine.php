<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTakeLine extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['system_qty' => 'float', 'counted_qty' => 'float', 'variance_qty' => 'float', 'variance_value' => 'float'];
    }

    public function item(): BelongsTo { return $this->belongsTo(StockItem::class, 'stock_item_id'); }
}