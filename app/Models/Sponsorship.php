<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sponsorship extends Model
{
    public const STATUSES = [
        'proposed'  => ['Proposed', 'sm-badge-transferred'],
        'active'    => ['Active', 'sm-badge-graduated'],
        'suspended' => ['Suspended', 'sm-badge-active'],
        'ended'     => ['Ended', 'sm-badge-suspended'],
        'declined'  => ['Declined', 'sm-badge-suspended'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'selection_note' => 'encrypted',
            'approved_at' => 'datetime',
            'ended_on' => 'date',
            'consent_on' => 'date',
            'consent_given' => 'boolean',
            'share_progress' => 'boolean',
            'amount_per_term' => 'float',
        ];
    }

    /**
     * Get the display information for the sponsorship status.
     */
    public function statusMeta(): array
    {
        return self::STATUSES[$this->status]
            ?? [ucfirst($this->status ?? 'Unknown'), 'sm-badge-suspended'];
    }

    /**
     * Get a readable list of sponsorship coverage items.
     *
     * Example:
     * fees,feeding,uniform
     *
     * Returns:
     * ['Fees', 'Feeding', 'Uniform']
     */
    public function coversList(): array
    {
        if (empty($this->covers)) {
            return [];
        }

        return collect(explode(',', $this->covers))
            ->map(fn ($cover) => ucfirst(trim($cover)))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Get the learner's privacy-protected display name.
     */
    public function alias(): string
    {
        $student = $this->student;

        if (!$student) {
            return 'S-' . str_pad(
                (string) $this->id,
                4,
                '0',
                STR_PAD_LEFT
            );
        }

        return match ($this->identity) {
            'first_name' => $student->first_name ?? 'Student',

            'initials' => strtoupper(
                mb_substr((string) $student->first_name, 0, 1)
                . mb_substr((string) $student->last_name, 0, 1)
            ),

            default => 'S-' . str_pad(
                (string) $this->id,
                4,
                '0',
                STR_PAD_LEFT
            ),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function programme(): BelongsTo
    {
        return $this->belongsTo(
            SponsorshipProgramme::class,
            'programme_id'
        );
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function terms(): HasMany
    {
        return $this->hasMany(SponsorshipTerm::class)
            ->orderByDesc('year')
            ->orderByDesc('term');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(SponsorshipUpdate::class)
            ->orderByDesc('year')
            ->orderByDesc('term');
    }
}
