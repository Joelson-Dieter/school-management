<?php

return [

    // Warn about food that expires within this many days
    'expiry_warn_days' => 14,

    // Extra allowed on top of the menu when forecasting what to buy, in percent
    'servings_buffer' => 5,

    // The fee item that charges for meals. Leave empty to find one named "feeding" or "lunch".
    'feeding_fee_item' => env('FEEDING_FEE_ITEM'),

    'units' => ['kg', 'g', 'litre', 'ml', 'bag', 'packet', 'piece', 'tin', 'bottle', 'crate', 'bunch', 'carton', 'box', 'roll', 'ream', 'set', 'cylinder'],
];