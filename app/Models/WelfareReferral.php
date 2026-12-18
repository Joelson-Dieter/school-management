<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareReferral extends Model
{
    public const STATUSES = ['made' => 'Referral made', 'accepted' => 'Accepted', 'feedback' => 'Feedback received', 'closed' => 'Closed'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['notes' => 'encrypted', 'referred_on' => 'date'];
    }

    public function typeLabel(): string { return config('welfare.agency_types.' . $this->agency_type, ucfirst($this->agency_type)); }

    public function case(): BelongsTo { return $this->belongsTo(WelfareCase::class, 'case_id'); }
}