<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SponsorshipTerm extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['applied_on' => 'date', 'due' => 'float', 'applied' => 'float'];
    }

    public function outstanding(): float { return max(0, round($this->due - $this->applied, 2)); }

    public function sponsorship(): BelongsTo { return $this->belongsTo(Sponsorship::class); }
}