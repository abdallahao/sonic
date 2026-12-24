<?php

return [
    'minimum_version' => env('MOBILE_MINIMUM_VERSION'),
    'sandbox' => (bool) env('PAYMENT_SANDBOX', env('APP_ENV') === 'testing'),
    'dispatch' => ['wave_size' => (int) env('DISPATCH_WAVE_SIZE', 3), 'seconds' => (int) env('DISPATCH_OFFER_SECONDS', 45), 'fresh_minutes' => 5],
    'pending_minutes' => (int) env('ORDER_PENDING_MINUTES', 30),
    'business_timezone' => env('APP_TIMEZONE', 'UTC'),
    'local' => [
        'currency' => 'ILS',
        'default_delivery_cents' => (int) env('DELIVERY_BASE_CENTS', 1000),
        'per_km_cents' => (int) env('DELIVERY_PER_KM_CENTS', 0),
        'minimum_cents' => (int) env('MINIMUM_ORDER_CENTS', 0),
    ],
];
