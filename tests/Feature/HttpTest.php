<?php

declare(strict_types=1);

namespace Tests\Feature;

use Core\App;
use Core\Request;
use Core\Response;
use Core\Session;
use PHPUnit\Framework\TestCase;

/**
 * The whole flow, from request to response, as a visitor would see it.
 */
final class HttpTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        $this->clearThrottle();
    }

    protected function tearDown(): void
    {
        $this->clearThrottle();
    }

    private function clearThrottle(): void
    {
        foreach (glob(base_path('storage/cache/throttle/*')) ?: [] as $file) {
            unlink($file);
        }
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    private function send(string $method, string $uri, array $data = [], array $headers = []): Response
    {
        return App::instance()->handle(Request::create($method, $uri, $data, $headers));
    }

    public function testTestPageLoadsThroughTheRouter(): void
    {
        $response = $this->send('GET', '/core-check');

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('<h1 class="text-3xl font-bold">Core check</h1>', $response->body());
        $this->assertStringContainsString('name="_token"', $response->body());
    }

    public function testHomePageShowsItsSectionsFromTheDatabase(): void
    {
        $response = $this->send('GET', '/');
        $body = $response->body();

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('<html lang="en-NG">', $body);
        $this->assertSame(1, substr_count($body, '<h1'));
        $this->assertStringContainsString('Love in action. Hope for humanity.', $body);
        $this->assertStringContainsString('Humanitarian Love and Social Support', $body);
        $this->assertStringContainsString('Digital Innovation and Youth Empowerment', $body);
        // Every program is shown openly under its pillar.
        foreach (['The Widows’ Heart', 'Rural Community Development', 'Jeffwise African Youth Digital Initiative (JAYDI)'] as $program) {
            $this->assertStringContainsString($program, $body);
        }
        $this->assertStringContainsString('Love must be seen in action', $body);
        $this->assertStringContainsString('Status to be confirmed', $body);
        $this->assertStringContainsString('Inspired by Job 29:13', $body);
        $this->assertStringContainsString('December 2024', $body);
        $this->assertStringContainsString('20 December 2025', $body);
        $this->assertStringContainsString('Friday 18 December 2026, 3:00 pm', $body);
        $this->assertStringContainsString('Tell me about the next one', $body);
        $this->assertStringContainsString('name="_token"', $body);
    }

    public function testHomeHidesSectionsWithNothingVerifiedToShow(): void
    {
        $body = $this->send('GET', '/')->body();

        // No impact figures, news or photos exist in the test database.
        $this->assertStringNotContainsString('Our impact so far', $body);
        $this->assertStringNotContainsString('Latest news', $body);
        $this->assertStringNotContainsString('Moments from the outreaches', $body);
        $this->assertStringNotContainsStringIgnoringCase('registered', $body);
    }

    public function testStyleguideLoadsWithHeaderFooterAndNoindex(): void
    {
        $response = $this->send('GET', '/styleguide');
        $body = $response->body();

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $body);
        $this->assertStringContainsString('id="site-menu"', $body);
        $this->assertStringContainsString('Think Big, Act Positive', $body);
        $this->assertStringContainsString('info@example.org', $body);
        // Empty social settings stay hidden; YouTube has a value.
        $this->assertStringContainsString('aria-label="YouTube"', $body);
        $this->assertStringNotContainsString('aria-label="Facebook"', $body);
        // The foundation's registration is not confirmed, so it is never claimed.
        $this->assertStringNotContainsStringIgnoringCase('registered', $body);
    }

    public function testUnknownAddressShowsThe404Page(): void
    {
        $response = $this->send('GET', '/this-page-does-not-exist');

        $this->assertSame(404, $response->status());
        $this->assertStringContainsString('We could not find that page', $response->body());
        $this->assertStringContainsString('Try one of these', $response->body());
    }

    public function testPostWithoutTokenIsRefusedWith419(): void
    {
        $this->send('GET', '/core-check');

        $response = $this->send('POST', '/core-check', ['name' => 'Ada']);

        $this->assertSame(419, $response->status());
        $this->assertStringContainsString('This page has expired', $response->body());
        $this->assertStringNotContainsString('Form received', $response->body());
    }

    public function testPostWithValidTokenIsAccepted(): void
    {
        $this->send('GET', '/core-check');

        $response = $this->send('POST', '/core-check', ['_token' => Session::token(), 'name' => 'Ada']);

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('Form received with a valid token. Name: Ada', $response->body());
    }

    public function testVisitorInputIsEscaped(): void
    {
        $this->send('GET', '/core-check');

        $response = $this->send('POST', '/core-check', ['_token' => Session::token(), 'name' => '<script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $response->body());
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $response->body());
    }

    public function testInvalidFormGoesBackWithErrorAndOldInput(): void
    {
        $this->send('GET', '/core-check');
        $back = url('/core-check');

        $response = $this->send(
            'POST',
            '/core-check',
            ['_token' => Session::token(), 'name' => str_repeat('a', 81)],
            ['Referer' => $back],
        );

        $this->assertSame(303, $response->status());
        $this->assertSame($back, $response->header('Location'));

        $form = $this->send('GET', '/core-check');
        $this->assertStringContainsString('The name must be no more than 80 characters.', $form->body());
        $this->assertStringContainsString('value="' . str_repeat('a', 81) . '"', $form->body());

        // Flash messages last for one page view only.
        $this->assertStringNotContainsString('no more than 80', $this->send('GET', '/core-check')->body());
    }

    public function testRedirectBackIgnoresOtherSites(): void
    {
        $this->send('GET', '/core-check');

        $response = $this->send('POST', '/core-check', ['_token' => Session::token()], ['Referer' => 'https://evil.example/']);

        $this->assertSame(url('/core-check'), $response->header('Location'));
    }

    public function testThrottleGives429AfterTheLimit(): void
    {
        $this->send('GET', '/core-check');
        $token = Session::token();

        for ($i = 1; $i <= 10; $i++) {
            $this->assertSame(200, $this->send('POST', '/core-check', ['_token' => $token, 'name' => 'Ada'])->status());
        }

        $response = $this->send('POST', '/core-check', ['_token' => $token, 'name' => 'Ada']);

        $this->assertSame(429, $response->status());
        $this->assertNotNull($response->header('Retry-After'));
        $this->assertStringContainsString('Please slow down', $response->body());
    }

    public function testWrongMethodGives405(): void
    {
        $response = $this->send('DELETE', '/core-check', ['_token' => 'x']);

        $this->assertSame(405, $response->status());
        $this->assertStringContainsString('GET, HEAD, POST', (string) $response->header('Allow'));
    }

    public function testSecurityHeadersAreOnPagesAndErrorPages(): void
    {
        foreach (['/', '/this-page-does-not-exist'] as $path) {
            $response = $this->send('GET', $path);

            $this->assertStringContainsString("default-src 'self'", (string) $response->header('Content-Security-Policy'), $path);
            $this->assertSame('nosniff', $response->header('X-Content-Type-Options'), $path);
            $this->assertSame('strict-origin-when-cross-origin', $response->header('Referrer-Policy'), $path);
            $this->assertNotNull($response->header('Permissions-Policy'), $path);
        }
    }

    public function testApiErrorsAreJsonAndNeedNoFormToken(): void
    {
        $response = $this->send('POST', '/api/v1/nothing-here');

        $this->assertSame(404, $response->status());
        $this->assertSame(
            ['error' => ['code' => 'not_found', 'message' => 'Page not found.']],
            json_decode($response->body(), true),
        );
    }

    public function testServerErrorsShowAFriendlyPageAndAreLogged(): void
    {
        App::instance()->router()->get('/boom-test', function (): never {
            throw new \RuntimeException('Secret database detail');
        });
        $log = base_path('storage/logs/app-' . date('Y-m-d') . '.log');
        $before = is_file($log) ? (int) filesize($log) : 0;

        $response = $this->send('GET', '/boom-test');

        $this->assertSame(500, $response->status());
        $this->assertStringContainsString('Something went wrong on our side', $response->body());
        $this->assertStringNotContainsString('Secret database detail', $response->body());

        clearstatcache();
        $this->assertGreaterThan($before, (int) filesize($log));
        $this->assertStringContainsString('Secret database detail', (string) file_get_contents($log));
    }
}
