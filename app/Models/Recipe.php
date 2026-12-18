<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function mealType(): BelongsTo { return $this->belongsTo(MealType::class); }
    public function items(): HasMany { return $this->hasMany(RecipeItem::class)->with('item'); }
}