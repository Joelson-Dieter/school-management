<?php

return [

    // The school logo: a PNG or JPG, as a path inside public/ (for example images/logo.png) or a full path
    'logo' => env('STATEMENT_LOGO', 'images/logo.png'),

    // The brand colour used for headings and table headers
    'colour' => env('STATEMENT_COLOUR', '#043f77'),

    'tagline'  => env('STATEMENT_TAGLINE'),
    'address'  => env('STATEMENT_ADDRESS'),
    'contacts' => env('STATEMENT_CONTACTS'),      // for example: Tel 0700 000 000 | accounts@school.example

    // Who the statement is for, printed on the cover
    'audience' => env('STATEMENT_AUDIENCE', 'the Board of Management and the Parents Association'),

    'footer' => env('STATEMENT_FOOTER', 'Prepared from the school management system. Unaudited management statement.'),

    // The three signature lines at the end
    'signatories' => ['Bursar', 'Headteacher', 'Chairperson'],
];