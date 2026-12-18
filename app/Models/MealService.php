<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MealService extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['served_on' => 'date', 'voided_at' => 'datetime', 'cost' => 'float', 'cost_per_serving' => 'float'];
    }

    public function isVoid(): bool { return $this->status === 'void'; }

    public function mealType(): BelongsTo { return $this->belongsTo(MealType::class); }
    public function recipe(): BelongsTo { return $this->belongsTo(Recipe::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
    public function items(): HasMany { return $this->hasMany(MealServiceItem::class)->with('item'); }
}