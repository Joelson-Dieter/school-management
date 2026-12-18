<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportDocument extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'expires_on' => 'date'];
    }

    public function isImage(): bool { return str_starts_with((string) $this->mime, 'image/'); }

    public function vehicle(): BelongsTo { return $this->belongsTo(TransportVehicle::class, 'vehicle_id'); }
    public function staff(): BelongsTo { return $this->belongsTo(TransportStaff::class, 'staff_id'); }
}