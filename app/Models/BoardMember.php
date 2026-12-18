<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardMember extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['term_start' => 'date', 'term_end' => 'date', 'active' => 'boolean', 'invited_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    /** Access holds while the person is active, their term has begun, and it has not ended */
    public function isCurrent(): bool
    {
        return $this->active && $this->term_start->lte(today()) && ($this->term_end === null || $this->term_end->gte(today()));
    }

    public function statusLabel(): array
    {
        if (! $this->active) {
            return ['Ended', 'sm-badge-suspended'];
        }

        if ($this->term_start->gt(today())) {
            return ['Starts ' . $this->term_start->format('d M Y'), 'sm-badge-transferred'];
        }

        if ($this->term_end && $this->term_end->lt(today())) {
            return ['Term ended', 'sm-badge-suspended'];
        }

        return ['Current', 'sm-badge-graduated'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}