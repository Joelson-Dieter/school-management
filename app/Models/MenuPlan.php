<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuPlan extends Model
{
    protected $table = 'menu_plan';

    protected $guarded = ['id'];

    public function recipe(): BelongsTo { return $this->belongsTo(Recipe::class); }
    public function mealType(): BelongsTo { return $this->belongsTo(MealType::class); }
}