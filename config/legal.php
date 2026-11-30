<?php

return [
    'operator_name' => env('LEGAL_OPERATOR_NAME', 'Ksenia Homes'),
    'operator_inn' => env('LEGAL_OPERATOR_INN', ''),
    'operator_address' => env('LEGAL_OPERATOR_ADDRESS', ''),
    'operator_email' => env('LEGAL_OPERATOR_EMAIL', env('MAIL_FROM_ADDRESS', 'hello@example.com')),
    'operator_phone' => env('LEGAL_OPERATOR_PHONE', ''),
    'privacy_version' => env('LEGAL_PRIVACY_VERSION', '1.0'),
    'cookies_version' => env('LEGAL_COOKIES_VERSION', '1.0'),
    'effective_date' => env('LEGAL_EFFECTIVE_DATE', '2026-12-01'),
];
