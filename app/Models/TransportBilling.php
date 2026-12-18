<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportBilling extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'float'];
    }

    public function enrolment(): BelongsTo { return $this->belongsTo(TransportEnrolment::class, 'enrolment_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}