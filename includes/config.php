<?php
declare(strict_types=1);

return [
    // 0 basta local ra ug 1 for deploy or production! swipe right to change the database mode
    'database_mode' => (int)(getenv('DATABASE_MODE') !== false ? getenv('DATABASE_MODE') : 1), // this one

    'database' => [
        0 => [
            'host' => getenv('LOCAL_DB_HOST') ?: '127.0.0.1',
            'name' => getenv('LOCAL_DB_NAME') ?: 'techbuzz',
            'user' => getenv('LOCAL_DB_USER') ?: 'root',
            'pass' => getenv('LOCAL_DB_PASS') ?: '',
        ],
        1 => [
            'host' => getenv('PRODUCTION_DB_HOST') ?: 'sql107.infinityfree.com',
            'name' => getenv('PRODUCTION_DB_NAME') ?: 'if0_43807414_techbuzz',
            'user' => getenv('PRODUCTION_DB_USER') ?: 'if0_43807414',
            'pass' => getenv('PRODUCTION_DB_PASS') ?: 'QhrdC5867QRXEmK',
        ],
    ],
    'google_maps_api_key' => getenv('GOOGLE_MAPS_API_KEY') ?: 'AIzaSyBhAtBVtxo2N6E6Rf3euDu6e8Nmn19XPfo',
    'csrf_secret' => getenv('CSRF_SECRET') ?: 'techbuzz-2026-secret',
];
