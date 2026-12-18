<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetLocation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function kindLabel(): string { return config('assets.location_kinds.' . $this->kind, ucfirst($this->kind)); }

    public function assets(): HasMany { return $this->hasMany(Asset::class, 'location_id'); }
}