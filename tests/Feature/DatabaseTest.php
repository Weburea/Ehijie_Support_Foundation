<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Event;
use App\Models\ImpactStat;
use App\Models\Milestone;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Services\Settings;
use Core\Database;
use Core\Migrator;
use Core\Seeder;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Step 3 check: a fresh migrate and seed runs cleanly. Uses ehijie_foundation_test.
 */
final class DatabaseTest extends TestCase
{
    private static PDO $db;

    public static function setUpBeforeClass(): void
    {
        try {
            Database::createIfMissing();
            self::$db = Database::connection();
        } catch (PDOException $e) {
            self::markTestSkipped('MySQL is not running: ' . $e->getMessage());
        }

        (new Migrator(self::$db, base_path('database/migrations')))->fresh();
        (new Seeder(self::$db, base_path('database/seeds')))->run();
        Settings::flush();
    }

    public static function tearDownAfterClass(): void
    {
        Settings::flush();
    }

    private function rows(string $table): int
    {
        return (int) self::$db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    }

    public function testEveryTableIsCreatedIncludingSwitchedOffPaymentTables(): void
    {
        $tables = self::$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        foreach ([
            'users', 'login_attempts', 'media', 'settings', 'pages', 'redirects', 'services', 'programs',
            'events', 'event_registrations', 'categories', 'posts', 'albums', 'album_photos', 'videos',
            'milestones', 'impact_stats', 'team_members', 'testimonials', 'partners', 'submissions',
            'subscribers', 'email_queue', 'donors', 'donations', 'payment_events', 'api_tokens', 'migrations',
        ] as $table) {
            $this->assertContains($table, $tables);
        }
    }

    public function testSeedsTheFoundationsContent(): void
    {
        $this->assertSame(2, $this->rows('services'));
        $this->assertSame(6, $this->rows('programs'));
        $this->assertSame(2, $this->rows('events'));
        $this->assertSame(4, $this->rows('albums'));
        $this->assertSame(4, $this->rows('milestones'));
        $this->assertSame(5, $this->rows('pages'));
    }

    public function testNothingIsInventedOrSwitchedOn(): void
    {
        foreach (['impact_stats', 'posts', 'testimonials', 'partners', 'users', 'donors', 'donations', 'payment_events', 'api_tokens'] as $table) {
            $this->assertSame(0, $this->rows($table), "{$table} should start empty");
        }
        $this->assertSame([], ImpactStat::published());
        $this->assertSame([], Post::latest());
    }

    public function testProgramStatusesAreHonest(): void
    {
        $statuses = array_column(Program::published(), 'status', 'slug');

        $this->assertSame('active', $statuses['widows-heart']);
        $this->assertSame('yearly', $statuses['christmas-love-and-hope-outreach']);
        $this->assertSame('planned', $statuses['orphans-and-vulnerable-children']);
        $this->assertSame('planned', $statuses['women-and-widows-economic-empowerment']);
        $this->assertSame('planned', $statuses['rural-community-development']);
        $this->assertSame('to_confirm', $statuses['jeffwise-african-youth-digital-initiative']);
        $this->assertSame('Active, yearly', Program::statusLabel('yearly'));
    }

    public function testModelsFindPublishedContent(): void
    {
        $this->assertSame(
            ['humanitarian-love-and-social-support', 'digital-innovation-and-youth-empowerment'],
            array_column(Service::published(), 'slug'),
        );
        $this->assertSame('Humanitarian Love and Social Support', Program::findPublishedBySlug('widows-heart')['service_title']);
        $this->assertNull(Program::findPublishedBySlug('does-not-exist'));

        $service = Service::findPublishedBySlug('humanitarian-love-and-social-support');
        $this->assertCount(5, Program::forService((int) $service['id']));
    }

    public function testThereIsNoUpcomingEventAndTheLatestOutreachIsOpoji(): void
    {
        $this->assertNull(Event::next());
        $latest = Event::latestPast();

        $this->assertSame('opoji-community-christmas-outreach-2026', $latest['slug']);
        $this->assertSame('2026-12-18 15:00:00', $latest['starts_at']);
        $this->assertSame('Iki Opoji Town Hall', $latest['venue']);
        $this->assertSame('christmas-outreach-2025', Event::past()[1]['slug']);
    }

    public function testTimelineReadsOldestFirstWithKnownPrecision(): void
    {
        $timeline = Milestone::timeline();

        $this->assertSame(['2024-01-01', '2024-12-01', '2025-12-20', '2026-12-18'], array_column($timeline, 'happened_on'));
        $this->assertSame('2024', Milestone::formatDate($timeline[0]['happened_on'], $timeline[0]['date_precision']));
        $this->assertSame('December 2024', Milestone::formatDate($timeline[1]['happened_on'], $timeline[1]['date_precision']));
        $this->assertSame('18 December 2026', Milestone::formatDate($timeline[3]['happened_on'], $timeline[3]['date_precision']));
        $this->assertSame('little-saints-orphanage-visit-2024', $timeline[0]['album_slug']);
        $this->assertSame('christmas-outreach-2024', $timeline[1]['album_slug']);
        $this->assertCount(4, Album::published());
    }

    public function testAlbumsShowOnlyTheKnownPartOfTheirDate(): void
    {
        $precision = array_column(Album::published(), 'date_precision', 'slug');

        $this->assertSame('day', $precision['christmas-outreach-2025']);
        $this->assertSame('month', $precision['christmas-outreach-2024']);
        $this->assertSame('year', $precision['little-saints-orphanage-visit-2024']);
        $this->assertSame('', known_date(null));
        $this->assertSame('2024', known_date('2024-01-01', 'year'));
    }

    public function testPagesHoldProfileText(): void
    {
        $about = Page::fields('about');

        $this->assertSame('A world where love restores dignity, opportunity transforms lives and every generation has the power to thrive.', $about['vision']);
        $this->assertCount(10, $about['values']);
        $this->assertSame('Love in action. Hope for humanity.', Page::fields('home')['hero_heading']);
        $this->assertSame(1, (int) Page::findByKey('privacy')['needs_review']);
    }

    public function testDummySettingsAreFlaggedAndRead(): void
    {
        $placeholders = array_column(Setting::placeholders(), 'key');

        $this->assertContains('phone', $placeholders);
        $this->assertContains('contact_email', $placeholders);
        $this->assertNotContains('site_name', $placeholders);
        $this->assertSame('info@example.org', Settings::get('contact_email'));
        $this->assertSame('', Settings::get('registration_number'));
    }

    public function testOnlyConfirmedTrusteesArePublished(): void
    {
        $this->assertSame(
            ['Ehijie Jeffrey Ebhodaghe', 'Ebhodaghe Lydia Ehinon'],
            array_column(TeamMember::published(), 'name'),
        );
    }

    public function testRegistrationIsNeverClaimed(): void
    {
        $text = '';
        foreach (['pages' => 'fields', 'services' => 'summary', 'programs' => 'body', 'events' => 'summary'] as $table => $column) {
            $text .= implode(' ', self::$db->query("SELECT `{$column}` FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN));
        }

        $this->assertStringNotContainsStringIgnoringCase('registered', $text);
    }

    public function testRollbackThenMigrateAgainRunsCleanly(): void
    {
        $migrator = new Migrator(self::$db, base_path('database/migrations'));
        $files = count(glob(base_path('database/migrations/*.php')) ?: []);

        $this->assertCount($files, $migrator->ran());
        $this->assertCount($files, $migrator->rollback());
        $this->assertSame(['migrations'], self::$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
        $this->assertCount($files, $migrator->migrate());
        $this->assertSame([], $migrator->migrate());

        (new Seeder(self::$db, base_path('database/seeds')))->run();
        $this->assertSame(6, $this->rows('programs'));
    }
}
