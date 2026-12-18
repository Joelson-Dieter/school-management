<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportRouteStop extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function route(): BelongsTo { return $this->belongsTo(TransportRoute::class, 'route_id'); }
    public function stop(): BelongsTo { return $this->belongsTo(TransportStop::class, 'stop_id'); }
}