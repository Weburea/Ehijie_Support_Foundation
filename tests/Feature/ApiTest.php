<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Event;
use App\Models\Setting;
use App\Models\User;
use App\Services\Mailer;
use App\Services\Settings;
use Core\App;
use Core\Database;
use Core\Request;
use Core\Response;
use Core\Session;
use PHPUnit\Framework\TestCase;

/**
 * Step 9 check: a content token gets 403 from the donors endpoint. Also covers
 * public content, missing and wrong tokens, bad input, limits, browser access
 * from other websites, private fields, the access log, and the admin token screens.
 */
final class ApiTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        Mailer::$sent = [];
        Database::connection()->exec('DELETE FROM login_attempts');
        foreach (glob(base_path('storage/cache/throttle/*')) ?: [] as $file) {
            unlink($file);
        }
        App::instance()->setConfig('features.donations', false);
    }

    protected function tearDown(): void
    {
        App::instance()->setConfig('features.donations', false);
        Setting::put('api_allowed_origins', '');
        Settings::flush();
    }

    /**
     * @param array<string, string> $headers
     */
    private function api(string $uri, ?string $token = null, array $headers = [], string $method = 'GET'): Response
    {
        if ($token !== null) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        return App::instance()->handle(Request::create($method, '/api/v1' . $uri, [], $headers));
    }

    /**
     * @return array<string, mixed>
     */
    private function json(Response $response): array
    {
        return json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param list<string> $abilities
     */
    private function token(array $abilities, string $expires = '+30 days'): string
    {
        return ApiToken::issue('Test ' . implode('+', $abilities), $abilities, date('Y-m-d H:i:s', strtotime($expires)), null)['token'];
    }

    /**
     * Sample records, as payments would leave them. Returns the donor's email.
     */
    private function sampleDonation(): string
    {
        $email = 'sample.' . bin2hex(random_bytes(3)) . '@example.org';
        $donor = Donor::create(['name' => 'Sample Donor', 'email' => $email, 'country' => 'NG', 'consented_at' => date('Y-m-d H:i:s')]);
        Donation::create([
            'donor_id' => $donor,
            'reference' => 'TEST-' . strtoupper(bin2hex(random_bytes(5))),
            'amount' => 500000,
            'currency' => 'NGN',
            'status' => 'paid',
            'gateway' => 'fake',
            'paid_at' => date('Y-m-d H:i:s'),
        ]);

        return $email;
    }

    // The step 9 check -------------------------------------------------

    public function testAContentTokenGetsForbiddenFromTheDonorsEndpoint(): void
    {
        $this->sampleDonation();
        $content = $this->token(['content:read']);

        foreach ([false, true] as $switchedOn) {
            App::instance()->setConfig('features.donations', $switchedOn);

            $response = $this->api('/donors', $content);
            $this->assertSame(403, $response->status());
            $this->assertSame(['error' => ['code' => 'forbidden', 'message' => 'This token cannot read donors.']], $this->json($response));
            $this->assertStringNotContainsString('Sample Donor', $response->body());

            $this->assertSame(403, $this->api('/donations', $content)->status());
        }
    }

    // Public content ---------------------------------------------------

    public function testPublicContentNeedsNoToken(): void
    {
        $health = $this->api('/health');
        $this->assertSame(200, $health->status());
        $this->assertSame('ok', $this->json($health)['data']['status']);

        $programs = $this->api('/programs');
        $this->assertSame(200, $programs->status());
        $this->assertStringContainsString('application/json', (string) $programs->header('Content-Type'));
        $this->assertSame('public, max-age=60', $programs->header('Cache-Control'));
        $this->assertSame('60', $programs->header('X-RateLimit-Limit'));
        $body = $this->json($programs);
        $this->assertSame(['page' => 1, 'per_page' => 20, 'total' => count($body['data'])], $body['meta']);
        $this->assertContains('widows-heart', array_column($body['data'], 'slug'));

        $one = $this->json($this->api('/programs/widows-heart'))['data'];
        $this->assertSame('The Widows’ Heart', $one['title']);
        $this->assertStringEndsWith('/programs/widows-heart', $one['url']);

        $past = $this->json($this->api('/events?when=past&per_page=1'));
        $this->assertCount(1, $past['data']);
        $this->assertSame(1, $past['meta']['per_page']);
        $this->assertSame('opoji-community-christmas-outreach-2026', $this->json($this->api('/events/opoji-community-christmas-outreach-2026'))['data']['slug']);

        foreach (['/posts', '/albums', '/milestones', '/events', '/events?when=upcoming'] as $uri) {
            $response = $this->api($uri);
            $this->assertSame(200, $response->status(), $uri);
            $this->assertArrayHasKey('meta', $this->json($response), $uri);
        }
        $milestones = $this->json($this->api('/milestones'))['data'];
        $this->assertSame('2024', $milestones[0]['date_label']);
        $this->assertSame('December 2024', $milestones[1]['date_label']);
    }

    public function testOutputListsOnlyNamedFields(): void
    {
        $program = $this->json($this->api('/programs/widows-heart'))['data'];
        $this->assertSame(
            ['slug', 'title', 'tagline', 'summary', 'body', 'status', 'status_label', 'location', 'started_on', 'ended_on', 'is_featured', 'pillar', 'image', 'url'],
            array_keys($program),
        );

        // A venue and time that are not confirmed are never sent.
        Event::adminSave(null, [
            'title' => 'Unconfirmed Venue Test',
            'slug' => 'unconfirmed-venue-test',
            'starts_at' => date('Y-m-d 10:00:00', strtotime('+40 days')),
            'time_confirmed' => 0,
            'venue' => 'Secret Hall',
            'address' => 'Opoji',
            'venue_confirmed' => 0,
            'status' => 'scheduled',
            'is_published' => 1,
        ]);
        $response = $this->api('/events/unconfirmed-venue-test');
        $event = $this->json($response)['data'];
        $this->assertStringNotContainsString('Secret Hall', $response->body());
        $this->assertNull($event['venue']);
        $this->assertSame('Opoji', $event['address']);
        $this->assertNull($event['starts_at']);
        $this->assertSame(date('Y-m-d', strtotime('+40 days')), $event['starts_on']);
    }

    // Tokens -----------------------------------------------------------

    public function testMissingWrongExpiredAndRevokedTokensAreRefused(): void
    {
        App::instance()->setConfig('features.donations', true);

        $missing = $this->api('/donors');
        $this->assertSame(401, $missing->status());
        $this->assertSame('unauthenticated', $this->json($missing)['error']['code']);
        $this->assertSame('Bearer', $missing->header('WWW-Authenticate'));

        $this->assertSame(401, $this->api('/donors', 'efapi_' . str_repeat('0', 48))->status(), 'Unknown token');
        $this->assertSame(401, $this->api('/donors', 'not-a-token')->status(), 'Malformed token');
        $this->assertSame(401, $this->api('/programs', 'not-a-token')->status(), 'A wrong token is refused even on public addresses');

        $expired = $this->token(['donors:read'], '-1 day');
        $this->assertSame(401, $this->api('/donors', $expired)->status(), 'Expired');

        $revoked = $this->token(['donors:read']);
        $this->assertSame(200, $this->api('/donors', $revoked)->status());
        ApiToken::revoke((int) ApiToken::findByPlain($revoked)['id']);
        $this->assertSame(401, $this->api('/donors', $revoked)->status(), 'Revoked');
    }

    public function testRecordsAnswerOnlyWhenGivingIsSwitchedOnAndEveryUseIsLogged(): void
    {
        $email = $this->sampleDonation();
        $donorsToken = $this->token(['donors:read']);
        $donationsToken = $this->token(['donations:read']);
        $tokenId = (int) ApiToken::findByPlain($donorsToken)['id'];

        $off = $this->api('/donors', $donorsToken);
        $this->assertSame(404, $off->status());
        $this->assertStringContainsString('once online giving starts', $this->json($off)['error']['message']);

        App::instance()->setConfig('features.donations', true);

        $donors = $this->api('/donors?per_page=100', $donorsToken);
        $this->assertSame(200, $donors->status());
        $this->assertSame('private, no-store', $donors->header('Cache-Control'));
        $this->assertSame('120', $donors->header('X-RateLimit-Limit'));
        $row = array_values(array_filter($this->json($donors)['data'], static fn (array $d): bool => $d['email'] === $email))[0];
        $this->assertSame(['id', 'name', 'email', 'phone', 'country', 'show_publicly', 'paid_donations', 'consented_at', 'created_at'], array_keys($row));
        $this->assertFalse($row['show_publicly']);
        $this->assertSame(1, $row['paid_donations']);

        $donations = $this->json($this->api('/donations?status=paid', $donationsToken));
        $this->assertSame(500000, $donations['data'][0]['amount']);
        $this->assertSame('any', $donations['data'][0]['cause']['slug']);
        $this->assertArrayNotHasKey('donor_id', $donations['data'][0]);
        $this->assertStringNotContainsString($email, json_encode($donations, JSON_THROW_ON_ERROR));

        // A donors token cannot read donations, and the other way round.
        $this->assertSame(403, $this->api('/donations', $donorsToken)->status());
        $this->assertSame(403, $this->api('/donors', $donationsToken)->status());

        $log = ApiToken::accessLog($tokenId);
        $this->assertSame('/api/v1/donors?per_page=100', $log[0]['endpoint']);
        $this->assertNotNull(ApiToken::adminFind($tokenId)['last_used_at']);
    }

    // Input ------------------------------------------------------------

    public function testBadInputIsRefused(): void
    {
        App::instance()->setConfig('features.donations', true);
        $donations = $this->token(['donations:read']);

        foreach (['/programs?per_page=500', '/programs?page=0', '/programs?page=abc', '/events?when=soon', '/events?perpage=5', '/posts?page[]=1'] as $uri) {
            $response = $this->api($uri);
            $this->assertSame(422, $response->status(), $uri);
            $this->assertSame('invalid_input', $this->json($response)['error']['code'], $uri);
        }
        $this->assertArrayHasKey('perpage', $this->json($this->api('/events?perpage=5'))['error']['fields']);

        $this->assertSame(422, $this->api('/donations?status=lost', $donations)->status());
        $this->assertSame(422, $this->api('/donations?from=yesterday-ish', $donations)->status());
        $this->assertSame(200, $this->api('/donations?from=2026-01-01&to=2030-12-31', $donations)->status());

        foreach (['/programs/no-such-program', '/programs/Widows-Heart', "/events/x'%20OR%201=1", '/nothing-here'] as $uri) {
            $response = $this->api($uri);
            $this->assertSame(404, $response->status(), $uri);
            $this->assertSame('not_found', $this->json($response)['error']['code'], $uri);
        }
        $this->assertSame(405, $this->api('/programs', null, [], 'POST')->status());
    }

    // Limits -----------------------------------------------------------

    public function testLimitsAreSixtyAMinutePublicAndOneHundredTwentyPerToken(): void
    {
        for ($i = 1; $i <= 60; $i++) {
            $this->assertSame(200, $this->api('/health')->status(), 'Request ' . $i);
        }
        $limited = $this->api('/health');
        $this->assertSame(429, $limited->status());
        $this->assertSame('too_many_requests', $this->json($limited)['error']['code']);
        $this->assertGreaterThan(0, (int) $limited->header('Retry-After'));

        $token = $this->token(['content:read']);
        for ($i = 1; $i <= 120; $i++) {
            $response = $this->api('/health', $token);
            $this->assertSame(200, $response->status(), 'Token request ' . $i);
        }
        $this->assertSame('0', $response->header('X-RateLimit-Remaining'));
        $this->assertSame(429, $this->api('/health', $token)->status());
    }

    // Other websites ---------------------------------------------------

    public function testBrowserAccessFromOtherWebsitesNeedsTheirAddressInSettings(): void
    {
        $refused = $this->api('/programs', null, ['Origin' => 'https://partner.example']);
        $this->assertSame(403, $refused->status());
        $this->assertNull($refused->header('Access-Control-Allow-Origin'));

        Setting::put('api_allowed_origins', "https://partner.example\nhttps://other.example");
        Settings::flush();

        $allowed = $this->api('/programs', null, ['Origin' => 'https://partner.example']);
        $this->assertSame(200, $allowed->status());
        $this->assertSame('https://partner.example', $allowed->header('Access-Control-Allow-Origin'));

        $preflight = $this->api('/donors', null, ['Origin' => 'https://partner.example', 'Access-Control-Request-Method' => 'GET'], 'OPTIONS');
        $this->assertSame(204, $preflight->status());
        $this->assertStringContainsString('Authorization', (string) $preflight->header('Access-Control-Allow-Headers'));

        // Apps and servers send no Origin, and the site itself is always allowed.
        $this->assertSame(200, $this->api('/programs')->status());
        $this->assertSame(200, $this->api('/programs', null, ['Origin' => (string) config('app.url')])->status());
        // The website's own pages are not affected.
        $this->assertSame(200, App::instance()->handle(Request::create('GET', '/', [], ['Origin' => 'https://anything.example']))->status());
    }

    // Admin screens ----------------------------------------------------

    private function signIn(string $role): void
    {
        $email = $role . '.' . bin2hex(random_bytes(4)) . '@example.org';
        User::create(ucfirst($role) . ' Person', $email, 'a long test password', $role);
        App::instance()->handle(Request::create('GET', '/manage/login'));
        App::instance()->handle(Request::create('POST', '/manage/login', ['email' => $email, 'password' => 'a long test password', '_token' => Session::token()]));
        foreach (array_reverse(Mailer::$sent) as $message) {
            if ($message['to'] === $email && preg_match('/\b(\d{6})\b/', $message['text'], $m)) {
                App::instance()->handle(Request::create('POST', '/manage/two-factor', ['code' => $m[1], '_token' => Session::token()]));

                return;
            }
        }
        $this->fail('No sign-in code was emailed.');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function adminPost(string $uri, array $data): Response
    {
        return App::instance()->handle(Request::create('POST', $uri, $data + ['_token' => Session::token()]));
    }

    public function testTheOwnerMakesATokenSeesItOnceAndCanRevokeIt(): void
    {
        $this->signIn('owner');
        $this->assertStringContainsString('name="abilities[]"', App::instance()->handle(Request::create('GET', '/manage/api-tokens/create'))->body());

        $response = $this->adminPost('/manage/api-tokens', ['name' => 'Partner app', 'abilities' => ['content:read'], 'expires' => '90']);
        $this->assertMatchesRegularExpression('#/manage/api-tokens/\d+$#', (string) $response->header('Location'));
        $token = (string) Session::get('secret');
        $this->assertMatchesRegularExpression('/^efapi_[a-f0-9]{48}$/', $token);

        $id = (int) ApiToken::findByPlain($token)['id'];
        $this->assertNotSame($token, ApiToken::adminFind($id)['token_hash'], 'Only a hash is stored.');
        $this->assertSame(hash('sha256', $token), ApiToken::adminFind($id)['token_hash']);

        $page = App::instance()->handle(Request::create('GET', '/manage/api-tokens/' . $id))->body();
        $this->assertStringContainsString($token, $page, 'Shown right after it is made…');
        $again = App::instance()->handle(Request::create('GET', '/manage/api-tokens/' . $id))->body();
        $this->assertStringNotContainsString($token, $again, '…and never again.');

        $this->assertSame('120', $this->api('/programs', $token)->header('X-RateLimit-Limit'));
        $this->assertSame(403, $this->api('/donors', $token)->status());

        $this->adminPost('/manage/api-tokens/' . $id . '/revoke', []);
        $this->assertSame(200, $this->api('/programs', $token)->status(), 'Revoking needs the tick.');
        $this->adminPost('/manage/api-tokens/' . $id . '/revoke', ['confirm' => '1']);
        $this->assertSame(401, $this->api('/programs', $token)->status());

        // Unknown abilities and missing choices are refused.
        $before = ApiToken::count();
        $this->adminPost('/manage/api-tokens', ['name' => 'Sneaky', 'abilities' => ['everything:write'], 'expires' => '90']);
        $this->adminPost('/manage/api-tokens', ['name' => 'Empty', 'expires' => '90']);
        $this->assertSame($before, ApiToken::count());
    }

    public function testOnlyTheOwnerOpensTokensAndOriginsAreChecked(): void
    {
        $this->signIn('editor');
        $this->assertSame(403, App::instance()->handle(Request::create('GET', '/manage/api-tokens'))->status());

        $_SESSION = [];
        $this->signIn('owner');
        $values = Setting::allValues();
        $values['api_allowed_origins'] = "https://Partner.example/some/page\nhttps://partner.example";
        $this->adminPost('/manage/settings', $values);
        $this->assertSame('https://partner.example', Setting::allValues()['api_allowed_origins']);

        $values['api_allowed_origins'] = 'partner dot example';
        $this->adminPost('/manage/settings', $values);
        $this->assertSame('https://partner.example', Setting::allValues()['api_allowed_origins']);
    }
}
