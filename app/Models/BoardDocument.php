<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BoardDocument extends Model
{
    public const STATUSES = ['published' => ['Published', 'sm-badge-graduated'], 'withdrawn' => ['Withdrawn', 'sm-badge-suspended'], 'superseded' => ['Replaced by a newer one', 'sm-badge-transferred']];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'withdrawn_at' => 'datetime', 'meeting_date' => 'date'];
    }

    public function statusMeta(): array { return self::STATUSES[$this->status] ?? [ucfirst($this->status), 'sm-badge-suspended']; }
    public function categoryLabel(): string { return config('board.categories.' . $this->category, ucfirst($this->category)); }

    public function periodLabel(): string
    {
        return $this->term ? "Term {$this->term}, {$this->year}" : ($this->meeting_date?->format('d M Y') ?? ($this->year ?: ''));
    }

    public function statement(): BelongsTo { return $this->belongsTo(FinancialStatement::class, 'financial_statement_id'); }
    public function publisher(): BelongsTo { return $this->belongsTo(User::class, 'published_by'); }
    public function downloads(): HasMany { return $this->hasMany(BoardDownload::class); }
}