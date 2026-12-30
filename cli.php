<?php

declare(strict_types=1);

// Command line tasks. Run "php cli.php" to see the list.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/vendor/autoload.php';

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Models\Page;
use App\Models\Program;
use App\Models\Setting;
use App\Models\User;
use App\Services\ImageUploader;
use App\Services\Mailer;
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

        case 'media:recompress':
            $before = 0;
            $after = 0;
            $done = 0;
            foreach (Media::all() as $media) {
                $total = ImageUploader::regenerate($media);
                if ($total === null) {
                    $say('  Skipped #' . $media['id'] . ': original not found in storage/uploads.');
                    continue;
                }
                $before += (int) $media['size_bytes'];
                $after += $total;
                Media::setSizeBytes((int) $media['id'], $total);
                $done++;
            }
            $say(sprintf('Recompressed %d images: %.1f MB to %.1f MB.', $done, $before / 1048576, $after / 1048576));
            break;

        case 'media:import':
            $import = require base_path('database/media-import.php');
            $added = 0;

            foreach ($import['albums'] as $slug => $albumImport) {
                $album = Album::findPublishedBySlug($slug) ?? $fail("No album with the slug {$slug}. Run the seeds first.");

                foreach ($albumImport['photos'] as [$file, $alt, $focus]) {
                    $name = basename($file);
                    $media = Media::findByOriginalName($name);

                    if ($media === null) {
                        $path = base_path($albumImport['folder'] . '/' . $file);
                        if (! is_file($path)) {
                            $say("Skipped  {$file} (not found)");
                            continue;
                        }
                        $media = ['id' => ImageUploader::store($path, $name, $alt, $focus)];
                        $added++;
                        $say("Imported {$name}");
                    }

                    Album::addPhoto((int) $album['id'], (int) $media['id']);
                    if ($name === $albumImport['cover']) {
                        Album::setCover((int) $album['id'], (int) $media['id']);
                    }
                }
            }

            foreach ($import['programs'] ?? [] as $programSlug => $name) {
                $media = Media::findByOriginalName($name);
                if ($media !== null) {
                    Program::setImage($programSlug, (int) $media['id']);
                }
            }

            foreach ($import['events'] ?? [] as $eventSlug => $name) {
                $media = Media::findByOriginalName($name);
                if ($media !== null) {
                    Event::setImage($eventSlug, (int) $media['id']);
                }
            }

            foreach ($import['pages'] as $pageKey => $fields) {
                foreach ($fields as $field => $names) {
                    $ids = [];
                    foreach ((array) $names as $name) {
                        $media = Media::findByOriginalName($name);
                        if ($media !== null) {
                            $ids[] = (int) $media['id'];
                        }
                    }
                    if ($ids !== []) {
                        Page::setField($pageKey, $field, is_array($names) ? $ids : $ids[0]);
                    }
                }
            }

            $say("{$added} photos imported.");
            break;

        case 'user:create':
            $options = [];
            foreach ($flags as $flag) {
                if (preg_match('/^--([a-z]+)=(.*)$/', $flag, $m)) {
                    $options[$m[1]] = $m[2];
                }
            }
            $email = (string) ($options['email'] ?? '');
            $name = (string) ($options['name'] ?? '');
            $role = (string) ($options['role'] ?? 'owner');
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($name) < 2 || ! isset(User::ROLES[$role])) {
                $fail('Usage: php cli.php user:create --email=you@example.org --name="Your Name" [--role=owner|editor|support]');
            }
            if (User::findByEmail($email) !== null) {
                $fail('A user with that email already exists.');
            }
            $password = '';
            $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            for ($i = 0; $i < 16; $i++) {
                $password .= ($i > 0 && $i % 4 === 0 ? '-' : '') . $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            User::create($name, $email, $password, $role);
            $say("Created {$role} {$email}.");
            $say("Temporary password: {$password}");
            $say('Sign in at ' . url(config('app.admin_path') . '/login') . '. A 6-digit code is emailed to you each time. Then change the password under My account.');
            break;

        case 'key:generate':
            $env = base_path('.env');
            $contents = is_file($env) ? (string) file_get_contents($env) : '';
            if (preg_match('/^APP_KEY=.+$/m', $contents) && ! in_array('--force', $flags, true)) {
                $fail('APP_KEY is already set. Add --force to replace it (open forms will stop working).');
            }
            $key = 'base64:' . base64_encode(random_bytes(32));
            $contents = preg_match('/^APP_KEY=.*$/m', $contents)
                ? (string) preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=' . $key, $contents)
                : $contents . PHP_EOL . 'APP_KEY=' . $key . PHP_EOL;
            file_put_contents($env, $contents);
            $say('APP_KEY has been set in .env.');
            break;

        case 'mail:send':
            $result = Mailer::sendDue(null, 50);
            $say("Sent {$result['sent']}, failed {$result['failed']}.");
            break;

        case 'launch:check':
            $problems = 0;
            $placeholders = Setting::placeholders();
            if ($placeholders !== []) {
                $say('These settings still hold dummy values. Replace them in the admin before launch:');
                foreach ($placeholders as $setting) {
                    $say('  - ' . $setting['label'] . ' (' . $setting['key'] . ')');
                }
                $problems++;
            }
            $drafts = Page::needingReview();
            if ($drafts !== []) {
                $say('These pages are drafts the foundation has not approved yet:');
                foreach ($drafts as $draft) {
                    $say('  - ' . $draft['title']);
                }
                $problems++;
            }
            if ($problems > 0) {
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
            $say('  media:import       Load the local photos listed in database/media-import.php');
            $say('  media:recompress   Remake every image\'s WebP copies from its original at the current quality');
            $say('  user:create        Add an admin: --email= --name= [--role=owner|editor|support]');
            $say('  key:generate       Create APP_KEY in .env (signs form tokens)');
            $say('  mail:send          Send queued emails and retry failed ones (cron, every 5 minutes)');
            $say('  launch:check       Fail while dummy settings remain');
    }
} catch (PDOException $e) {
    $fail('Database error: ' . $e->getMessage());
}
