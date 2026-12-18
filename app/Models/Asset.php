<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date', 'warranty_until' => 'date', 'condition_checked_on' => 'date', 'verified_on' => 'date', 'disposal_on' => 'date',
            'disposal_requested_at' => 'datetime', 'disposal_approved_at' => 'datetime',
            'unit_cost' => 'float', 'quantity' => 'integer', 'disposal_proceeds' => 'float', 'useful_life_years' => 'float', 'residual_percent' => 'float',
        ];
    }

    public function totalCost(): float { return round($this->quantity * $this->unit_cost, 2); }
    public function conditionMeta(): array { return config('assets.conditions.' . $this->condition_rating, [ucfirst((string) $this->condition_rating), 'sm-badge-suspended']); }
    public function statusLabel(): string { return config('assets.statuses.' . $this->status, ucfirst($this->status)); }
    public function isLive(): bool { return $this->status !== 'disposed'; }
    public function warrantyActive(): bool { return $this->warranty_until && $this->warranty_until->gte(today()); }

    public function category(): BelongsTo { return $this->belongsTo(AssetCategory::class, 'asset_category_id'); }
    public function location(): BelongsTo { return $this->belongsTo(AssetLocation::class, 'location_id'); }
    public function custodian(): BelongsTo { return $this->belongsTo(User::class, 'custodian_id'); }
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function expense(): BelongsTo { return $this->belongsTo(Expense::class); }
    public function income(): BelongsTo { return $this->belongsTo(Income::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'disposal_requested_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'disposal_approved_by'); }
    public function events(): HasMany { return $this->hasMany(AssetEvent::class); }
    public function files(): HasMany { return $this->hasMany(AssetFile::class); }
    public function jobs(): HasMany { return $this->hasMany(MaintenanceJob::class); }
    public function plans(): HasMany { return $this->hasMany(MaintenancePlan::class); }
}