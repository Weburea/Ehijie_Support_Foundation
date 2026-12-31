<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Models\Post;
use App\Models\Program;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\User;
use App\Services\ImageUploader;
use App\Services\Mailer;
use App\Services\Settings;
use Core\App;
use Core\Database;
use Core\Request;
use Core\Response;
use Core\Session;
use PHPUnit\Framework\TestCase;

/**
 * Step 11: search tags, link previews, Schema.org data, sitemap and robots,
 * cookie consent, and redirects when an address changes. The plan's check
 * (Google's Rich Results Test and a real WhatsApp preview) needs the site on
 * a public address; these tests cover everything those tools read.
 */
final class SeoTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        Mailer::$sent = [];
        Database::connection()->exec('DELETE FROM login_attempts');
        foreach (glob(base_path('storage/cache/throttle/*')) ?: [] as $file) {
            unlink($file);
        }
        // Contact details start as dummies, whatever earlier tests changed.
        Database::connection()->exec("UPDATE settings SET is_placeholder = 1 WHERE `key` IN ('contact_email', 'phone', 'whatsapp', 'address', 'youtube', 'facebook', 'instagram', 'linkedin', 'tiktok', 'x', 'registration_number')");
        Setting::put('google_analytics_id', '');
        Setting::put('meta_pixel_id', '');
        Settings::flush();
        App::instance()->setConfig('app.env', 'production');
    }

    protected function tearDown(): void
    {
        App::instance()->setConfig('app.env', 'testing');
        Setting::put('google_analytics_id', '');
        Setting::put('meta_pixel_id', '');
        Settings::flush();
    }

    /**
     * @param array<string, string> $cookies
     */
    private function get(string $uri, array $cookies = []): Response
    {
        return App::instance()->handle(Request::create('GET', $uri, [], [], [], [], $cookies));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function post(string $uri, array $data = []): Response
    {
        return App::instance()->handle(Request::create('POST', $uri, $data + ['_token' => Session::token()]));
    }

    private static function meta(string $html, string $attribute, string $name): ?string
    {
        return preg_match('/<meta ' . $attribute . '="' . preg_quote($name, '/') . '" content="([^"]*)">/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : null;
    }

    /**
     * @return list<array<string, mixed>> The Schema.org nodes on the page.
     */
    private static function graph(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        self::assertCount(1, $m[1], 'One JSON-LD block per page.');
        $data = json_decode($m[1][0], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('https://schema.org', $data['@context']);

        return $data['@graph'];
    }

    /**
     * @param list<array<string, mixed>> $graph
     * @return list<array<string, mixed>>
     */
    private static function ofType(array $graph, string $type): array
    {
        return array_values(array_filter($graph, static fn (array $node): bool => ($node['@type'] ?? '') === $type));
    }

    // Head tags --------------------------------------------------------

    public function testEveryPublicPageHasSearchAndSharingTags(): void
    {
        $pages = ['/', '/about', '/services', '/programs', '/programs/widows-heart', '/events', '/events/opoji-community-christmas-outreach-2026',
            '/gallery', '/gallery/opoji-christmas-outreach-2026', '/news', '/get-involved', '/contact', '/privacy', '/terms', '/cookies'];

        foreach ($pages as $uri) {
            $html = $this->get($uri)->body();

            $this->assertSame(1, substr_count($html, '<title>'), $uri);
            $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), $uri . ': one H1');
            $description = (string) self::meta($html, 'name', 'description');
            $this->assertNotSame('', $description, $uri);
            $this->assertLessThanOrEqual(155, mb_strlen($description), $uri);
            $this->assertSame('index, follow, max-image-preview:large', self::meta($html, 'name', 'robots'), $uri);
            $this->assertMatchesRegularExpression('#<link rel="canonical" href="https?://[^"]+">#', $html, $uri);
            $this->assertSame('NG', self::meta($html, 'name', 'geo.region'), $uri);
            $this->assertNull(self::meta($html, 'name', 'geo.placename'), $uri . ': the address is still a dummy');

            foreach (['og:title', 'og:description', 'og:url', 'og:image', 'og:image:alt', 'og:site_name'] as $tag) {
                $this->assertNotEmpty(self::meta($html, 'property', $tag), $uri . ' ' . $tag);
            }
            $this->assertSame('en_NG', self::meta($html, 'property', 'og:locale'), $uri);
            $this->assertSame('summary_large_image', self::meta($html, 'name', 'twitter:card'), $uri);
            $this->assertStringContainsString('rel="manifest"', $html, $uri);
            $this->assertStringContainsString('rel="apple-touch-icon"', $html, $uri);

            $graph = self::graph($html);
            $this->assertCount(1, self::ofType($graph, 'NGO'), $uri);
            $this->assertCount(1, self::ofType($graph, 'WebSite'), $uri);
            $this->assertCount($uri === '/' ? 0 : 1, self::ofType($graph, 'BreadcrumbList'), $uri);
        }

        $home = $this->get('/')->body();
        $this->assertStringContainsString('<title>Ehijie Ebhodaghe Love Support Foundation | Think Big, Act Positive</title>', $home);
        $this->assertStringEndsWith('/assets/brand/share.jpg', (string) self::meta($home, 'property', 'og:image'));
        $this->assertSame('1200', self::meta($home, 'property', 'og:image:width'));
        $this->assertSame('630', self::meta($home, 'property', 'og:image:height'));

        $event = $this->get('/events/opoji-community-christmas-outreach-2026')->body();
        $crumbs = self::ofType(self::graph($event), 'BreadcrumbList')[0]['itemListElement'];
        $this->assertSame(['Home', 'Events', 'Opoji Community Christmas Outreach 2026'], array_column($crumbs, 'name'));
    }

    public function testNothingIsIndexedOutsideTheLiveSite(): void
    {
        App::instance()->setConfig('app.env', 'staging');

        $this->assertSame('noindex, nofollow', self::meta($this->get('/')->body(), 'name', 'robots'));
        $robots = $this->get('/robots.txt');
        $this->assertStringContainsString("Disallow: /\n", $robots->body());
        $this->assertStringNotContainsString('Sitemap:', $robots->body());
    }

    // Structured data --------------------------------------------------

    public function testStructuredDataNeverShowsDummiesOrUnverifiedClaims(): void
    {
        $graph = self::graph($this->get('/')->body());
        $ngo = self::ofType($graph, 'NGO')[0];

        $this->assertSame('Ehijie Ebhodaghe Love Support Foundation', $ngo['name']);
        $this->assertSame('Think Big, Act Positive', $ngo['slogan']);
        $this->assertSame(['@type' => 'Country', 'name' => 'Nigeria'], $ngo['areaServed']);
        foreach (['email', 'telephone', 'address', 'sameAs', 'taxID', 'identifier', 'aggregateRating', 'foundingDate'] as $field) {
            $this->assertArrayNotHasKey($field, $ngo, $field);
        }
        $json = json_encode($graph, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('example.org', $json);
        $this->assertStringNotContainsString('000 0000', $json);

        // Once a detail is confirmed in Settings, it appears.
        Setting::put('phone', '+234 803 123 4567');
        Setting::put('facebook', 'https://www.facebook.com/example-foundation');
        Settings::flush();
        $ngo = self::ofType(self::graph($this->get('/')->body()), 'NGO')[0];
        $this->assertSame('+234 803 123 4567', $ngo['telephone']);
        $this->assertSame(['https://www.facebook.com/example-foundation'], $ngo['sameAs']);
        Setting::put('facebook', '');
    }

    public function testEventsShowOnlyConfirmedTimesAndVenues(): void
    {
        $confirmed = self::ofType(self::graph($this->get('/events/opoji-community-christmas-outreach-2026')->body()), 'Event')[0];
        $this->assertSame('2026-12-18T15:00:00+01:00', $confirmed['startDate']);
        $this->assertSame('Iki Opoji Town Hall', $confirmed['location']['name']);
        $this->assertSame('Opoji', $confirmed['location']['address']['addressLocality']);
        $this->assertSame('https://schema.org/OfflineEventAttendanceMode', $confirmed['eventAttendanceMode']);
        $this->assertSame(['@id' => url('/') . '#organization'], $confirmed['organizer']);

        $unconfirmed = self::ofType(self::graph($this->get('/events/christmas-outreach-2025')->body()), 'Event')[0];
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $unconfirmed['startDate'], 'Date only while the time is not confirmed.');
        // The venue is not confirmed, so only the town is given.
        $this->assertSame('Uromi', $unconfirmed['location']['name']);
        $this->assertSame('Uromi', $unconfirmed['location']['address']['addressLocality']);

        $id = Event::adminSave(null, ['title' => 'Unknown Place Event', 'slug' => 'unknown-place-event', 'starts_at' => '2027-03-01 00:00:00', 'venue_confirmed' => 0, 'time_confirmed' => 0]);
        try {
            $unknown = self::ofType(self::graph($this->get('/events/unknown-place-event')->body()), 'Event')[0];
            $this->assertSame('Venue to be confirmed', $unknown['location']['name']);
            $this->assertArrayNotHasKey('addressLocality', $unknown['location']['address']);
        } finally {
            Event::adminDelete($id);
        }
    }

    public function testNewsAndVideosHaveTheirOwnTypes(): void
    {
        $id = Post::adminSave(null, [
            'title' => 'Seo Test Story',
            'slug' => 'seo-test-story',
            'excerpt' => 'A short story for the test.',
            'body' => '<p>Story text.</p>',
            'published_at' => date('Y-m-d H:i:s', strtotime('-1 hour')),
        ]);
        $html = $this->get('/news/seo-test-story')->body();
        $this->assertSame('article', self::meta($html, 'property', 'og:type'));
        $this->assertNotNull(self::meta($html, 'property', 'article:published_time'));
        $article = self::ofType(self::graph($html), 'NewsArticle')[0];
        $this->assertSame('Seo Test Story', $article['headline']);
        $this->assertNotEmpty($article['datePublished']);
        Post::adminDelete($id);

        $album = Album::findPublishedBySlug('opoji-christmas-outreach-2026');
        $videoId = Album::addVideo((int) $album['id'], 'Outreach highlights', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', false);
        $videos = self::ofType(self::graph($this->get('/gallery/opoji-christmas-outreach-2026')->body()), 'VideoObject');
        $this->assertCount(1, $videos);
        $this->assertSame('https://www.youtube.com/embed/dQw4w9WgXcQ', $videos[0]['embedUrl']);
        $this->assertNotEmpty($videos[0]['uploadDate']);
        $this->assertNotEmpty($videos[0]['thumbnailUrl']);
        Album::deleteVideo((int) $album['id'], $videoId);
    }

    public function testAPageWithAPhotoSharesItAtTwelveHundredBySixThirty(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        $image = imagecreatetruecolor(1600, 1200);
        imagefill($image, 0, 0, imagecolorallocate($image, 15, 74, 51));
        imagejpeg($image, $path);
        $mediaId = ImageUploader::store($path, 'share-test.jpg', 'Volunteers sharing food at an outreach', 'top', null);
        $program = Program::findPublishedBySlug('widows-heart');
        Program::adminSave((int) $program['id'], ['image_id' => $mediaId]);

        $html = $this->get('/programs/widows-heart')->body();
        $url = (string) self::meta($html, 'property', 'og:image');
        $this->assertMatchesRegularExpression('#/uploads/share/' . $mediaId . '-[a-f0-9]{10}\.jpg$#', $url);
        $this->assertSame('Volunteers sharing food at an outreach', self::meta($html, 'property', 'og:image:alt'));
        $file = base_path('public/uploads/share/' . basename($url));
        $this->assertSame([1200, 630], array_slice(getimagesize($file) ?: [], 0, 2));

        Program::adminSave((int) $program['id'], ['image_id' => $program['image_id']]);
        unlink($file);
        foreach (Media::find($mediaId)['sizes'] as $size) {
            @unlink(base_path('public/' . $size));
        }
    }

    // Sitemap ----------------------------------------------------------

    public function testTheSitemapListsPublishedPagesOnly(): void
    {
        Event::adminSave(null, ['title' => 'Hidden Draft Event', 'slug' => 'hidden-draft-event', 'starts_at' => '2027-05-01 10:00:00', 'status' => 'scheduled', 'is_published' => 0]);

        $response = $this->get('/sitemap.xml');
        $this->assertStringContainsString('application/xml', (string) $response->header('Content-Type'));
        $xml = simplexml_load_string($response->body());
        $this->assertNotFalse($xml);
        $locations = array_map('strval', iterator_to_array($xml->url->loc ?? [], false));
        $all = $response->body();

        $this->assertStringContainsString(url('/events/opoji-community-christmas-outreach-2026'), $all);
        $this->assertStringContainsString(url('/programs/widows-heart'), $all);
        $this->assertStringContainsString(url('/gallery/opoji-christmas-outreach-2026'), $all);
        $this->assertStringContainsString('<lastmod>', $all);
        $this->assertStringNotContainsString('hidden-draft-event', $all);
        $this->assertStringNotContainsString('/manage', $all);
        $this->assertStringNotContainsString('styleguide', $all);
        $this->assertNotEmpty($locations);

        $robots = $this->get('/robots.txt')->body();
        $this->assertStringContainsString('Sitemap: ' . url('/sitemap.xml'), $robots);
        $this->assertStringContainsString('Disallow: /api/', $robots);
    }

    // Cookies: the step 11 check --------------------------------------

    public function testNoTrackerLoadsBeforeConsent(): void
    {
        Setting::put('google_analytics_id', 'G-TEST12345');
        Setting::put('meta_pixel_id', '123456789012345');
        Settings::flush();

        $first = $this->get('/');
        $html = $first->body();
        $this->assertStringNotContainsString('G-TEST12345', $html);
        $this->assertStringNotContainsString('123456789012345', $html);
        $this->assertDoesNotMatchRegularExpression('#src="[^"]*tracking[^"]*\.js"#', $html);
        $this->assertStringNotContainsString('ef-analytics', $html);
        $this->assertStringNotContainsString('googletagmanager', (string) $first->header('Content-Security-Policy'));
        $this->assertStringNotContainsString('facebook', (string) $first->header('Content-Security-Policy'));
        $this->assertStringNotContainsString('data-marketing', $html);

        // The banner offers three choices with equal weight.
        $this->assertStringContainsString('Cookies on this website', $html);
        preg_match_all('/class="(btn h-full min-h-11 w-full[^"]*)"[^>]*>(Accept all|Reject all|Choose)</', $html, $m);
        $this->assertSame(['Accept all', 'Reject all', 'Choose'], $m[2]);
        $this->assertCount(1, array_unique($m[1]), 'All three buttons look the same.');

        // Reject all: no banner, still no trackers.
        $rejected = $this->post('/cookies/consent', ['choice' => 'none', 'back' => '/about']);
        $this->assertSame(303, $rejected->status());
        $this->assertStringEndsWith('/about', (string) $rejected->header('Location'));
        $cookie = $rejected->cookies()['ef_consent'];
        $this->assertTrue($cookie['http_only']);
        $this->assertGreaterThan(time() + 364 * 86400, $cookie['expires']);
        $after = $this->get('/', ['ef_consent' => $cookie['value']])->body();
        $this->assertStringNotContainsString('Cookies on this website', $after);
        $this->assertStringNotContainsString('G-TEST12345', $after);

        // Analytics only.
        $analytics = $this->post('/cookies/consent', ['choice' => 'custom', 'analytics' => '1', 'back' => '/'])->cookies()['ef_consent']['value'];
        $page = $this->get('/', ['ef_consent' => $analytics]);
        $this->assertStringContainsString('<meta name="ef-analytics" content="G-TEST12345">', $page->body());
        $this->assertStringNotContainsString('ef-pixel', $page->body());
        $this->assertStringContainsString('https://www.googletagmanager.com', (string) $page->header('Content-Security-Policy'));
        $this->assertStringNotContainsString('connect.facebook.net', (string) $page->header('Content-Security-Policy'));

        // Accept all: both, and YouTube plays without asking.
        $all = $this->post('/cookies/consent', ['choice' => 'all', 'back' => '/'])->cookies()['ef_consent']['value'];
        $page = $this->get('/', ['ef_consent' => $all]);
        $this->assertStringContainsString('<meta name="ef-pixel" content="123456789012345">', $page->body());
        $this->assertStringContainsString('<html lang="en-NG" data-marketing="1">', $page->body());
        $this->assertStringContainsString('https://connect.facebook.net', (string) $page->header('Content-Security-Policy'));
        $this->assertMatchesRegularExpression('#<script type="module" src="[^"]*tracking[^"]*\.js"></script>#', $page->body());
    }

    public function testTheChoiceIsAskedAgainAfterTwelveMonthsOrAPolicyChange(): void
    {
        $value = $this->post('/cookies/consent', ['choice' => 'all', 'back' => '/'])->cookies()['ef_consent']['value'];
        parse_str($value, $parts);
        $this->assertStringNotContainsString('Cookies on this website', $this->get('/', ['ef_consent' => $value])->body());

        $old = http_build_query(['v' => $parts['v'], 'a' => 1, 'm' => 1, 't' => time() - 366 * 86400]);
        $this->assertStringContainsString('Cookies on this website', $this->get('/', ['ef_consent' => $old])->body(), 'Older than 12 months');

        Database::connection()->exec("UPDATE pages SET updated_at = DATE_ADD(NOW(), INTERVAL 1 MINUTE) WHERE `key` = 'cookies'");
        $this->assertStringContainsString('Cookies on this website', $this->get('/', ['ef_consent' => $value])->body(), 'The policy changed');

        $this->assertStringContainsString('Cookies on this website', $this->get('/', ['ef_consent' => 'garbage'])->body());
    }

    public function testTheCookiePageLetsPeopleChangeTheirMind(): void
    {
        $html = $this->get('/cookies')->body();
        $this->assertStringContainsString('id="choices"', $html);
        $this->assertStringContainsString('You have not made a choice yet', $html);
        $this->assertStringContainsString('href="' . url('/cookies#choices') . '"', $this->get('/about')->body(), 'Footer link');

        $value = $this->post('/cookies/consent', ['choice' => 'custom', 'marketing' => '1', 'back' => '/cookies#choices'])->cookies()['ef_consent']['value'];
        $html = $this->get('/cookies', ['ef_consent' => $value])->body();
        $this->assertStringContainsString('Saved on', $html);
        $this->assertMatchesRegularExpression('/id="page-cookie-marketing"[^>]*checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="page-cookie-analytics"[^>]*checked/', $html);

        // The return address cannot send people to another website.
        foreach (['//evil.example/x', 'https://evil.example', '/\\evil.example'] as $back) {
            $location = (string) $this->post('/cookies/consent', ['choice' => 'none', 'back' => $back])->header('Location');
            $this->assertSame(url('/'), $location, $back);
        }
    }

    // Addresses --------------------------------------------------------

    public function testAChangedAddressRedirectsPermanently(): void
    {
        $email = 'editor.' . bin2hex(random_bytes(4)) . '@example.org';
        User::create('Seo Editor', $email, 'a long test password', 'editor');
        $this->get('/manage/login');
        $this->post('/manage/login', ['email' => $email, 'password' => 'a long test password']);
        preg_match('/\b(\d{6})\b/', (string) end(Mailer::$sent)['text'], $m);
        $this->post('/manage/two-factor', ['code' => $m[1]]);

        $id = Event::adminSave(null, ['title' => 'Moving Event', 'slug' => 'moving-event', 'starts_at' => '2027-06-01 10:00:00', 'status' => 'scheduled', 'is_published' => 1]);
        $this->assertStringContainsString('name="seo_image_id"', $this->get('/manage/events/' . $id . '/edit')->body(), 'Share picture picker');

        $this->post('/manage/events/' . $id, ['title' => 'Moving Event', 'slug' => 'moved-event', 'starts_at' => '2027-06-01T10:00', 'status' => 'scheduled', 'is_published' => '1']);
        $old = $this->get('/events/moving-event?ref=whatsapp');
        $this->assertSame(301, $old->status());
        $this->assertSame(url('/events/moved-event') . '?ref=whatsapp', $old->header('Location'));
        $this->assertSame(200, $this->get('/events/moved-event')->status());

        // Changing it back makes no loop, and there are no chains.
        $this->post('/manage/events/' . $id, ['title' => 'Moving Event', 'slug' => 'moving-event', 'starts_at' => '2027-06-01T10:00', 'status' => 'scheduled', 'is_published' => '1']);
        $this->assertSame(200, $this->get('/events/moving-event')->status());
        $this->assertSame(url('/events/moving-event'), $this->get('/events/moved-event')->header('Location'));
        $this->assertNull(Redirect::forPath('/events/moving-event'));

        $this->assertSame(404, $this->get('/events/never-existed')->status());
    }
}
