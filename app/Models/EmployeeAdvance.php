<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAdvance extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'amount' => 'float', 'installment' => 'float', 'balance' => 'float'];
    }

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function expense(): BelongsTo { return $this->belongsTo(Expense::class); }
}