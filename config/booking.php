<?php

return [
    'booking_expiry_minutes' => (int) env('BOOKING_EXPIRY_MINUTES', 30),
    'availability_days_ahead' => (int) env('BOOKING_AVAILABILITY_DAYS_AHEAD', 60),
    'ips' => [
        'recipient_name' => env('IPS_RECIPIENT_NAME', 'Servio DOO'),
        'recipient_account' => env('IPS_RECIPIENT_ACCOUNT', '840000000000000000'),
        'payment_code' => env('IPS_PAYMENT_CODE', '289'),
        'currency' => env('IPS_CURRENCY', 'RSD'),
        'purpose_prefix' => env('IPS_PURPOSE_PREFIX', 'Rezervacija usluge'),
        'validation' => [
            'enabled' => filter_var(env('IPS_VALIDATION_ENABLED', true), FILTER_VALIDATE_BOOL),
            'endpoint' => env('IPS_VALIDATION_ENDPOINT', 'https://nbs.rs/QRcode/api/qr/v1/validate?lang=sr_RS_Latn'),
            'timeout_seconds' => (int) env('IPS_VALIDATION_TIMEOUT_SECONDS', 10),
            'verify_ssl' => filter_var(env('IPS_VALIDATION_VERIFY_SSL', true), FILTER_VALIDATE_BOOL),
            'ca_bundle_path' => env('IPS_VALIDATION_CA_BUNDLE_PATH'),
        ],
    ],
];
