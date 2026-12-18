<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DonorCampaign extends Model
{
    public const STATUSES = ['planned' => ['Planned', 'sm-badge-suspended'], 'active' => ['Active', 'sm-badge-graduated'], 'closed' => ['Closed', 'sm-badge-transferred']];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'goal' => 'float'];
    }

    public function statusMeta(): array { return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended']; }

    public function incomes(): HasMany { return $this->hasMany(Income::class, 'campaign_id'); }
    public function pledges(): HasMany { return $this->hasMany(Pledge::class, 'campaign_id'); }
}