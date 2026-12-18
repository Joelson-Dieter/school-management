<?php

return [

    // An expense above this amount (KES) waits for the headteacher or an administrator,
    // unless one of them records it.
    'approval_over' => (float) env('EXPENSE_APPROVAL_OVER', 20000),

    // An approved requisition covers the purchase if the real cost is no more than this many percent above the estimate
    'requisition_tolerance' => 10,

    // Warn when a category has used this share of its term budget
    'budget_warn' => 90,

    'max_files'   => 6,
    'max_file_mb' => 5,
];