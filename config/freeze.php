<?php

return [

    // The switch for the whole freeze. Leave on. Turn off only to load demo data or in an emergency.
    'enforce' => env('REPORT_FREEZE', true),

    // Freeze a grade's term automatically when its report cards are published
    'auto_on_publish' => env('REPORT_FREEZE_ON_PUBLISH', true),

    // How long a correction window may stay open
    'default_days' => 3,
    'max_days'     => 14,

    // Show "Corrected on ... (revision 2)" on the report card
    'show_revision' => true,
];