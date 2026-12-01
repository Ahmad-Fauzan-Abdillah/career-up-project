<?php

return [
    'admin' => [
        'name' => env('ADMIN_NAME'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],
    'email_dns_check' => env('CAREERUP_EMAIL_DNS_CHECK', env('APP_ENV') === 'production'),
    'require_email_verification_to_apply' => (bool) env('REQUIRE_EMAIL_VERIFICATION_TO_APPLY', true),
];
