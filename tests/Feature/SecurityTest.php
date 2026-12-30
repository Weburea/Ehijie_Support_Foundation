<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Mailer;
use App\Services\Settings;
use Core\App;
use Core\Backup;
use Core\Database;
use Core\ErrorHandler;
use Core\Request;
use Core\Response;
use Core\Session;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Step 13 security review: each protection in the plan, checked. Uploads, lockout,
 * API tokens, CSV export, consent and payments have their own tests elsewhere.
 */
final class SecurityTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        Mailer::$sent = [];
        Database::connection()->exec('DELETE FROM login_attempts');
        foreach (glob(base_path('storage/cache/throttle/*')) ?: [] as $file) {
            unlink($file);
        }
    }

    private function get(string $uri, array $server = []): Response
    {
        return App::instance()->handle(Request::create('GET', $uri, [], [], $server));
    }

    /**
     * @return list<array{methods: list<string>, path: string, middleware: list<string>}>
     */
    private function routes(): array
    {
        return App::instance()->router()->routes();
    }

    // Routes -----------------------------------------------------------

    public function testEveryAdminPageNeedsSignInAndTheRightRole(): void
    {
        $admin = '/' . config('app.admin_path');
        $public = ['/login', '/two-factor', '/two-factor/resend', '/logout', '/forgot-password', '/reset-password/{token}'];
        $ownerOnly = ['/users', '/settings', '/api-tokens', '/donations', '/donors', '/email-preview'];
        $checked = 0;

        foreach ($this->routes() as $route) {
            if (! str_starts_with($route['path'] . '/', $admin . '/')) {
                continue;
            }
            $inner = substr($route['path'], strlen($admin)) ?: '/';
            if (in_array($inner, $public, true)) {
                continue;
            }

            $this->assertContains('auth', $route['middleware'], $route['path'] . ' needs sign-in');
            $roles = array_values(array_filter($route['middleware'], static fn (string $m): bool => str_starts_with($m, 'role:')));
            if (! in_array($inner, ['/', '/account', '/account/password'], true)) {
                $this->assertNotSame([], $roles, $route['path'] . ' needs a role check');
            }
            foreach ($ownerOnly as $prefix) {
                if ($inner === $prefix || str_starts_with($inner, $prefix . '/')) {
                    $this->assertSame(['role:owner'], $roles, $route['path'] . ' is for owners only');
                }
            }
            $checked++;
        }

        $this->assertGreaterThan(60, $checked, 'All admin routes were found.');
    }

    public function testEveryFormPostNeedsTheFormToken(): void
    {
        foreach ($this->routes() as $route) {
            $stateless = str_starts_with($route['path'], '/api/') || str_starts_with($route['path'], '/webhooks/');
            if (! in_array('POST', $route['methods'], true) || $stateless) {
                continue;
            }
            $this->assertContains('csrf', $route['middleware'], 'POST ' . $route['path']);
        }

        // And it is really refused, on the public site and in the admin.
        foreach (['/contact', '/get-involved', '/newsletter', '/cookies/consent', '/manage/login', '/manage/forgot-password', '/manage/settings'] as $uri) {
            $response = App::instance()->handle(Request::create('POST', $uri, ['name' => 'X', 'email' => 'x@example.org']));
            $this->assertSame(419, $response->status(), 'POST ' . $uri . ' without a token');
        }
        $wrong = App::instance()->handle(Request::create('POST', '/contact', ['_token' => str_repeat('a', 64)]));
        $this->assertSame(419, $wrong->status(), 'A made-up token');
    }

    public function testTheApiUsesTokensNotSessions(): void
    {
        foreach ($this->routes() as $route) {
            if (str_starts_with($route['path'], '/api/')) {
                $this->assertNotSame([], array_filter($route['middleware'], static fn (string $m): bool => $m === 'api' || str_starts_with($m, 'api:')), $route['path']);
                $this->assertNotContains('csrf', $route['middleware'], $route['path']);
            }
        }
    }

    // Browser protection -------------------------------------------------

    public function testSecurityHeadersAreOnEveryKindOfResponse(): void
    {
        $responses = [
            'page' => $this->get('/about'),
            'not found' => $this->get('/no-such-page'),
            'admin sign-in' => $this->get('/manage/login'),
            'API' => $this->get('/api/v1/health'),
            'sitemap' => $this->get('/sitemap.xml'),
        ];

        foreach ($responses as $kind => $response) {
            $csp = (string) $response->header('Content-Security-Policy');
            $this->assertStringContainsString("default-src 'self'", $csp, $kind);
            $this->assertStringContainsString("script-src 'self'", $csp, $kind);
            $this->assertStringContainsString("frame-ancestors 'none'", $csp, $kind);
            $this->assertStringContainsString("object-src 'none'", $csp, $kind);
            $this->assertStringNotContainsString('unsafe-inline', $csp, $kind);
            $this->assertStringNotContainsString('unsafe-eval', $csp, $kind);
            $this->assertSame('nosniff', $response->header('X-Content-Type-Options'), $kind);
            $this->assertSame('DENY', $response->header('X-Frame-Options'), $kind);
            $this->assertSame('strict-origin-when-cross-origin', $response->header('Referrer-Policy'), $kind);
            $this->assertNotNull($response->header('Permissions-Policy'), $kind);
            $this->assertNull($response->header('Strict-Transport-Security'), $kind . ': HSTS only over HTTPS');
        }

        $secure = $this->get('/about', ['HTTPS' => 'on']);
        $this->assertSame('max-age=31536000; includeSubDomains', $secure->header('Strict-Transport-Security'));
    }

    public function testVisitorsNeverSeeErrorDetails(): void
    {
        $debug = config('app.debug');
        App::instance()->setConfig('app.debug', false);
        try {
            $error = new RuntimeException('SQLSTATE[HY000] secret password=hunter2 in /var/www/app/Models/User.php');

            $page = ErrorHandler::render($error, Request::create('GET', '/about'));
            $this->assertSame(500, $page->status());
            $this->assertStringNotContainsString('SQLSTATE', $page->body());
            $this->assertStringNotContainsString('hunter2', $page->body());
            $this->assertStringNotContainsString('.php', strip_tags($page->body()));

            $api = ErrorHandler::render($error, Request::create('GET', '/api/v1/programs'));
            $this->assertSame(['error' => ['code' => 'server_error', 'message' => 'Something went wrong.']], json_decode($api->body(), true));
        } finally {
            App::instance()->setConfig('app.debug', $debug);
        }
    }

    public function testFormsNeverSendVisitorsToAnotherWebsite(): void
    {
        // A form sent back with errors returns to the page it came from, but only on this site.
        $this->get('/contact');
        $response = App::instance()->handle(Request::create('POST', '/contact', ['_token' => Session::token(), 'name' => ''], ['Referer' => 'https://evil.example/phish']));
        $this->assertSame(303, $response->status());
        $this->assertStringStartsWith(url('/'), (string) $response->header('Location'));
        $this->assertStringNotContainsString('evil.example', (string) $response->header('Location'));
    }

    // Accounts -----------------------------------------------------------

    private function signIn(): int
    {
        $email = 'owner.' . bin2hex(random_bytes(4)) . '@example.org';
        $id = User::create('Owner Person', $email, 'a long test password', 'owner');
        $this->get('/manage/login');
        App::instance()->handle(Request::create('POST', '/manage/login', ['email' => $email, 'password' => 'a long test password', '_token' => Session::token()]));
        preg_match('/\b(\d{6})\b/', (string) end(Mailer::$sent)['text'], $m);
        App::instance()->handle(Request::create('POST', '/manage/two-factor', ['code' => $m[1], '_token' => Session::token()]));

        return $id;
    }

    public function testPasswordsAreStoredAsHashesOnly(): void
    {
        $id = User::create('Hash Check', 'hash.' . bin2hex(random_bytes(3)) . '@example.org', 'correct horse battery staple', 'editor');
        $row = Database::connection()->query('SELECT * FROM users WHERE id = ' . (int) $id)->fetch(\PDO::FETCH_ASSOC);

        $this->assertStringNotContainsString('correct horse', json_encode($row, JSON_THROW_ON_ERROR));
        $this->assertTrue(password_verify('correct horse battery staple', (string) $row['password_hash']));
        $this->assertStringStartsWith('$2y$', (string) $row['password_hash']);
    }

    public function testSigningInStartsAFreshSessionAndToken(): void
    {
        $this->get('/manage/login');
        $before = Session::token();
        $this->signIn();

        $this->assertNotSame($before, Session::token(), 'A new form token after sign-in');
        $this->assertSame(200, $this->get('/manage')->status());
    }

    public function testAnIdleAdminIsSignedOut(): void
    {
        $this->signIn();
        $this->assertSame(200, $this->get('/manage')->status());

        $_SESSION['admin_seen_at'] = time() - (int) config('app.session.lifetime', 120) * 60 - 60;
        $response = $this->get('/manage');
        $this->assertSame(302, $response->status());
        $this->assertStringEndsWith('/manage/login', (string) $response->header('Location'));
        $this->assertStringContainsString('signed out after a while without activity', $this->get('/manage/login')->body());

        // And after 12 hours, however active.
        $this->signIn();
        $_SESSION['admin_signed_in_at'] = time() - 13 * 3600;
        $this->assertSame(302, $this->get('/manage')->status());
    }

    // Files ------------------------------------------------------------

    public function testUploadAndPrivateFoldersRefuseScripts(): void
    {
        $uploads = (string) file_get_contents(base_path('public/uploads/.htaccess'));
        $this->assertStringContainsString('php_flag engine off', $uploads);
        $this->assertMatchesRegularExpression('/<FilesMatch "[^"]*php[^"]*">\s*Require all denied/', $uploads);

        $public = (string) file_get_contents(base_path('public/.htaccess'));
        $this->assertStringContainsString('Options -Indexes', $public);
        $this->assertStringContainsString('RewriteRule "(^|/)\.(?!well-known/)" - [F]', $public, 'Hidden files such as .env are refused');
        $this->assertStringContainsString('RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]', $public, 'HTTPS on the live site');

        $root = (string) file_get_contents(base_path('.htaccess'));
        $this->assertStringContainsString('RewriteRule ^(.*)$ public/$1 [L]', $root, 'Only public/ is ever served');
        $this->assertStringContainsString('Require all denied', $root);
    }

    public function testSqlNeverHasValuesWrittenIntoIt(): void
    {
        // Queries are single-quoted strings with ? placeholders. A double-quoted query
        // with a $variable inside would put a value straight into SQL.
        foreach (glob(base_path('app/{Models,Models/Concerns,Services,Controllers,Controllers/*,Controllers/*/*}/*.php'), GLOB_BRACE) ?: [] as $file) {
            $code = (string) file_get_contents($file);
            $this->assertDoesNotMatchRegularExpression('/"\s*(SELECT|INSERT|UPDATE|DELETE|REPLACE)\b[^"]*\$[a-zA-Z_{]/i', $code, $file);
            if (! str_contains($file, 'Models')) {
                $this->assertDoesNotMatchRegularExpression('/(Database::connection\(\)|\$(db|pdo)\b)\s*->\s*(query|exec|prepare)\(/', $code, basename($file) . ': SQL belongs in models');
            }
        }
    }

    // Backups ----------------------------------------------------------

    public function testABackupRestoresTheDatabase(): void
    {
        $dir = sys_get_temp_dir() . '/ef-backup-test-' . bin2hex(random_bytes(3));
        $backup = new Backup(Database::connection(), $dir);
        $slogan = Setting::allValues()['slogan'];

        $file = $backup->create();
        $this->assertFileExists($file);
        $this->assertStringStartsWith('-- Database backup,', (string) gzdecode((string) file_get_contents($file)));

        Setting::put('slogan', 'Changed after the backup');
        Database::connection()->exec("DELETE FROM programs WHERE slug = 'widows-heart'");

        $this->assertGreaterThan(20, $backup->restore($file));
        Settings::flush();
        $this->assertSame($slogan, Setting::allValues()['slogan']);
        $this->assertSame(200, $this->get('/programs/widows-heart')->status());

        // Old backups are pruned.
        for ($i = 0; $i < 3; $i++) {
            touch($dir . '/db-2000-01-0' . ($i + 1) . '-000000.sql.gz');
        }
        $backup->create(2);
        $this->assertCount(2, $backup->list());

        $this->expectException(RuntimeException::class);
        file_put_contents($dir . '/not-a-backup.sql.gz', gzencode('DROP DATABASE everything;'));
        try {
            $backup->restore($dir . '/not-a-backup.sql.gz');
        } finally {
            array_map('unlink', glob($dir . '/*') ?: []);
            rmdir($dir);
        }
    }
}
