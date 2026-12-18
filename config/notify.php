<?php

return [

    // Printed in every message
    'school_name' => env('NOTIFY_SCHOOL_NAME', env('APP_NAME', 'School')),

    // true: announcements from class teachers wait for the headteacher's approval.
    // false: class teachers send directly. Administrators and the headteacher always send directly.
    'announcement_approval' => (bool) env('ANNOUNCEMENT_APPROVAL', true),    

    // log: write messages to the database and log file only (no real SMS)
    // africastalking: send through Africa's Talking
    'sms_driver' => env('SMS_DRIVER', 'log'),

    'africastalking' => [
        'username' => env('AT_USERNAME'),
        'api_key'  => env('AT_API_KEY'),
        // Optional alphanumeric sender ID (must be approved by the gateway)
        'from'     => env('AT_SENDER_ID'),
        // Sandbox: https://api.sandbox.africastalking.com   Live: https://api.africastalking.com
        'base_url' => env('AT_BASE_URL', 'https://api.africastalking.com'),
    ],
    // Optional: what one SMS part costs (KES). Used only for the estimate on announcement previews.
    'sms_cost' => env('NOTIFY_SMS_COST'),
    // A long random secret in the delivery report address
    'callback_token' => env('SMS_CALLBACK_TOKEN'),
];