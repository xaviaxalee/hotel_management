<?php
// app/config/app.php

// This file should NOT contain secrets – only defaults & derived values

return [
    'name'          => env('APP_NAME', 'Hotel Management System'),
    'env'           => env('APP_ENV', 'production'),
    'debug'         => env('APP_DEBUG', false),
    'url'           => env('APP_URL', 'http://localhost'),
    'timezone'      => env('APP_TIMEZONE', 'UTC'),

    // You can add more later: locale, encryption key, etc.
    'charset'       => 'utf-8',
    'date_format'   => 'Y-m-d',
    'datetime_format'=> 'Y-m-d H:i:s',

    // Paths (relative to root)
    'paths' => [
        'views'     => PUBLIC_PATH . '/views',
        'assets'    => PUBLIC_PATH . '/assets',
        'storage'   => APP_ROOT . '/storage',
    ],
];