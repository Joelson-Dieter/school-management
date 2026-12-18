<?php

return [

    'conditions' => [
        'new' => ['New', 'sm-badge-graduated'], 'good' => ['Good', 'sm-badge-graduated'], 'fair' => ['Fair', 'sm-badge-transferred'],
        'poor' => ['Poor', 'sm-badge-active'], 'broken' => ['Broken', 'sm-badge-active'],
    ],

    'statuses' => ['in_use' => 'In use', 'in_store' => 'In store', 'under_repair' => 'Under repair', 'disposal_requested' => 'Disposal requested', 'disposed' => 'Disposed'],

    'funding' => ['purchased' => 'Bought by the school', 'donated' => 'Donated', 'transferred' => 'Transferred in', 'other' => 'Other'],

    'disposal_reasons' => ['sold' => 'Sold', 'donated' => 'Given away', 'scrapped' => 'Scrapped (beyond repair)', 'stolen' => 'Stolen', 'lost' => 'Lost', 'transferred' => 'Transferred out', 'other' => 'Other'],

    'location_kinds' => ['classroom' => 'Classroom', 'office' => 'Office', 'lab' => 'Laboratory', 'store' => 'Store', 'kitchen' => 'Kitchen', 'hall' => 'Hall',
        'library' => 'Library', 'outdoor' => 'Outdoor', 'hostel' => 'Dormitory', 'other' => 'Other'],

    'priorities' => ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'],

    'job_statuses' => [
        'reported' => ['Reported', 'sm-badge-active'], 'assigned' => ['Assigned', 'sm-badge-transferred'], 'in_progress' => ['In progress', 'sm-badge-transferred'],
        'waiting' => ['Waiting for parts', 'sm-badge-suspended'], 'done' => ['Done', 'sm-badge-graduated'], 'cancelled' => ['Cancelled', 'sm-badge-suspended'],
    ],

    'warranty_warn_days' => 60,     // warn when a warranty ends within this many days
    'verify_months'      => 12,     // flag a room not verified for this long
    'capital_min'        => 5000,   // capital expenses of at least this amount are suggested for registering
    'max_files'          => 6,
    'max_file_mb'        => 5,
];