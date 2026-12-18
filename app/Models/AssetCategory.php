<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetCategory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'useful_life_years' => 'float', 'residual_percent' => 'float'];
    }

    public function assets(): HasMany { return $this->hasMany(Asset::class); }
}