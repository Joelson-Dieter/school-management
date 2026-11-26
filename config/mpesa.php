<?php

return [

    // Master switch
    'enabled' => (bool) env('MPESA_ENABLED', false),

    // sandbox or production
    'env' => env('MPESA_ENV', 'sandbox'),

    'consumer_key'    => env('MPESA_CONSUMER_KEY'),
    'consumer_secret' => env('MPESA_CONSUMER_SECRET'),

    // Your Paybill number
    'shortcode' => env('MPESA_SHORTCODE'),

    // What Safaricom does if your validation address cannot be reached: Completed or Cancelled
    'response_type' => env('MPESA_RESPONSE_TYPE', 'Completed'),

    // Reject payments with an unknown account number (needs external validation enabled by Safaricom)
    'validate' => (bool) env('MPESA_VALIDATE', false),

    // A long random secret that forms part of the callback address
    'callback_token' => env('MPESA_CALLBACK_TOKEN'),

    // Optional: the public address Safaricom should call (for example a tunnel while testing locally)
    'callback_base' => env('MPESA_CALLBACK_BASE'),

    // Optional: only accept callbacks from these IP addresses (comma separated)
    'allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('MPESA_ALLOWED_IPS', ''))))),

    // "Pay now" prompts sent to a parent's phone (M-Pesa Express / STK Push)
    'stk_enabled'   => (bool) env('MPESA_STK_ENABLED', false),
    'passkey'       => env('MPESA_PASSKEY'),
    // The sandbox uses a different shortcode for STK Push. Leave empty in production.
    'stk_shortcode' => env('MPESA_STK_SHORTCODE'),
    // Smallest amount a parent may pay in one prompt (KES)
    'stk_min'       => (int) env('MPESA_STK_MIN', 10),

    'urls' => [
        'sandbox'    => 'https://sandbox.safaricom.co.ke',
        'production' => 'https://api.safaricom.co.ke',
    ],
];