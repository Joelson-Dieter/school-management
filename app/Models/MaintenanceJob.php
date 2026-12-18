<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceJob extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reported_on' => 'date', 'due_on' => 'date', 'started_on' => 'date', 'completed_on' => 'date', 'est_cost' => 'float', 'actual_cost' => 'float'];
    }

    public function statusMeta(): array { return config('assets.job_statuses.' . $this->status, [ucfirst($this->status), 'sm-badge-suspended']); }
    public function isOpen(): bool { return ! in_array($this->status, ['done', 'cancelled'], true); }
    public function isOverdue(): bool { return $this->isOpen() && $this->due_on && $this->due_on->lt(today()); }

    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function location(): BelongsTo { return $this->belongsTo(AssetLocation::class, 'location_id'); }
    public function plan(): BelongsTo { return $this->belongsTo(MaintenancePlan::class, 'plan_id'); }
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reported_by'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function expense(): BelongsTo { return $this->belongsTo(Expense::class); }
    public function files(): HasMany { return $this->hasMany(AssetFile::class, 'job_id'); }
}