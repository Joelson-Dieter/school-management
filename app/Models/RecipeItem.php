<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty_per_100' => 'float'];
    }

    public function item(): BelongsTo { return $this->belongsTo(StockItem::class, 'stock_item_id'); }
}