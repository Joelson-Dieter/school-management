<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePayItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'float'];
    }

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function item(): BelongsTo { return $this->belongsTo(PayItem::class, 'pay_item_id'); }
}