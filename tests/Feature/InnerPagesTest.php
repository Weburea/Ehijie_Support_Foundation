<?php

declare(strict_types=1);

namespace Tests\Feature;

use Core\App;
use Core\Request;
use Core\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Step 7 check: inner pages load from the seeded test database, and empty
 * states look deliberate.
 */
final class InnerPagesTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    private function get(string $uri): Response
    {
        return App::instance()->handle(Request::create('GET', $uri));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function pages(): array
    {
        return [
            'about' => ['/about', 'Our values'],
            'services' => ['/services', 'Who we help'],
            'service' => ['/services/humanitarian-love-and-social-support', 'What this pillar covers'],
            'programs' => ['/programs', 'Help a planned program begin'],
            'program' => ['/programs/widows-heart', 'This program is running.'],
            'planned program' => ['/programs/rural-community-development', 'This program is planned.'],
            'events' => ['/events', 'No event is scheduled yet'],
            'event' => ['/events/opoji-community-christmas-outreach-2026', 'Friday 18 December 2026, 3:00 pm'],
            'gallery' => ['/gallery', 'Christmas Outreach 2025'],
            'album' => ['/gallery/christmas-outreach-2024', 'Photos are on their way'],
            'news' => ['/news', 'The first stories are being written'],
            'privacy' => ['/privacy', 'Nigeria Data Protection Act 2023'],
            'terms' => ['/terms', 'Federal Republic of Nigeria'],
            'cookies' => ['/cookies', 'efsession'],
        ];
    }

    #[DataProvider('pages')]
    public function testPageLoadsWithOneHeadingAndItsContent(string $uri, string $expected): void
    {
        $response = $this->get($uri);
        $body = $response->body();

        $this->assertSame(200, $response->status(), $uri);
        $this->assertSame(1, substr_count($body, '<h1'), "{$uri} should have one h1");
        $this->assertStringContainsString($expected, $body);
        $this->assertStringContainsString('aria-label="Breadcrumb"', $body);
        $this->assertStringNotContainsStringIgnoringCase('registered', $body);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function missing(): array
    {
        return [
            'service' => ['/services/nope'],
            'program' => ['/programs/nope'],
            'event' => ['/events/nope'],
            'album' => ['/gallery/nope'],
            'news story' => ['/news/nope'],
            'news category' => ['/news?category=nope'],
        ];
    }

    #[DataProvider('missing')]
    public function testUnknownSlugsShowThe404Page(string $uri): void
    {
        $response = $this->get($uri);

        $this->assertSame(404, $response->status());
        $this->assertStringContainsString('We could not find that page', $response->body());
    }

    public function testVenueShowsAndAnUnknownVenueSaysSo(): void
    {
        $body = $this->get('/events/opoji-community-christmas-outreach-2026')->body();

        $this->assertStringContainsString('Iki Opoji Town Hall, Opoji', $body);

        // The 2025 venue is not known, only the town.
        $body = $this->get('/events/christmas-outreach-2025')->body();
        $this->assertStringContainsString('Uromi', $body);
        $this->assertStringNotContainsString('Venue to be confirmed', $body);

        $this->assertSame('Venue to be confirmed', event_place(['venue' => 'A Hall', 'venue_confirmed' => 0, 'address' => '']));
    }

    public function testAnAlbumWithOnlyAKnownYearShowsTheYear(): void
    {
        $index = $this->get('/gallery')->body();
        $this->assertStringContainsString('Visit to Little Saints Orphanage Home', $index);
        $this->assertStringNotContainsString('January 2024', $index);

        $album = $this->get('/gallery/little-saints-orphanage-visit-2024')->body();
        $this->assertStringContainsString('<p class="eyebrow mt-6 text-love">2024</p>', $album);
    }

    public function testHomeLinksTheDivineVisionToTheAboutPage(): void
    {
        $home = $this->get('/')->body();
        $this->assertStringContainsString('established by God to bring hope and the love of Christ', $home);
        $this->assertStringContainsString('href="' . url('/about#calling') . '"', $home);

        $about = $this->get('/about')->body();
        $this->assertStringContainsString('id="calling"', $about);
        $this->assertStringContainsString('To eradicate poverty in Africa.', $about);
        $this->assertStringContainsString('To God be all the glory.', $about);
    }

    public function testLegalPagesListTheirSectionsAndLinkWithinTheSite(): void
    {
        $body = $this->get('/privacy')->body();

        $this->assertStringContainsString('aria-label="On this page"', $body);
        $this->assertStringContainsString('id="section-1"', $body);
        $this->assertStringContainsString('href="' . url('/contact') . '"', $body);
        $this->assertStringNotContainsString('href="/contact"', $body);
        // The policy text itself has no gaps left to fill in.
        $policy = substr($body, (int) strpos($body, 'legal-text'));
        $policy = substr($policy, 0, (int) strpos($policy, '</section>'));
        $this->assertStringNotContainsString('[', strip_tags($policy));
    }

    public function testRichTextIsCleanedBeforePrinting(): void
    {
        $clean = rich_text('<p onclick="x()">Hi</p><script>alert(1)</script><a href="javascript:alert(1)">x</a><ul><li>ok</li></ul>');

        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('<li>ok</li>', $clean);
    }

    public function testEventCalendarFileDownloads(): void
    {
        $response = $this->get('/events/opoji-community-christmas-outreach-2026/calendar.ics');

        $this->assertSame(200, $response->status());
        $this->assertStringStartsWith('text/calendar', (string) $response->header('Content-Type'));
        $this->assertStringContainsString('BEGIN:VEVENT', $response->body());
        $this->assertStringContainsString('DTSTART:20261218T140000Z', $response->body());
    }

    public function testPlannedProgramsShowNoPhotosOfWorkNotDone(): void
    {
        $body = $this->get('/programs/orphans-and-vulnerable-children')->body();

        $this->assertStringNotContainsString('uploads/', $body);
        $this->assertStringNotContainsString('id="program-events"', $body);
    }
}
