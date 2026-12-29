<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

// Boot without taking over PHP's error handlers, so PHPUnit reports errors itself.
Core\App::boot(dirname(__DIR__), registerHandlers: false);

// A fresh, seeded test database (ehijie_foundation_test) for pages that read content.
// It has no photos, so tests also cover how pages look without them.
try {
    Core\Database::createIfMissing();
    $db = Core\Database::connection();
    (new Core\Migrator($db, base_path('database/migrations')))->fresh();
    (new Core\Seeder($db, base_path('database/seeds')))->run();
} catch (PDOException $e) {
    fwrite(STDERR, 'MySQL is not running, so database tests will be skipped: ' . $e->getMessage() . PHP_EOL);
}
