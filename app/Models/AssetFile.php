<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetFile extends Model
{
    protected $guarded = ['id'];

    public function isImage(): bool { return str_starts_with((string) $this->mime, 'image/'); }

    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function job(): BelongsTo { return $this->belongsTo(MaintenanceJob::class, 'job_id'); }
}