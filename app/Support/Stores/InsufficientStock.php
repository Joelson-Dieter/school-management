<?php

namespace App\Support\Stores;

use App\Models\StockItem;
use RuntimeException;

class InsufficientStock extends RuntimeException
{
    public function __construct(public StockItem $item, public float $needed, public float $available)
    {
        parent::__construct("Not enough {$item->name}: needs {$item->fmt($needed)}, only {$item->fmt($available)} in stock.");
    }
}