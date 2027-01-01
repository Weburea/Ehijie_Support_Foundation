<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\EmailQueue;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Submission;
use App\Models\Subscriber;
use App\Services\FormGuard;
use App\Services\Mailer;
use Core\App;
use Core\Database;
use Core\Request;
use Core\Response;
use Core\Session;
use PHPUnit\Framework\TestCase;

/**
 * Step 8 check: every form is tested for success, bad input and repeat sends.
 */
final class FormsTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        Mailer::$sent = [];
        foreach (glob(base_path('storage/cache/throttle/*')) ?: [] as $file) {
            unlink($file);
        }
    }

    protected function tearDown(): void
    {
        App::instance()->setConfig('features.event_registration', false);
    }

    private function get(string $uri): Response
    {
        return App::instance()->handle(Request::create('GET', $uri));
    }

    /**
     * Post as a person would: with the session's form token, and a form that was
     * opened some seconds ago.
     *
     * @param array<string, mixed> $data
     */
    private function post(string $uri, array $data, bool $human = true): Response
    {
        $this->get('/');

        return App::instance()->handle(Request::create('POST', $uri, $data + [
            '_token' => Session::token(),
            FormGuard::STARTED => FormGuard::token($human ? time() - 10 : time()),
            FormGuard::HONEYPOT => '',
        ]));
    }

    private static function email(string $label): string
    {
        return $label . '.' . bin2hex(random_bytes(4)) . '@example.org';
    }

    // Contact ----------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function contact(string $email): array
    {
        return [
            'name' => 'Ada Obi',
            'email' => $email,
            'phone' => '+234 803 000 0000',
            'subject' => 'programs',
            'message' => 'I would like to know more about The Widows’ Heart.',
            'consent' => '1',
        ];
    }

    public function testContactFormIsSavedAndEmailsTheTeamAndTheVisitor(): void
    {
        $email = self::email('contact');
        $before = Submission::count('contact');

        $response = $this->post('/contact', $this->contact($email));

        $this->assertSame(303, $response->status());
        $this->assertStringEndsWith('/contact#form-status', (string) $response->header('Location'));
        $this->assertSame($before + 1, Submission::count('contact'));

        $recipients = array_column(Mailer::$sent, 'to');
        $this->assertContains('team@example.org', $recipients);
        $this->assertContains($email, $recipients);
        $this->assertStringContainsString('The Widows’ Heart', Mailer::$sent[0]['html']);

        $page = $this->get('/contact')->body();
        $this->assertStringContainsString('Your message has reached the team', $page);
    }

    public function testContactFormWithBadInputGoesBackWithMessages(): void
    {
        $before = Submission::count('contact');

        $response = $this->post('/contact', ['name' => '', 'email' => 'not-an-email', 'subject' => 'nonsense', 'message' => 'short']);

        $this->assertSame(303, $response->status());
        $this->assertSame($before, Submission::count('contact'));
        $this->assertSame([], Mailer::$sent);

        $page = $this->get('/contact')->body();
        $this->assertStringContainsString('Please check 5 things below.', $page);
        $this->assertStringContainsString('Please enter a valid email address.', $page);
        $this->assertStringContainsString('Please tick the box so we can store your message', $page);
        $this->assertStringContainsString('value="not-an-email"', $page);
    }

    public function testTheSameContactMessageSentTwiceIsStoredOnce(): void
    {
        $data = $this->contact(self::email('repeat'));
        $before = Submission::count('contact');

        $this->post('/contact', $data);
        $second = $this->post('/contact', $data);

        $this->assertSame(303, $second->status());
        $this->assertSame($before + 1, Submission::count('contact'));
        $this->assertCount(2, Mailer::$sent, 'Only the first send emails anyone.');
    }

    public function testSpamIsThankedButNotStored(): void
    {
        $before = Submission::count('contact');

        $honeypot = $this->post('/contact', $this->contact(self::email('bot')) + [FormGuard::HONEYPOT => 'http://spam.example']);
        $this->get('/');
        $tooFast = App::instance()->handle(Request::create('POST', '/contact', $this->contact(self::email('fast')) + [
            '_token' => Session::token(),
            FormGuard::STARTED => FormGuard::token(time()),
        ]));
        $forged = $this->post('/contact', $this->contact(self::email('forged')) + [FormGuard::STARTED => '1700000000.' . str_repeat('a', 64)]);

        foreach ([$honeypot, $tooFast, $forged] as $response) {
            $this->assertSame(303, $response->status());
        }
        $this->assertSame($before, Submission::count('contact'));
        $this->assertSame([], Mailer::$sent);
    }

    public function testContactFormWithoutTheFormTokenIsRefused(): void
    {
        $response = App::instance()->handle(Request::create('POST', '/contact', $this->contact(self::email('notoken'))));

        $this->assertSame(419, $response->status());
    }

    public function testContactFormIsRateLimited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', $this->contact(self::email('limit' . $i)));
        }

        $this->assertSame(429, $this->post('/contact', $this->contact(self::email('limit-over')))->status());
    }

    // Get involved -----------------------------------------------------

    public function testVolunteerOfferIsSavedWithItsAnswers(): void
    {
        $email = self::email('volunteer');

        $response = $this->post('/get-involved', [
            'type' => 'volunteer',
            'name' => 'Chidi Okeke',
            'email' => $email,
            'skills' => ['digital', 'outreach'],
            'location' => 'Benin City',
            'availability' => 'weekends',
            'consent' => '1',
        ]);

        $this->assertSame(303, $response->status());
        $this->assertStringContainsString('/get-involved?as=volunteer#form-status', (string) $response->header('Location'));

        $row = Database::connection()->query("SELECT * FROM submissions WHERE email = '{$email}'")->fetch();
        $this->assertSame('volunteer', $row['type']);
        $this->assertSame(['digital', 'outreach'], json_decode($row['payload'], true)['skills']);
        $this->assertStringContainsString('Digital skills training', Mailer::$sent[0]['html']);
    }

    public function testPartnerAndGiveOffersAreSaved(): void
    {
        $partner = $this->post('/get-involved', [
            'type' => 'partner', 'name' => 'Grace Bello', 'email' => self::email('partner'),
            'organisation' => 'Example School', 'organisation_type' => 'education', 'support' => ['scholarships'], 'consent' => '1',
        ]);
        $give = $this->post('/get-involved', [
            'type' => 'give', 'name' => 'Musa Ali', 'email' => self::email('give'),
            'cause' => 'widows-heart', 'gifts' => ['food', 'school'], 'items' => '20 bags of rice', 'consent' => '1',
        ]);

        $this->assertSame(303, $partner->status());
        $this->assertSame(303, $give->status());
        $this->assertCount(4, Mailer::$sent);
        $this->assertStringContainsString('The Widows’ Heart', Mailer::$sent[2]['html']);
    }

    public function testGetInvolvedChecksOnlyTheQuestionsForTheChoice(): void
    {
        $before = Submission::count();

        $this->post('/get-involved', ['type' => 'partner', 'name' => 'A', 'email' => 'bad', 'support' => ['made-up']]);
        $page = $this->get('/get-involved')->body();

        $this->assertSame($before, Submission::count());
        $this->assertStringContainsString('Please enter your organisation’s name.', $page);
        $this->assertStringContainsString('Please choose from the options listed for support.', $page);
        $this->assertStringNotContainsString('Please tell us your town or state.', $page);
    }

    public function testGetInvolvedRejectsAnUnknownChoiceOrCause(): void
    {
        $this->post('/get-involved', ['type' => 'admin', 'name' => 'Ada', 'email' => self::email('x'), 'consent' => '1']);
        $this->assertStringContainsString('Please choose a valid type.', $this->get('/get-involved')->body());

        $this->post('/get-involved', ['type' => 'give', 'name' => 'Ada', 'email' => self::email('y'), 'cause' => 'nope', 'gifts' => ['food'], 'consent' => '1']);
        $this->assertStringContainsString('Please choose a valid cause.', $this->get('/get-involved')->body());
    }

    public function testTheSameOfferSentTwiceIsStoredOnce(): void
    {
        $data = ['type' => 'give', 'name' => 'Musa Ali', 'email' => self::email('give-twice'), 'cause' => 'any', 'gifts' => ['clothing'], 'consent' => '1'];
        $before = Submission::count('give');

        $this->post('/get-involved', $data);
        $this->post('/get-involved', $data);

        $this->assertSame($before + 1, Submission::count('give'));
    }

    public function testGetInvolvedPageOpensOnTheChosenWayToHelp(): void
    {
        $body = $this->get('/get-involved?as=partner')->body();

        $this->assertStringContainsString('value="partner" x-bind="choice" class="size-5 shrink-0 accent-love" checked', $body);
        $this->assertStringContainsString('Wherever it is needed most', $body);
    }

    // Newsletter -------------------------------------------------------

    public function testNewsletterNeedsConfirmationThenCanUnsubscribe(): void
    {
        $email = self::email('news');

        $response = $this->post('/newsletter', ['email' => $email, 'consent' => '1', 'from' => '/events']);

        $this->assertSame(303, $response->status());
        $this->assertStringEndsWith('/events#newsletter', (string) $response->header('Location'));
        $subscriber = Subscriber::findByEmail($email);
        $this->assertNull($subscriber['confirmed_at']);
        $this->assertStringContainsString('/newsletter/confirm/' . $subscriber['token'], Mailer::$sent[0]['html']);
        $this->assertStringContainsString('Please check your email', $this->get('/events')->body());

        $this->assertStringContainsString('You are subscribed', $this->get('/newsletter/confirm/' . $subscriber['token'])->body());
        $this->assertNotNull(Subscriber::findByEmail($email)['confirmed_at']);

        // The link asks first, so an email scanner opening it unsubscribes nobody.
        $ask = $this->get('/newsletter/unsubscribe/' . $subscriber['token'])->body();
        $this->assertStringContainsString('Unsubscribe from our emails?', $ask);
        $this->assertStringContainsString('Yes, unsubscribe me', $ask);
        $this->assertNull(Subscriber::findByEmail($email)['unsubscribed_at']);

        $this->assertStringContainsString('You have unsubscribed', $this->post('/newsletter/unsubscribe/' . $subscriber['token'], [])->body());
        $this->assertNotNull(Subscriber::findByEmail($email)['unsubscribed_at']);
        $this->assertStringContainsString('You have unsubscribed', $this->get('/newsletter/unsubscribe/' . $subscriber['token'])->body());
    }

    public function testMailAppsCanUnsubscribeInOneClickWithoutAFormToken(): void
    {
        $email = self::email('oneclick');
        $token = Subscriber::create($email, null, 'website');
        Subscriber::confirm((int) Subscriber::findByEmail($email)['id']);

        // No session and no form token, as a mail app posts it (RFC 8058).
        $response = App::instance()->handle(Request::create('POST', '/webhooks/unsubscribe/' . $token, ['List-Unsubscribe' => 'One-Click']));

        $this->assertSame(200, $response->status());
        $this->assertNotNull(Subscriber::findByEmail($email)['unsubscribed_at']);
        $this->assertSame(404, App::instance()->handle(Request::create('POST', '/webhooks/unsubscribe/' . str_repeat('0', 64)))->status());
        $this->assertStringEndsWith('/newsletter/unsubscribe/' . $token, (string) $this->get('/webhooks/unsubscribe/' . $token)->header('Location'));
    }

    public function testAMissingTickReturnsToTheSignUpNotTheTopOfThePage(): void
    {
        $this->get('/');
        $response = App::instance()->handle(Request::create('POST', '/newsletter', [
            'email' => self::email('tick'),
            'from' => '/',
            '_token' => Session::token(),
            FormGuard::STARTED => FormGuard::token(time() - 10),
            FormGuard::HONEYPOT => '',
        ], ['Referer' => url('/')]));

        $this->assertSame(303, $response->status());
        $this->assertStringEndsWith('#newsletter', (string) $response->header('Location'));
        $this->assertStringContainsString('id="newsletter-consent-error"', $this->get('/')->body());
    }

    public function testTickingNewsOnTheContactFormAsksThemToConfirm(): void
    {
        $email = self::email('contactnews');
        $this->post('/contact', $this->contact($email) + ['newsletter' => '1']);

        $subscriber = Subscriber::findByEmail($email);
        $this->assertNotNull($subscriber);
        $this->assertSame('contact-form', $subscriber['source']);
        $this->assertNull($subscriber['confirmed_at'], 'Nobody gets news before confirming.');
        $visitor = array_values(array_filter(Mailer::$sent, static fn (array $mail): bool => $mail['to'] === $email))[0];
        $this->assertStringContainsString('/newsletter/confirm/' . $subscriber['token'], $visitor['html']);
        $this->assertStringContainsString('Yes, send me news', $visitor['html']);

        // Without the tick, nothing is added.
        $other = self::email('contactnonews');
        $this->post('/contact', $this->contact($other));
        $this->assertNull(Subscriber::findByEmail($other));
    }

    public function testSigningUpTwiceAddsOneSubscriberAndSendsOneEmail(): void
    {
        $email = self::email('twice');
        $before = Subscriber::count();

        $this->post('/newsletter', ['email' => $email, 'consent' => '1']);
        $second = $this->post('/newsletter', ['email' => strtoupper($email), 'consent' => '1']);

        $this->assertSame(303, $second->status());
        $this->assertSame($before + 1, Subscriber::count());
        $this->assertCount(1, Mailer::$sent);
    }

    public function testNewsletterWithBadInputShowsTheError(): void
    {
        $before = Subscriber::count();

        $this->post('/newsletter', ['email' => 'nope']);
        $page = $this->get('/')->body();

        $this->assertSame($before, Subscriber::count());
        $this->assertStringContainsString('Please enter a valid email address.', $page);
        $this->assertStringContainsString('Please tick the box to agree to receive our emails.', $page);
    }

    public function testInvalidNewsletterLinksAreRefused(): void
    {
        $this->assertSame(404, $this->get('/newsletter/confirm/' . str_repeat('0', 64))->status());
        $this->assertSame(404, $this->get('/newsletter/confirm/not-a-token')->status());
    }

    // Email queue ------------------------------------------------------

    public function testAFailedEmailStaysQueuedForARetry(): void
    {
        App::instance()->setConfig('mail.driver', 'smtp');
        App::instance()->setConfig('mail.host', '127.0.0.1');
        App::instance()->setConfig('mail.port', 1);

        try {
            $email = self::email('retry');
            $id = Mailer::queue($email, null, 'Test', 'visitor-confirmation', ['name' => 'Ada', 'intro' => 'Hi', 'rows' => []]);
            $result = Mailer::sendDue([$id]);
        } finally {
            App::instance()->setConfig('mail.driver', 'array');
        }

        $this->assertSame(['sent' => 0, 'failed' => 1], $result);
        $message = EmailQueue::find($id);
        $this->assertSame('failed', $message['status']);
        $this->assertSame(1, (int) $message['attempts']);
        $this->assertGreaterThan(date('Y-m-d H:i:s'), $message['send_after']);
        $this->assertStringContainsString('Ada', (string) $message['text_body']);
    }

    // Event registration -----------------------------------------------

    public function testEventRegistrationIsSwitchedOff(): void
    {
        $this->assertStringNotContainsString('Register for this event', $this->get('/events/opoji-community-christmas-outreach-2026')->body());
        $this->assertSame(404, $this->post('/events/opoji-community-christmas-outreach-2026/register', ['name' => 'Ada'])->status());
    }

    public function testEventRegistrationWorksWhenSwitchedOn(): void
    {
        $db = Database::connection();
        $slug = 'test-event-' . bin2hex(random_bytes(3));
        $db->prepare('INSERT INTO events (title, slug, starts_at, status, registration_open, capacity) VALUES (?, ?, ?, ?, 1, 3)')
            ->execute(['Test event', $slug, date('Y-m-d H:i:s', time() + 86400 * 30), 'scheduled']);
        $event = Event::findPublishedBySlug($slug);
        App::instance()->setConfig('features.event_registration', true);

        try {

        $this->assertStringContainsString('Register for this event', $this->get('/events/' . $slug)->body());

        $email = self::email('guest');
        $data = ['name' => 'Ada Obi', 'email' => $email, 'guests' => '2', 'consent' => '1'];
        $this->assertSame(303, $this->post('/events/' . $slug . '/register', $data)->status());
        $this->post('/events/' . $slug . '/register', $data);
        $this->assertSame(1, EventRegistration::count((int) $event['id']), 'A repeat registration is not stored twice.');

        $this->post('/events/' . $slug . '/register', ['name' => 'Big group', 'email' => self::email('group'), 'guests' => '2', 'consent' => '1']);
        $this->assertSame(1, EventRegistration::count((int) $event['id']), 'Capacity is respected.');
            $this->assertStringContainsString('not enough places left', $this->get('/events/' . $slug)->body());
        } finally {
            // Leave the seeded content as it was for the other tests.
            $db->prepare('DELETE FROM events WHERE slug = ?')->execute([$slug]);
        }
    }
}
