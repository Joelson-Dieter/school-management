<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareFile extends Model
{
    protected $guarded = ['id'];

    public function isImage(): bool { return str_starts_with((string) $this->mime, 'image/'); }

    public function case(): BelongsTo { return $this->belongsTo(WelfareCase::class, 'case_id'); }
}