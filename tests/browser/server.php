<?php

declare(strict_types=1);

// Router for PHP's built-in server that serves public/ the way a typical cPanel host
// does with the project's .htaccess: real files with compression and the same cache
// lifetimes, everything else through index.php. For the browser check and Lighthouse
// on a developer's computer only; see docs/TESTING.md.
//
//   php -S 127.0.0.1:8770 -t public tests/browser/server.php

$public = dirname(__DIR__, 2) . '/public';
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$file = realpath($public . $path);

if ($file !== false && is_file($file) && str_starts_with($file, (string) realpath($public)) && ! str_ends_with($file, '.php') && ! str_starts_with(basename($file), '.')) {
    $types = [
        'css' => 'text/css', 'js' => 'text/javascript', 'json' => 'application/json', 'svg' => 'image/svg+xml',
        'webp' => 'image/webp', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'woff2' => 'font/woff2',
        'mp4' => 'video/mp4', 'webmanifest' => 'application/manifest+json', 'txt' => 'text/plain', 'xml' => 'application/xml',
    ];
    $type = $types[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    header('Content-Type: ' . $type);
    header('Cache-Control: ' . match (true) {
        str_contains($path, '/assets/build/') => 'public, max-age=31536000, immutable',
        str_contains($path, '/uploads/') => 'public, max-age=2592000',
        str_contains($path, '/assets/') => 'public, max-age=604800',
        default => 'public, max-age=86400',
    });
    $body = (string) file_get_contents($file);
    if (preg_match('#^(text/|application/(json|xml|manifest)|image/svg)#', $type) && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')) {
        $body = (string) gzencode($body, 6);
        header('Content-Encoding: gzip');
        header('Vary: Accept-Encoding');
    }
    header('Content-Length: ' . strlen($body));
    echo $body;

    return true;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require $public . '/index.php';
