<?php

declare(strict_types=1);

// Command line tasks. Run "php cli.php" to see the list.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/vendor/autoload.php';

use App\Models\Setting;
use Core\App;
use Core\Database;
use Core\Migrator;
use Core\Seeder;

App::boot(__DIR__, registerHandlers: false);

$command = $argv[1] ?? 'help';
$flags = array_slice($argv, 2);

$say = static function (string $line): void {
    fwrite(STDOUT, $line . PHP_EOL);
};

$fail = static function (string $line): never {
    fwrite(STDERR, $line . PHP_EOL);
    exit(1);
};

$migrator = static fn (): Migrator => new Migrator(Database::connection(), base_path('database/migrations'));

$guardProduction = static function () use ($flags, $fail): void {
    if (config('app.env') === 'production' && ! in_array('--force', $flags, true)) {
        $fail('This would delete data on the live site. Add --force if you are sure.');
    }
};

$seed = static function () use ($say): void {
    foreach ((new Seeder(Database::connection(), base_path('database/seeds')))->run() as $name) {
        $say("Seeded   {$name}");
    }
};

try {
    switch ($command) {
        case 'db:create':
            Database::createIfMissing();
            $say('Database ' . Database::name() . ' is ready.');
            break;

        case 'migrate':
            $ran = $migrator()->migrate();
            foreach ($ran as $name) {
                $say("Migrated {$name}");
            }
            $say($ran === [] ? 'Nothing to migrate.' : count($ran) . ' migrations ran.');
            break;

        case 'migrate:fresh':
            $guardProduction();
            foreach ($migrator()->fresh() as $name) {
                $say("Migrated {$name}");
            }
            if (in_array('--seed', $flags, true)) {
                $seed();
            }
            $say('Fresh database ready.');
            break;

        case 'migrate:rollback':
            $guardProduction();
            foreach ($migrator()->rollback() as $name) {
                $say("Rolled back {$name}");
            }
            break;

        case 'seed':
            $guardProduction();
            $seed();
            break;

        case 'launch:check':
            $placeholders = Setting::placeholders();
            if ($placeholders !== []) {
                $say('These settings still hold dummy values. Replace them in the admin before launch:');
                foreach ($placeholders as $setting) {
                    $say('  - ' . $setting['label'] . ' (' . $setting['key'] . ')');
                }
                exit(1);
            }
            if (config('app.debug')) {
                $fail('APP_DEBUG must be false on the live site.');
            }
            $say('Launch check passed.');
            break;

        default:
            $say('Usage: php cli.php <command>');
            $say('  db:create          Create the database named in .env');
            $say('  migrate            Run new migrations');
            $say('  migrate:fresh      Drop every table and migrate again (--seed to add content)');
            $say('  migrate:rollback   Undo the last batch of migrations');
            $say('  seed               Add the starting content');
            $say('  launch:check       Fail while dummy settings remain');
    }
} catch (PDOException $e) {
    $fail('Database error: ' . $e->getMessage());
}
