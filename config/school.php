<?php

return [

    // Generated admission numbers look like ADM-2026-041
    'admission_prefix' => env('ADMISSION_PREFIX', 'ADM'),
    'admission_digits' => (int) env('ADMISSION_DIGITS', 3),
];