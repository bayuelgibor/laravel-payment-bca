<?php

return [
    'hostname' => env('BCA_HOSTNAME', 'api.bca-ecollection.com'),
    'hostname_staging' => env('BCA_HOSTNAME_STAGING', 'apibeta.bca-ecollection.com'),
    'port' => (int) env('BCA_PORT', 443),
    'origin' => env('BCA_ORIGIN', 'your-origin'),
    'client_id' => env('BCA_CLIENT_ID', '320'),
    'timeout' => (int) env('BCA_TIMEOUT', 15),
    'verify_ssl' => (bool) env('BCA_VERIFY_SSL', true),

    'routes' => [
        'prefix' => env('BCA_ROUTE_PREFIX', ''),
        'middleware' => ['api'],
    ],

    // Konfigurasi SNAP (dipakai channel qris)
    'snap' => [
        'base_url' => env('BCA_SNAP_BASE_URL', 'https://merchant-api.qris-bca.com/apisnap'),
        'base_url_staging' => env('BCA_SNAP_BASE_URL_STAGING', 'https://qris-merchant-api.spesandbox.com/apisnap'),

        'version' => env('BCA_SNAP_VERSION', 'v1.0'),

        // kredensial SNAP
        'client_id' => env('BCA_SNAP_CLIENT_ID', env('BCA_CLIENT_ID')),
        'client_key' => env('BCA_SNAP_CLIENT_KEY', env('BCA_CLIENT_ID')),
        'client_secret' => env('BCA_SNAP_CLIENT_SECRET', ''),
        'partner_id' => env('BCA_SNAP_PARTNER_ID', ''),

        'private_key_path' => env('BCA_SNAP_PRIVATE_KEY_PATH', storage_path('app/bca/snap_private_key.pem')),
        'public_key_path' => env('BCA_SNAP_PUBLIC_KEY_PATH', storage_path('app/bca/snap_public_key.pem')),

        'signature_type' => (int) env('BCA_SNAP_SIGNATURE_TYPE', 1),

        'timeout' => (int) env('BCA_SNAP_TIMEOUT', env('BCA_TIMEOUT', 15)),
        'verify_ssl' => (bool) env('BCA_SNAP_VERIFY_SSL', env('BCA_VERIFY_SSL', true)),
    ],

    'qris' => [
        'merchant_id' => env('BCA_QRIS_MERCHANT_ID', ''),
        'terminal_id' => env('BCA_QRIS_TERMINAL_ID', ''),
        'path_access_token'  => env('BCA_QRIS_PATH_ACCESS_TOKEN', '/access-token/b2b'),
        'path_generate_qr'   => env('BCA_QRIS_PATH_GENERATE_QR', '/v1.0/debit/payment-qr/qr-mpm'),
        'path_query_payment' => env('BCA_QRIS_PATH_QUERY_PAYMENT', '/v1.0/debit/payment-qr/qr-mpm/status'),
    ],

    'schedule' => [
        'enabled' => env('BCA_SCHEDULE_ENABLED', false),
        'cron' => env('BCA_SCHEDULE_CRON', '*/5 * * * *'),
    ]
];
