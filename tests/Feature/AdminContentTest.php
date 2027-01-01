<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Event;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Mailer;
use Core\App;
use Core\Database;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\UploadedFile;
use PHPUnit\Framework\TestCase;

/**
 * Step 5 check: an editor adds an event through the admin and it shows on the
 * website. Also covers every content menu, the inbox, subscribers, pages,
 * settings, the gallery and who may open what.
 */
final class AdminContentTest extends TestCase
{
    private const PASSWORD = 'a long test password';

    protected function setUp(): void
    {
        $_SESSION = [];
        Mailer::$sent = [];
        Database::connection()->exec('DELETE FROM login_attempts');
        foreach (glob(base_path('storage/cache/throttle/*')) ?: [] as $file) {
            unlink($file);
        }
    }

    private function get(string $uri): Response
    {
        return App::instance()->handle(Request::create('GET', $uri));
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $files
     */
    private function post(string $uri, array $data = [], array $files = []): Response
    {
        return App::instance()->handle(Request::create('POST', $uri, $data + ['_token' => Session::token()], [], [], $files));
    }

    private function signIn(string $role): int
    {
        $email = $role . '.' . bin2hex(random_bytes(4)) . '@example.org';
        $id = User::create(ucfirst($role) . ' Person', $email, self::PASSWORD, $role);
        $this->get('/manage/login');
        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        foreach (array_reverse(Mailer::$sent) as $message) {
            if ($message['to'] === $email && preg_match('/\b(\d{6})\b/', $message['text'], $m)) {
                $this->post('/manage/two-factor', ['code' => $m[1]]);

                return $id;
            }
        }
        $this->fail('No sign-in code was emailed.');
    }

    private function photo(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        $image = imagecreatetruecolor(900, 600);
        imagefill($image, 0, 0, imagecolorallocate($image, 47, 107, 63));
        imagejpeg($image, $path);

        return UploadedFile::local($path, $name);
    }

    // The step 5 check -------------------------------------------------

    public function testAnEditorAddsAnEventThatShowsOnTheWebsite(): void
    {
        $this->signIn('editor');

        $form = $this->get('/manage/events/create');
        $this->assertSame(200, $form->status());
        $this->assertStringContainsString('name="starts_at"', $form->body());
        $this->assertStringContainsString('type="datetime-local"', $form->body());

        $starts = date('Y-m-d\TH:i', strtotime('+20 days 10:00'));
        $response = $this->post('/manage/events', [
            'title' => 'Back to School Drive',
            'starts_at' => $starts,
            'time_confirmed' => '1',
            'status' => 'scheduled',
            'venue' => 'Community hall',
            'venue_confirmed' => '0',
            'summary' => 'School bags and books for children in the community.',
            'is_published' => '1',
        ]);
        $this->assertSame(303, $response->status());
        $this->assertMatchesRegularExpression('#/manage/events/\d+/edit$#', (string) $response->header('Location'));

        $event = Event::findPublishedBySlug('back-to-school-drive');
        $this->assertNotNull($event);
        $this->assertSame(date('Y-m-d H:i:s', strtotime($starts)), $event['starts_at']);

        $page = $this->get('/events/back-to-school-drive');
        $this->assertSame(200, $page->status());
        $this->assertStringContainsString('Back to School Drive', $page->body());
        $this->assertStringContainsString('Back to School Drive', $this->get('/events')->body());

        // A second event with the same name gets its own address.
        $this->post('/manage/events', ['title' => 'Back to School Drive', 'starts_at' => $starts, 'status' => 'scheduled', 'is_published' => '1']);
        $this->assertNotNull(Event::findPublishedBySlug('back-to-school-drive-2'));
    }

    public function testAnEventCannotEndBeforeItStarts(): void
    {
        $this->signIn('editor');

        $this->post('/manage/events', [
            'title' => 'Backwards Event',
            'starts_at' => '2027-03-10T12:00',
            'ends_at' => '2027-03-10T09:00',
            'status' => 'scheduled',
        ]);

        $form = $this->get('/manage/events/create')->body();
        $this->assertStringContainsString('Backwards Event', $form, 'What was typed is kept.');
        $this->assertNull(Event::findPublishedBySlug('backwards-event'));
        $this->assertSame(0, Event::adminSearch('Backwards Event')['total']);
    }

    public function testEveryContentMenuOpensForAnEditor(): void
    {
        $this->signIn('editor');

        foreach (['programs', 'pillars', 'events', 'news', 'timeline', 'impact', 'gallery', 'pages', 'media'] as $menu) {
            $this->assertSame(200, $this->get('/manage/' . $menu)->status(), $menu);
            if ($menu !== 'pages' && $menu !== 'media') {
                $this->assertSame(200, $this->get('/manage/' . $menu . '/create')->status(), $menu . '/create');
            }
        }
        foreach (Event::adminSearch()['items'] as $event) {
            $this->assertSame(200, $this->get('/manage/events/' . $event['id'] . '/edit')->status());
        }
        $this->assertNotSame(200, $this->get('/manage/pages/create')->status(), 'Pages cannot be added.');
        $this->assertStringNotContainsString('Add page', $this->get('/manage/pages')->body());
        $this->assertSame(404, $this->get('/manage/events/999999/edit')->status());

        $menu = $this->get('/manage')->body();
        foreach (['Events', 'Programs', 'Gallery', 'Pages'] as $label) {
            $this->assertStringContainsString($label, $menu);
        }
        $this->assertStringNotContainsString('/manage/settings"', $menu);
        $this->assertStringNotContainsString('/manage/inbox"', $menu);
    }

    public function testRolesKeepEachMenuToTheRightPeople(): void
    {
        $this->signIn('editor');
        foreach (['/manage/settings', '/manage/inbox', '/manage/subscribers', '/manage/users'] as $uri) {
            $this->assertSame(403, $this->get($uri)->status(), $uri);
        }

        $_SESSION = [];
        $this->signIn('support');
        $this->assertSame(200, $this->get('/manage/inbox')->status());
        $this->assertSame(200, $this->get('/manage/subscribers')->status());
        foreach (['/manage/events', '/manage/pages', '/manage/settings'] as $uri) {
            $this->assertSame(403, $this->get($uri)->status(), $uri);
        }
        $this->assertSame(403, $this->post('/manage/events', ['title' => 'Not allowed', 'starts_at' => '2027-01-01T10:00', 'status' => 'scheduled'])->status());
    }

    // Inbox and subscribers -------------------------------------------

    public function testSupportFollowsUpAnInboxEntry(): void
    {
        $id = Submission::create('volunteer', 'Ada Okafor', 'ada@example.org', '+234 800 000 0000', [
            'skills' => ['teaching'], 'location' => 'Benin City', 'availability' => 'weekends', 'message' => '=HYPERLINK("http://bad.example")',
        ]);
        $this->signIn('support');

        $list = $this->get('/manage/inbox?type=volunteer')->body();
        $this->assertStringContainsString('Ada Okafor', $list);
        $this->assertStringContainsString('Volunteer in Benin City', $list);

        $entry = $this->get('/manage/inbox/' . $id)->body();
        $this->assertStringContainsString('ada@example.org', $entry);
        $this->assertStringContainsString('Benin City', $entry);
        $this->assertSame('read', Submission::find($id)['status'], 'Opening an entry marks it read.');

        $this->post('/manage/inbox/' . $id, ['status' => 'in_progress', 'notes' => 'Called her on Monday.']);
        $saved = Submission::find($id);
        $this->assertSame('in_progress', $saved['status']);
        $this->assertSame('Called her on Monday.', $saved['notes']);

        $this->post('/manage/inbox/' . $id, ['status' => 'not-a-status']);
        $this->assertSame('in_progress', Submission::find($id)['status']);

        $csv = $this->get('/manage/inbox/export?type=volunteer');
        $this->assertSame(200, $csv->status());
        $this->assertStringContainsString('text/csv', (string) $csv->header('Content-Type'));
        $this->assertStringContainsString('Ada Okafor', $csv->body());
        $this->assertStringContainsString("'=HYPERLINK", $csv->body(), 'Formulas are made harmless.');
    }

    public function testDeletingNeedsATick(): void
    {
        $id = Submission::create('contact', 'Delete Me', 'delete@example.org', null, ['subject' => 'general', 'message' => 'Please remove my details.']);
        $this->signIn('owner');

        $this->post('/manage/inbox/' . $id . '/delete');
        $this->assertNotNull(Submission::find($id));
        $this->assertStringContainsString('Tick the box', $this->get('/manage/inbox/' . $id)->body());

        $this->post('/manage/inbox/' . $id . '/delete', ['confirm' => '1']);
        $this->assertNull(Submission::find($id));
    }

    public function testSubscribersListAndExportOnlyConfirmedPeople(): void
    {
        Subscriber::create('confirmed.person@example.org', 'Confirmed Person', 'footer');
        Subscriber::confirm((int) Subscriber::findByEmail('confirmed.person@example.org')['id']);
        Subscriber::create('waiting.person@example.org', null, 'footer');
        $this->signIn('support');

        $list = $this->get('/manage/subscribers?tab=pending')->body();
        $this->assertStringContainsString('waiting.person@example.org', $list);
        $this->assertStringNotContainsString('confirmed.person@example.org', $list);

        $csv = $this->get('/manage/subscribers/export')->body();
        $this->assertStringContainsString('confirmed.person@example.org', $csv);
        $this->assertStringNotContainsString('waiting.person@example.org', $csv);
    }

    // Pages and settings ----------------------------------------------

    public function testAnEditorChangesTheHomeAndAboutPages(): void
    {
        $this->signIn('editor');
        $home = Page::findByKey('home');
        $form = $this->get('/manage/pages/' . $home['id'] . '/edit')->body();
        $this->assertStringContainsString('name="hero_heading"', $form);

        $fields = $home['fields'];
        $this->post('/manage/pages/' . $home['id'], [
            'hero_heading' => 'Love in action, every day.',
            'hero_subheading' => $fields['hero_subheading'],
            'hero_text' => $fields['hero_text'],
            'intro' => $fields['intro'],
            'widows_heart_heading' => $fields['widows_heart_heading'],
            'get_involved_heading' => $fields['get_involved_heading'],
        ]);
        $this->assertSame('Love in action, every day.', Page::fields('home')['hero_heading']);
        $this->assertStringContainsString('Love in action, every day.', $this->get('/')->body());

        $about = Page::findByKey('about');
        $fields = $about['fields'];
        $this->post('/manage/pages/' . $about['id'], [
            'intro' => $fields['intro'],
            'vision' => $fields['vision'],
            'mission' => $fields['mission'],
            'purpose' => $fields['purpose'],
            'story' => "First paragraph.\n\nSecond paragraph.",
            'values' => "Hope: Helping families see a better future.\nDignity: Respect for every person.",
        ]);
        $saved = Page::fields('about');
        $this->assertSame(['First paragraph.', 'Second paragraph.'], $saved['story']);
        $this->assertSame([['Hope', 'Helping families see a better future.'], ['Dignity', 'Respect for every person.']], $saved['values']);
        $this->assertStringContainsString('Second paragraph.', $this->get('/about')->body());
    }

    public function testTheHomePhotoChoicesCanBeSavedAndCleared(): void
    {
        // Found by the browser check: with photos chosen, the Home page could not be saved.
        $ids = [];
        foreach (['who-one.jpg', 'who-two.jpg'] as $name) {
            $ids[] = \App\Services\ImageUploader::store($this->photo($name)->path(), $name, 'A photo for the home page test', 'center', null);
        }
        $this->signIn('editor');
        $home = Page::findByKey('home');
        $fields = $home['fields'];
        $required = [
            'hero_heading' => $fields['hero_heading'],
            'intro' => $fields['intro'],
            'widows_heart_heading' => $fields['widows_heart_heading'],
            'get_involved_heading' => $fields['get_involved_heading'],
        ];

        $form = $this->get('/manage/pages/' . $home['id'] . '/edit')->body();
        $this->assertStringContainsString('name="who_images[]"', $form);
        $this->assertStringContainsString('name="widows_heart_slides[]"', $form);

        $this->post('/manage/pages/' . $home['id'], $required + ['who_images' => array_map('strval', $ids), 'widows_heart_slides' => [(string) $ids[1]]]);
        $saved = Page::fields('home');
        $this->assertSame($ids, $saved['who_images']);
        $this->assertSame([$ids[1]], $saved['widows_heart_slides']);

        $this->post('/manage/pages/' . $home['id'], $required);
        $this->assertSame([], Page::fields('home')['who_images'], 'Unticking every photo clears the choice.');

        foreach ($ids as $id) {
            foreach (\App\Models\Media::find($id)['sizes'] as $file) {
                @unlink(base_path('public/' . $file));
            }
        }
    }

    public function testApprovingAPolicyClearsTheReviewFlag(): void
    {
        $this->signIn('editor');
        $privacy = Page::findByKey('privacy');
        $this->assertSame(1, (int) $privacy['needs_review']);

        $this->post('/manage/pages/' . $privacy['id'], [
            'body' => '<h1>Privacy</h1><p>Our policy.</p><script>alert(1)</script>',
            'approved' => '1',
        ]);
        $saved = Page::findByKey('privacy');
        $this->assertSame(0, (int) $saved['needs_review']);
        $this->assertStringContainsString('<h2>Privacy</h2>', $saved['fields']['body']);
        $this->assertStringNotContainsString('<script', $saved['fields']['body']);
    }

    public function testOwnerSettingsKeepUnchangedDummiesMarked(): void
    {
        $this->signIn('owner');
        $this->assertStringContainsString('Still a dummy value', $this->get('/manage/settings')->body());

        $values = Setting::allValues();
        $values['phone'] = '+234 803 123 4567';
        $this->post('/manage/settings', $values);

        $placeholders = array_column(Setting::placeholders(), 'key');
        $this->assertNotContains('phone', $placeholders);
        $this->assertContains('contact_email', $placeholders, 'An unchanged dummy is still a dummy.');
        $this->assertSame('+234 803 123 4567', Setting::allValues()['phone']);

        $values['contact_email'] = 'not an email';
        $this->post('/manage/settings', $values);
        $this->assertSame('info@example.org', Setting::allValues()['contact_email']);
    }

    public function testAnUnusedSocialPageCanBeLeftEmptyOnPurposeBeforeLaunch(): void
    {
        $this->signIn('owner');
        $form = $this->get('/manage/settings')->body();
        $this->assertStringContainsString('name="keep_empty_tiktok"', $form);
        $this->assertStringNotContainsString('name="keep_empty_contact_email"', $form, 'A required detail cannot be skipped.');

        try {
            // Saving without the tick keeps it counted; with the tick it is settled, and stays empty.
            $this->post('/manage/settings', Setting::allValues());
            $this->assertContains('tiktok', array_column(Setting::placeholders(), 'key'));

            $this->post('/manage/settings', Setting::allValues() + ['keep_empty_tiktok' => '1']);
            $this->assertNotContains('tiktok', array_column(Setting::placeholders(), 'key'));
            $this->assertSame('', Setting::allValues()['tiktok']);
            $this->assertStringNotContainsString('name="keep_empty_tiktok"', $this->get('/manage/settings')->body());
        } finally {
            Database::connection()->exec("UPDATE settings SET is_placeholder = 1 WHERE `key` = 'tiktok'");
            \App\Services\Settings::flush();
        }
    }

    // Gallery ----------------------------------------------------------

    public function testAnEditorCreatesAnAlbumAndUploadsPhotos(): void
    {
        $this->signIn('editor');

        $response = $this->post('/manage/gallery', ['title' => 'Test Outreach Album', 'is_published' => '1']);
        $this->assertMatchesRegularExpression('#/manage/gallery/\d+/photos$#', (string) $response->header('Location'));
        preg_match('#/gallery/(\d+)/photos$#', (string) $response->header('Location'), $m);
        $albumId = (int) $m[1];

        $this->post('/manage/gallery/' . $albumId . '/photos/upload', ['alt_text' => ''], ['photos' => [$this->photo('one.jpg'), $this->photo('two.jpg')]]);

        $photos = Album::photos($albumId);
        $this->assertCount(2, $photos);
        $this->assertSame('A photo from the Test Outreach Album', $photos[0]['alt_text']);
        $album = Album::adminFind($albumId);
        $this->assertSame((int) $photos[0]['id'], (int) $album['cover_id'], 'The first photo becomes the cover.');

        $this->assertStringContainsString('Test Outreach Album', $this->get('/gallery/test-outreach-album')->body());

        foreach ($photos as $photo) {
            foreach ((array) $photo['sizes'] as $file) {
                @unlink(base_path('public/' . $file));
            }
        }
    }
}
