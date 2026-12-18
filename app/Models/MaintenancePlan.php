<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenancePlan extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['last_done_on' => 'date', 'next_due_on' => 'date', 'active' => 'boolean', 'est_cost' => 'float'];
    }

    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function location(): BelongsTo { return $this->belongsTo(AssetLocation::class, 'location_id'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
}