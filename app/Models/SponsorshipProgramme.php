<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SponsorshipProgramme extends Model
{
    public const COVERS = ['fees' => 'School fees', 'feeding' => 'Meals', 'uniform' => 'Uniform', 'transport' => 'Transport', 'other' => 'Other'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'amount_per_learner' => 'float'];
    }

    public function coversList(): array { return array_filter(explode(',', (string) $this->covers)); }

    public function coversLabel(): string
    {
        return collect($this->coversList())->map(fn ($c) => self::COVERS[$c] ?? $c)->implode(', ') ?: 'Not set';
    }

    public function sponsor(): BelongsTo { return $this->belongsTo(IncomePayer::class, 'income_payer_id'); }
    public function sponsorships(): HasMany { return $this->hasMany(Sponsorship::class, 'programme_id'); }
}