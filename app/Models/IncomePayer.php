<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncomePayer extends Model
{
    public const TYPES = [
        'government'   => 'Government body',
        'organisation' => 'Organisation or NGO',
        'company'      => 'Company',
        'church'       => 'Church or community group',
        'individual'   => 'Individual',
        'other'        => 'Other',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'is_donor' => 'boolean', 'updates_consent' => 'boolean', 'donor_since' => 'date'];
    }

    public function isAnonymous(): bool
    {
        return $this->recognition === 'anonymous';
    }

    public function incomes(): HasMany { return $this->hasMany(Income::class); }
    public function pledges(): HasMany { return $this->hasMany(Pledge::class); }
    public function communications(): HasMany { return $this->hasMany(DonorCommunication::class); }
    public function programmes(): HasMany { return $this->hasMany(SponsorshipProgramme::class); }
    public function manager(): BelongsTo { return $this->belongsTo(User::class, 'manager_id'); }
}