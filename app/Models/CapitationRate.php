<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapitationRate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:2'];
    }
}