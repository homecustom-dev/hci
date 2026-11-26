<?php

return [
    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
    ],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        // Management Frontend
        'http://localhost:5173',
        'http://127.0.0.1:5173',

        // Production Frontend
        'http://localhost:5174',
        'http://127.0.0.1:5174',

        // Network Frontend
        'http://192.168.1.9:5173',
        'http://192.168.1.9:5174',

        // Ionic development
        'http://localhost:8100',
        'http://192.168.1.9:8100',

        // Capacitor Android dan iOS
        'https://localhost',
        'http://localhost',
        'capacitor://localhost',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];