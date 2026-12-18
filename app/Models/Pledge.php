<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pledge extends Model
{
    public const FREQUENCIES = ['once' => 'One payment', 'monthly' => 'Every month', 'termly' => 'Every term', 'yearly' => 'Every year'];

    public const STATUSES = ['active' => ['Active', 'sm-badge-transferred'], 'fulfilled' => ['Fulfilled', 'sm-badge-graduated'], 'cancelled' => ['Cancelled', 'sm-badge-suspended']];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['first_due' => 'date', 'restricted' => 'boolean', 'total' => 'float'];
    }

    public function statusMeta(): array { return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended']; }

    public function payer(): BelongsTo { return $this->belongsTo(IncomePayer::class, 'income_payer_id'); }
    public function campaign(): BelongsTo { return $this->belongsTo(DonorCampaign::class, 'campaign_id'); }
    public function source(): BelongsTo { return $this->belongsTo(IncomeSource::class, 'income_source_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function incomes(): HasMany { return $this->hasMany(Income::class)->orderBy('instalment_no'); }
}