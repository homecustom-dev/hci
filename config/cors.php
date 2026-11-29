<?php

return [
    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
    ],

    'allowed_methods' => ['*'],

'allowed_origins' => [
    // Management Frontend - Local
    'http://localhost:5173',
    'http://127.0.0.1:5173',

    // Production Frontend - Local
    'http://localhost:5174',
    'http://127.0.0.1:5174',

    // VPS Management / Production
    'http://103.55.36.204',

    // Network Frontend
    'http://192.168.1.9:5173',
    'http://192.168.1.9:5174',
],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];