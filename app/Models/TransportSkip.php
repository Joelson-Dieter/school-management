<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransportSkip extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['skip_date' => 'date'];
    }
}