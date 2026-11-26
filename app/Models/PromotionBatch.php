<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromotionBatch extends Model
{
    protected $fillable = [
        'year', 'status', 'promoted', 'repeated', 'graduated', 'leavers', 'held', 'invoices',
        'carried', 'left_owing', 'options', 'created_by', 'undone_at', 'undone_by', 'undo_note',
    ];

    protected function casts(): array
    {
        return [
            'options'    => 'array',
            'carried'    => 'decimal:2',
            'left_owing' => 'decimal:2',
            'undone_at'  => 'datetime',
        ];
    }

    public function canUndo(): bool
    {
        return $this->status === 'applied';
    }

    public function moved(): int
    {
        return $this->promoted + $this->repeated + $this->graduated + $this->leavers;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(StudentPromotion::class, 'batch_id');
    }
}