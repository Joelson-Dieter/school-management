<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MpesaCallbackLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['type', 'ip', 'outcome', 'detail', 'trans_id', 'payload'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}