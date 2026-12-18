<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonorCommunication extends Model
{
    public const TYPES = ['call' => 'Phone call', 'email' => 'Email', 'sms' => 'SMS', 'meeting' => 'Meeting', 'visit' => 'Visit to the school',
        'letter' => 'Letter', 'thanks' => 'Thank you', 'report' => 'Report sent', 'other' => 'Other'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['occurred_on' => 'date', 'follow_up_on' => 'date', 'follow_up_done' => 'boolean'];
    }

    public function typeLabel(): string { return self::TYPES[$this->type] ?? ucfirst($this->type); }

    public function payer(): BelongsTo { return $this->belongsTo(IncomePayer::class, 'income_payer_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}