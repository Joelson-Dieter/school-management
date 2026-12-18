<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockCategory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_food' => 'boolean', 'active' => 'boolean'];
    }

    public function items(): HasMany { return $this->hasMany(StockItem::class); }
    public function expenseCategory(): BelongsTo { return $this->belongsTo(ExpenseCategory::class); }
}