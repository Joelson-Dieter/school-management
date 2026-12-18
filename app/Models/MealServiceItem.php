<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealServiceItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expected_qty' => 'float', 'used_qty' => 'float', 'cost' => 'float'];
    }

    public function item(): BelongsTo { return $this->belongsTo(StockItem::class, 'stock_item_id'); }
}