<?php

return [

    // Generated admission numbers look like ADM-2026-041
    'admission_prefix' => env('ADMISSION_PREFIX', 'ADM'),
    'admission_digits' => (int) env('ADMISSION_DIGITS', 3),

    // true: parents can open a term's report card only after it is published
    'report_publishing' => (bool) env('REPORT_PUBLISHING', true),

    // Terms before this one stay open to parents without being published.
    // Write it as year-term, for example 2026-3. Leave empty to gate every term.
    'report_open_before' => env('REPORT_OPEN_BEFORE'),
];