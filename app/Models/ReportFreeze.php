<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportFreeze extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['frozen_at' => 'datetime', 'data_through' => 'date', 'last_changed_at' => 'datetime', 'last_verified_at' => 'datetime', 'lifted_at' => 'datetime', 'integrity_ok' => 'boolean'];
    }

    public function isActive(): bool { return $this->lifted_at === null; }

    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function freezer(): BelongsTo { return $this->belongsTo(User::class, 'frozen_by'); }
    public function students(): HasMany { return $this->hasMany(ReportFreezeStudent::class); }
    public function overrides(): HasMany { return $this->hasMany(ReportOverride::class)->latest('id'); }
    public function changes(): HasMany { return $this->hasMany(ReportFreezeChange::class)->latest('id'); }
}