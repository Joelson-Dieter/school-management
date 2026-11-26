<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvidenceFile extends Model
{
    protected $guarded = ['id'];

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(EvidenceItem::class, 'evidence_item_id');
    }
}