<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockConsumption extends Model
{
    public $timestamps = false;

    protected $table = 'stock_consumptions';

    protected $fillable = [
        'movement_id',
        'batch_id',
        'qty',
        'unit_cost',
    ];

    protected function casts(): array
    {
        return [
            'movement_id' => 'integer',
            'batch_id' => 'integer',
            'qty' => 'decimal:3',
            'unit_cost' => 'decimal:4',
        ];
    }

    public function movement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'movement_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'batch_id');
    }
}
