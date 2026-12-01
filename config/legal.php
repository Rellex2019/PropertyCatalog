<?php

$mailFrom = env('MAIL_FROM_ADDRESS', 'ms.thekirz@gmail.com');
$operatorEmail = env('LEGAL_OPERATOR_EMAIL');

if (! is_string($operatorEmail) || $operatorEmail === '' || str_contains($operatorEmail, '${')) {
    $operatorEmail = $mailFrom;
}

return [
    'operator_name' => env('LEGAL_OPERATOR_NAME', 'Ksenia Homes'),
    'operator_inn' => env('LEGAL_OPERATOR_INN', ''),
    'operator_ogrnip' => env('LEGAL_OPERATOR_OGRNIP', ''),
    'operator_address' => env('LEGAL_OPERATOR_ADDRESS', ''),
    'operator_email' => $operatorEmail,
    'operator_phone' => env('LEGAL_OPERATOR_PHONE', ''),
    'privacy_version' => env('LEGAL_PRIVACY_VERSION', '1.0'),
    'cookies_version' => env('LEGAL_COOKIES_VERSION', '1.0'),
    'effective_date' => env('LEGAL_EFFECTIVE_DATE', '2026-12-01'),
];
