<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['taxable' => 'boolean', 'active' => 'boolean'];
    }

        public function links()
    {
        return $this->hasMany(EmployeePayItem::class, 'pay_item_id');
    }
}