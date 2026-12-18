<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetVerificationLine extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
}