<?php

return [

    // Printed on payslips and statutory schedules
    'employer_name'  => env('PAYROLL_EMPLOYER_NAME', env('NOTIFY_SCHOOL_NAME', env('APP_NAME', 'School'))),
    'employer_pin'   => env('PAYROLL_EMPLOYER_PIN'),     // the school's KRA PIN
    'nssf_employer'  => env('PAYROLL_NSSF_NO'),
    'sha_employer'   => env('PAYROLL_SHA_NO'),
];