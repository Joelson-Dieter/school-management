<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseFile extends Model
{
    protected $guarded = ['id'];

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }
}