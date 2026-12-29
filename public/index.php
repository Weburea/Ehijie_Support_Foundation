<?php

declare(strict_types=1);

// With "php -S", let the built-in server send real files such as built CSS directly.
if (PHP_SAPI === 'cli-server') {
    $file = realpath(__DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    if ($file !== false && is_file($file) && str_starts_with($file, __DIR__)) {
        return false;
    }
}

require dirname(__DIR__) . '/vendor/autoload.php';

$app = Core\App::boot(dirname(__DIR__));
$app->handle(Core\Request::capture())->send();
