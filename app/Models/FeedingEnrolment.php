<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedingEnrolment extends Model
{
    public const STATUSES = ['paying' => 'Paying', 'free' => 'Free meals', 'sponsored' => 'Sponsored'];

    protected $guarded = ['id'];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}