<?php

return [
    // log: write to storage/logs/mail-*.log. smtp: send. array: keep in memory (tests).
    'driver' => env('MAIL_DRIVER', 'log'),
    'host' => env('MAIL_HOST', ''),
    'port' => (int) env('MAIL_PORT', 587),
    'username' => env('MAIL_USERNAME', ''),
    'password' => env('MAIL_PASSWORD', ''),
    'encryption' => env('MAIL_ENCRYPTION', 'tls'),
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'info@example.org'),
        'name' => env('MAIL_FROM_NAME', 'Ehijie Ebhodaghe Love Support Foundation'),
    ],
];
