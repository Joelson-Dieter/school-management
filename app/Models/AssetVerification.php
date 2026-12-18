<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetVerification extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['taken_on' => 'date'];
    }

    public function location(): BelongsTo { return $this->belongsTo(AssetLocation::class, 'location_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function lines(): HasMany { return $this->hasMany(AssetVerificationLine::class)->with('asset'); }
}