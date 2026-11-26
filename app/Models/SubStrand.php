<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubStrand extends Model
{
    protected $fillable = [
        'strand_id', 'code', 'name', 'suggested_lessons',
        'learning_outcomes', 'key_inquiry_questions', 'learning_experiences', 'sort_order',
    ];

    public function strand(): BelongsTo
    {
        return $this->belongsTo(Strand::class);
    }
}