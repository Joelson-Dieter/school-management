<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SponsorshipUpdate extends Model
{
    protected $guarded = ['id'];

    public function sponsorship(): BelongsTo { return $this->belongsTo(Sponsorship::class); }
    public function writer(): BelongsTo { return $this->belongsTo(User::class, 'written_by'); }
}