<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['track_expiry' => 'boolean', 'active' => 'boolean', 'qty' => 'float', 'reorder_level' => 'float', 'last_cost' => 'float'];
    }

    public function isLow(): bool
    {
        return $this->reorder_level > 0 && $this->qty <= $this->reorder_level;
    }

    /** A quantity without needless zeros, with the unit: "12.5 kg" */
    public function fmt(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ','), '0'), '.') . ' ' . $this->unit;
    }

    public function category(): BelongsTo { return $this->belongsTo(StockCategory::class, 'stock_category_id'); }
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function batches(): HasMany { return $this->hasMany(StockBatch::class); }
    public function movements(): HasMany { return $this->hasMany(StockMovement::class); }
}