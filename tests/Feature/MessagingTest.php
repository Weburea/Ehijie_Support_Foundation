<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\EmailQueue;
use App\Models\Event;
use App\Models\Media;
use App\Models\Newsletter;
use App\Models\Post;
use App\Models\Submission;
use App\Models\SubmissionReply;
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
 * Replying from the inbox, newsletters to subscribers, photos uploaded straight
 * from a content form, and the admin form's layout (status buttons, the optional
 * Search and sharing panel).
 */
final class MessagingTest extends TestCase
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

    /**
     * @return array{id: int, email: string}
     */
    private function signIn(string $role): array
    {
        $email = $role . '.' . bin2hex(random_bytes(4)) . '@example.org';
        $id = User::create(ucfirst($role) . ' Person', $email, self::PASSWORD, $role);
        $this->get('/manage/login');
        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        foreach (array_reverse(Mailer::$sent) as $message) {
            if ($message['to'] === $email && preg_match('/\b(\d{6})\b/', $message['text'], $m)) {
                $this->post('/manage/two-factor', ['code' => $m[1]]);
                Mailer::$sent = [];

                return ['id' => $id, 'email' => $email];
            }
        }
        $this->fail('No sign-in code was emailed.');
    }

    private function photo(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        $image = imagecreatetruecolor(900, 600);
        imagefill($image, 0, 0, imagecolorallocate($image, 179, 38, 30));
        imagejpeg($image, $path);

        return UploadedFile::local($path, $name);
    }

    private static function removeMedia(int $id): void
    {
        $media = Media::find($id);
        if ($media === null) {
            return;
        }
        foreach ((array) $media['sizes'] as $file) {
            @unlink(base_path('public/' . $file));
        }
        Database::connection()->prepare('DELETE FROM media WHERE id = ?')->execute([$id]);
    }

    // Inbox replies ------------------------------------------------------

    public function testTheTeamRepliesFromTheInboxAndTheEmailGoesOut(): void
    {
        $id = Submission::create('contact', 'Ada Obi', 'ada.reply@example.org', null, ['subject' => 'programs', 'message' => 'Can I join the 2027 outreach?']);
        $this->signIn('support');

        $page = $this->get('/manage/inbox/' . $id)->body();
        $this->assertStringContainsString('Reply to Ada', $page);
        $this->assertStringContainsString('name="reply"', $page);
        $this->assertStringNotContainsString('<select id="f-status"', $page, 'Status is a row of buttons, not a drop-down.');
        $this->assertStringContainsString('class="adm-choice"', $page);

        $this->post('/manage/inbox/' . $id . '/reply', ['subject' => 'Re: the 2027 outreach', 'reply' => "Yes, you are welcome.\nWe will send the date soon."]);

        $mail = Mailer::$sent[0] ?? null;
        $this->assertNotNull($mail, 'The reply is emailed.');
        $this->assertSame('ada.reply@example.org', $mail['to']);
        $this->assertSame('Re: the 2027 outreach', $mail['subject']);
        $this->assertStringContainsString('Dear Ada Obi', $mail['html']);
        $this->assertStringContainsString('Yes, you are welcome.', $mail['html']);
        $this->assertStringContainsString('Can I join the 2027 outreach?', $mail['html'], 'Their message is quoted.');
        $this->assertSame('', $mail['reply_to'], 'No reply-to while the public email is still a dummy.');

        $this->assertSame('replied', Submission::find($id)['status']);
        $replies = SubmissionReply::forSubmission($id);
        $this->assertCount(1, $replies);
        $this->assertSame('sent', $replies[0]['email_status']);

        $again = $this->get('/manage/inbox/' . $id)->body();
        $this->assertStringContainsString('Your replies', $again);
        $this->assertStringContainsString('Send another reply', $again);

        // An empty reply is refused and nothing is sent.
        Mailer::$sent = [];
        $refused = $this->post('/manage/inbox/' . $id . '/reply', ['subject' => 'Re', 'reply' => '']);
        $this->assertStringEndsWith('#reply', (string) $refused->header('Location'));
        $this->assertSame([], Mailer::$sent);
        $this->assertCount(1, SubmissionReply::forSubmission($id));
    }

    public function testEditorsCannotReplyFromTheInbox(): void
    {
        $id = Submission::create('contact', 'Ben', 'ben@example.org', null, ['subject' => 'other', 'message' => 'Hello there, team.']);
        $this->signIn('editor');

        $this->assertSame(403, $this->post('/manage/inbox/' . $id . '/reply', ['subject' => 'Hi', 'reply' => 'Hello'])->status());
        $this->assertSame([], SubmissionReply::forSubmission($id));
    }

    // Newsletters --------------------------------------------------------

    public function testANewsletterIsTestedThenSentToConfirmedSubscribersOnly(): void
    {
        $confirmed = 'reader.' . bin2hex(random_bytes(3)) . '@example.org';
        $pending = 'waiting.' . bin2hex(random_bytes(3)) . '@example.org';
        $token = Subscriber::create($confirmed, 'Ngozi', 'website');
        Subscriber::confirm((int) Subscriber::findByEmail($confirmed)['id']);
        Subscriber::create($pending, null, 'website');
        $me = $this->signIn('owner');

        $this->assertStringContainsString('Write a newsletter', $this->get('/manage/subscribers')->body());
        $this->assertSame(200, $this->get('/manage/newsletters')->status());

        // A button needs both its text and its link.
        $this->post('/manage/newsletters', ['subject' => 'Half a button', 'body' => '<div>Text</div>', 'button_label' => 'See it']);
        $this->assertSame(0, Newsletter::adminSearch('Half a button')['total']);

        $saved = $this->post('/manage/newsletters', [
            'subject' => 'Join us at the Christmas Outreach',
            'body' => '<h1>Save the date</h1><div>Come and help on <a href="/events">our events page</a>.</div><script>alert(1)</script>',
            'button_label' => 'See the event',
            'button_url' => 'https://example.org/events',
        ]);
        $this->assertMatchesRegularExpression('#/manage/newsletters/\d+$#', (string) $saved->header('Location'));
        $id = (int) preg_replace('#^.*/(\d+)$#', '$1', (string) $saved->header('Location'));

        $show = $this->get('/manage/newsletters/' . $id)->body();
        $this->assertStringContainsString('Send me a test', $show);
        $this->assertStringContainsString('Send to 1 person', $show);

        $preview = $this->get('/manage/newsletters/' . $id . '/preview');
        $this->assertSame(200, $preview->status());
        $this->assertStringContainsString("style-src 'unsafe-inline'", (string) $preview->header('Content-Security-Policy'));
        $this->assertStringContainsString('Save the date', $preview->body());
        $this->assertStringNotContainsString('<script', $preview->body());
        $this->assertStringContainsString('Unsubscribe', $preview->body());

        $this->post('/manage/newsletters/' . $id . '/test');
        $this->assertSame($me['email'], Mailer::$sent[0]['to']);
        $this->assertStringStartsWith('[Test] ', Mailer::$sent[0]['subject']);
        $this->assertSame('draft', Newsletter::adminFind($id)['status'], 'A test does not send it.');

        // Sending needs the tick.
        Mailer::$sent = [];
        $this->post('/manage/newsletters/' . $id . '/send');
        $this->assertSame([], Mailer::$sent);

        $this->post('/manage/newsletters/' . $id . '/send', ['confirm' => '1']);
        $this->assertCount(1, Mailer::$sent, 'Only the confirmed subscriber receives it.');
        $mail = Mailer::$sent[0];
        $this->assertSame($confirmed, $mail['to']);
        $this->assertStringContainsString('Dear Ngozi', $mail['html']);
        $this->assertStringContainsString('<h2 style=', $mail['html'], 'Headings are styled for email.');
        $this->assertStringContainsString('href="' . url('/events') . '"', $mail['html'], 'Site links are full addresses.');
        $this->assertStringContainsString('/newsletter/unsubscribe/' . $token, $mail['html']);
        $this->assertStringEndsWith('/webhooks/unsubscribe/' . $token, $mail['unsubscribe'], 'Mail apps get the one-click address.');

        $sent = Newsletter::adminFind($id);
        $this->assertSame('sent', $sent['status']);
        $this->assertSame(1, (int) $sent['recipients']);
        $this->assertSame(['waiting' => 0, 'sent' => 1, 'failed' => 0], EmailQueue::newsletterCounts($id));

        // Once sent it cannot be sent again, changed or deleted.
        Mailer::$sent = [];
        $this->post('/manage/newsletters/' . $id . '/send', ['confirm' => '1']);
        $this->assertSame([], Mailer::$sent);
        $this->assertStringEndsWith('/manage/newsletters/' . $id, (string) $this->get('/manage/newsletters/' . $id . '/edit')->header('Location'));
        $this->post('/manage/newsletters/' . $id, ['subject' => 'Changed', 'body' => '<div>New</div>']);
        $this->assertSame('Join us at the Christmas Outreach', Newsletter::adminFind($id)['subject']);
        $this->post('/manage/newsletters/' . $id . '/delete', ['confirm' => '1']);
        $this->assertNotNull(Newsletter::adminFind($id));
        $this->assertStringContainsString('Delivery', $this->get('/manage/newsletters/' . $id)->body());
    }

    public function testEditorsCannotSendNewsletters(): void
    {
        $this->signIn('editor');

        $this->assertSame(403, $this->get('/manage/newsletters')->status());
    }

    // Photos from the computer -------------------------------------------

    public function testAPhotoUploadedInTheEventFormIsUsedAndKeptInTheLibrary(): void
    {
        $this->signIn('editor');

        $form = $this->get('/manage/events/create')->body();
        $this->assertStringContainsString('enctype="multipart/form-data"', $form);
        $this->assertStringContainsString('name="image_id_upload"', $form);
        $this->assertStringContainsString('Upload a photo from your computer', $form);

        $this->post('/manage/events', [
            'title' => 'Upload Test Outreach',
            'starts_at' => date('Y-m-d\TH:i', strtotime('+30 days 10:00')),
            'status' => 'scheduled',
            'is_published' => '1',
            'image_id_upload_alt' => 'Volunteers packing food for the upload test',
        ], ['image_id_upload' => $this->photo('upload-test.jpg')]);

        $event = Event::findPublishedBySlug('upload-test-outreach');
        $this->assertNotNull($event);
        $this->assertNotNull($event['image_id'], 'The uploaded photo is the event photo.');
        $media = Media::find((int) $event['image_id']);
        $this->assertSame('upload-test.jpg', $media['original_name']);
        $this->assertSame('Volunteers packing food for the upload test', $media['alt_text']);

        // A file that is not a photo is refused with a message, and nothing is saved.
        $bad = tempnam(sys_get_temp_dir(), 'txt');
        file_put_contents($bad, 'not an image');
        $this->post('/manage/events/' . $event['id'], [
            'title' => 'Upload Test Outreach',
            'starts_at' => date('Y-m-d\TH:i', strtotime('+30 days 10:00')),
            'status' => 'scheduled',
            'is_published' => '1',
        ], ['image_id_upload' => UploadedFile::local($bad, 'notes.txt')]);
        $this->assertStringContainsString('Only JPEG, PNG and WebP', (string) (Session::get('errors')['image_id'] ?? ''));
        $this->assertSame((int) $media['id'], (int) Event::findPublishedBySlug('upload-test-outreach')['image_id']);

        Event::adminDelete((int) $event['id']);
        self::removeMedia((int) $media['id']);
    }

    // The admin form ------------------------------------------------------

    public function testSearchAndSharingIsAnOptionalPanelWithAGooglePreview(): void
    {
        $this->signIn('editor');
        $form = $this->get('/manage/programs/create')->body();

        $this->assertStringContainsString('<details class="adm-extra group"', $form);
        $this->assertStringContainsString('Optional: you can skip this', $form);
        $this->assertStringContainsString('Preview on Google', $form);
        $this->assertStringContainsString('x-data="seoPreview"', $form);
        // Status is a row of buttons with coloured dots.
        $this->assertStringContainsString('<input type="radio" name="status" value="active"', $form);
        $this->assertStringNotContainsString('<select id="f-status"', $form);
    }

    // News ----------------------------------------------------------------

    public function testNewsJoinsTheMenuOnceAStoryIsPublished(): void
    {
        $menu = static function (string $html): bool {
            preg_match('#<nav aria-label="Main"[^>]*>(.*?)</nav>#s', $html, $m);

            return str_contains($m[1] ?? '', '>News<');
        };
        $this->assertFalse($menu($this->get('/')->body()), 'No News link while there are no stories.');

        $id = Post::adminSave(null, ['title' => 'Menu Test Story', 'slug' => 'menu-test-story', 'body' => '<p>Text.</p>', 'published_at' => date('Y-m-d H:i:s', strtotime('-1 hour'))]);
        try {
            $this->assertTrue($menu($this->get('/')->body()));
        } finally {
            Post::adminDelete($id);
        }
    }

    public function testRecentWorkShowsTheYearsAndOneOutreachAtATime(): void
    {
        $home = $this->get('/')->body();
        $count = count(\App\Models\Milestone::timeline());

        $this->assertStringContainsString('x-data="outreaches"', $home);
        // Every year links to its outreach, so it all works without JavaScript too.
        $this->assertSame($count, substr_count($home, 'class="outreach-year" data-year'));
        $this->assertSame($count, substr_count($home, 'data-slide'));
        $this->assertStringContainsString('href="#outreach-' . $count . '" id="outreach-year-' . $count . '"', $home);
        // It opens on the latest outreach, and has no buttons or scroll bars of its own.
        $this->assertMatchesRegularExpression('#<article id="outreach-' . $count . '" class="outreach-slide" data-slide data-active>#', $home);
        $this->assertStringNotContainsString('Pause the slideshow', $home);
        $this->assertStringNotContainsString('Next outreach', $home);
        $this->assertStringNotContainsString('overflow-x-auto', substr($home, (int) strpos($home, 'timeline-heading'), 6000));
    }
}
