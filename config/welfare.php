<?php

return [

    'categories' => [
        'emotional'    => 'Emotional wellbeing and counselling',
        'behaviour'    => 'Behaviour',
        'bullying'     => 'Bullying',
        'health'       => 'Health and medical',
        'attendance'   => 'Attendance and absence',
        'family'       => 'Family and home circumstances',
        'bereavement'  => 'Bereavement and loss',
        'learning'     => 'Learning and special needs',
        'hardship'     => 'Financial hardship',
        'substance'    => 'Substance use',
        'safeguarding' => 'Safeguarding and child protection',
        'other'        => 'Other',
    ],

    // The least confidential level a case of this kind may have. Anything not listed is "standard".
    'levels' => [
        'safeguarding' => 'safeguarding',
        'emotional'    => 'restricted',
        'family'       => 'restricted',
        'bereavement'  => 'restricted',
        'bullying'     => 'restricted',
        'substance'    => 'restricted',
    ],

    // Days until the first review, by priority
    'review_days' => ['low' => 60, 'medium' => 30, 'high' => 14, 'critical' => 7],

    // A concern not looked at within this many hours is reported to the safeguarding lead
    'triage_hours' => 48,

    // Unexcused absences in 30 days before a learner appears on the attendance watchlist
    'absence_threshold' => 4,

    // Shown on the learner page and to staff. Check these are still current before relying on them.
    'helplines' => [
        ['name' => 'Childline Kenya', 'number' => '116', 'note' => 'Free, 24 hours. For children, and for anyone reporting abuse. WhatsApp 0722 116 116.'],
        ['name' => 'Gender violence helpline', 'number' => '1195', 'note' => 'National helpline for gender-based violence.'],
    ],

    'agency_types' => [
        'children_officer' => "Children's Officer (Children's Services)",
        'police'           => 'Police or gender violence recovery unit',
        'hospital'         => 'Hospital or clinic',
        'mental_health'    => 'Mental health service',
        'assessment'       => 'Educational assessment centre (special needs)',
        'social_services'  => 'Social services or NGO',
        'other'            => 'Other',
    ],

    'entry_types' => [
        'note' => 'Note', 'counselling' => 'Counselling session', 'meeting' => 'Meeting', 'parent_contact' => 'Contact with parent or guardian',
        'home_visit' => 'Home visit', 'call' => 'Phone call', 'agency_contact' => 'Contact with an outside agency', 'incident' => 'Incident', 'review' => 'Review',
    ],

    'outcomes' => [
        'resolved'          => 'Resolved',
        'support_in_place'  => 'Support is in place, no further school action',
        'referred_out'      => 'Referred to another agency, which now leads',
        'learner_left'      => 'The learner left the school',
        'no_concern'        => 'No concern was found',
        'entered_in_error'  => 'Entered in error',
    ],

    'max_files'   => 6,
    'max_file_mb' => 5,
];