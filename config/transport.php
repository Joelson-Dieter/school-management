<?php

return [

    // [label, required]. NTSA's school transport rules cover these. Confirm the current rules with NTSA and your insurer.
    'vehicle_docs' => [
        'insurance'      => ['Insurance cover', true],
        'inspection'     => ['NTSA inspection certificate', true],
        'rsl'            => ['Road Service Licence', true],
        'speed_governor' => ['Speed limiter certificate', true],
        'other'          => ['Other document', false],
    ],

    'staff_docs' => [
        'licence'      => ['Driving licence', true],
        'psv'          => ['PSV badge', true],
        'good_conduct' => ['Certificate of good conduct', true],
        'medical'      => ['Medical fitness certificate', true],
        'first_aid'    => ['First aid training', false],
        'other'        => ['Other document', false],
    ],

    'alert_days' => 30,

    // The daily vehicle check: [what to look at, critical?]. A failed critical item blocks the vehicle.
    'checklist' => [
        'tyres'      => ['Tyres: condition and pressure', true],
        'brakes'     => ['Brakes work properly', true],
        'seatbelts'  => ['Every seat belt works', true],
        'governor'   => ['Speed limiter is working', true],
        'exit'       => ['Doors and emergency exit open', true],
        'warning'    => ['No warning lights or leaks', true],
        'lights'     => ['Lights and indicators', false],
        'windscreen' => ['Windscreen, wipers and mirrors', false],
        'firstaid'   => ['First aid kit is on board', false],
        'extinguisher' => ['Fire extinguisher is on board', false],
        'fuel'       => ['Enough fuel for the trip', false],
        'clean'      => ['Clean, with no loose items', false],
    ],

    'incident_types' => ['breakdown' => 'Breakdown', 'accident' => 'Accident', 'medical' => 'Medical', 'behaviour' => 'Behaviour', 'defect' => 'Vehicle defect', 'near_miss' => 'Near miss', 'delay' => 'Delay', 'other' => 'Other'],
    'severity' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'],
    'fuels' => ['diesel' => 'Diesel', 'petrol' => 'Petrol', 'other' => 'Other'],

    // Starting values for the settings page
    'settings' => [
        'block_expired'      => 1,   // no trip starts with an expired required document
        'block_missing'      => 0,   // ... or with a required document that is not recorded yet
        'require_check'      => 1,   // the daily vehicle check must be done before a trip starts
        'notify_boarded'     => 0,
        'notify_dropped'     => 1,
        'notify_delay'       => 1,
        'notify_cancelled'   => 1,
        'notify_decision'    => 1,
        'delay_minutes'      => 10,  // tell parents only when a delay is at least this long
        'share_driver_phone' => 1,
        'accept_applications' => 1,
        'fee_item_id'        => '',
        'contact_phone'      => '',
    ],
];