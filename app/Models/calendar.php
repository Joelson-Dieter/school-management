<?php

return [

    // The school week, as ISO weekdays: 1 Monday to 7 Sunday. Use '123456' if Saturday is a normal school day.
    'school_days' => env('SCHOOL_DAYS', '12345'),

    // [label, colour]
    'categories' => [
        'event'     => ['Event', '#2f6f9f'],
        'sports'    => ['Sports or games', '#2e7d32'],
        'exam'      => ['Exam or assessment', '#7b3fa0'],
        'meeting'   => ['Meeting', '#c77700'],
        'trip'      => ['School trip', '#00838f'],
        'holiday'   => ['Holiday or break', '#b3261e'],
        'closure'   => ['Closure', '#8e0000'],
        'training'  => ['Staff day', '#6d4c41'],
        'half_day'  => ['Half day', '#1565c0'],
        'extra_day' => ['Extra school day', '#455a64'],
    ],

    'audiences' => ['all' => 'Everyone', 'staff' => 'Staff only', 'parents' => 'Parents', 'class' => 'One grade'],

    // How attendance treats a day with no school: block creating it, or allow it
    'attendance' => 'block',

    'settings' => ['attendance' => 'block'],
];