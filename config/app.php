<?php

return [
    'name' => env('APP_NAME', 'Ehijie Ebhodaghe Love Support Foundation'),
    'env' => env('APP_ENV', 'production'),
    'debug' => env('APP_DEBUG', false),
    'url' => rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'),
    'timezone' => env('APP_TIMEZONE', 'Africa/Lagos'),
    'locale' => 'en-NG',
    'admin_path' => trim((string) env('ADMIN_PATH', 'manage'), '/'),
    'key' => (string) env('APP_KEY', ''),

    // Cloudflare Turnstile. Off while the keys are empty.
    'turnstile' => [
        'site_key' => (string) env('TURNSTILE_SITE_KEY', ''),
        'secret_key' => (string) env('TURNSTILE_SECRET_KEY', ''),
    ],

    'session' => [
        'name' => env('SESSION_NAME', 'efsession'),
        'lifetime' => (int) env('SESSION_LIFETIME', 120),
    ],

    // The six header links. Get involved is the header button.
    'navigation' => [
        ['label' => 'About', 'path' => '/about'],
        ['label' => 'Services', 'path' => '/services'],
        ['label' => 'Programs', 'path' => '/programs'],
        ['label' => 'Events', 'path' => '/events'],
        ['label' => 'Gallery', 'path' => '/gallery'],
        ['label' => 'Contact', 'path' => '/contact'],
    ],

    // The admin menu, in groups. Each item shows only to the roles listed.
    'admin_menu' => [
        ['heading' => null, 'items' => [
            ['label' => 'Dashboard', 'path' => '', 'icon' => 'dashboard', 'roles' => ['owner', 'editor', 'support']],
        ]],
        ['heading' => 'Media', 'items' => [
            ['label' => 'Media library', 'path' => 'media', 'icon' => 'image', 'roles' => ['owner', 'editor']],
        ]],
        ['heading' => 'Administration', 'items' => [
            ['label' => 'Users', 'path' => 'users', 'icon' => 'users', 'roles' => ['owner']],
            ['label' => 'Email design', 'path' => 'email-preview', 'icon' => 'mail-open', 'roles' => ['owner']],
        ]],
    ],

    // Middleware names used in route files.
    'middleware' => [
        'csrf' => App\Middleware\Csrf::class,
        'throttle' => App\Middleware\Throttle::class,
        'security_headers' => App\Middleware\SecurityHeaders::class,
        'auth' => App\Middleware\Auth::class,
        'role' => App\Middleware\Role::class,
    ],

    // Run on every request, including error pages.
    'global_middleware' => ['security_headers'],

    // Run on every site and admin route. The API and webhooks use tokens and signatures instead.
    'web_middleware' => ['csrf'],
];
