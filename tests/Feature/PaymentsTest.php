<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\PaymentEvent;
use App\Models\User;
use App\Services\Mailer;
use App\Services\Payments\DonationService;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\InvalidWebhook;
use Core\App;
use Core\Database;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Session;
use PHPUnit\Framework\TestCase;

/**
 * Step 10 check: a fake payment sent twice records one paid donation, and
 * nothing shows publicly while the switch is off. Also covers the other
 * payment rules and the Owner's Donations and Donors screens.
 */
final class PaymentsTest extends TestCase
{
    private DonationService $service;

    protected function setUp(): void
    {
        $_SESSION = [];
        Mailer::$sent = [];
        FakeGateway::reset();
        Database::connection()->exec('DELETE FROM login_attempts');
        foreach (glob(base_path('storage/cache/throttle/*')) ?: [] as $file) {
            unlink($file);
        }
        App::instance()->setConfig('features.donations', false);
        $this->service = new DonationService(new FakeGateway());
    }

    private function get(string $uri): Response
    {
        return App::instance()->handle(Request::create('GET', $uri));
    }

    /**
     * Start a ₦5,000 gift and return its reference.
     */
    private function startGift(string $email = '', int $amount = 500000): string
    {
        $email = $email !== '' ? $email : 'giver.' . bin2hex(random_bytes(3)) . '@example.org';

        return $this->service->start(['name' => 'Ada Giver', 'email' => $email, 'amount' => $amount], url('/'))->reference;
    }

    // The step 10 check ------------------------------------------------

    public function testAFakePaymentSentTwiceRecordsOnePaidDonation(): void
    {
        $reference = $this->startGift();
        $this->assertSame('pending', Donation::findByReference($reference)['status'], 'Saved as pending before the donor pays.');

        FakeGateway::pay($reference);
        $webhook = FakeGateway::webhook('charge.success', $reference, 'evt_same_event');

        $this->assertTrue($this->service->receiveWebhook($webhook['body'], $webhook['headers']), 'First delivery is processed.');
        $paid = Donation::findByReference($reference);
        $this->assertSame('paid', $paid['status']);

        $this->assertFalse($this->service->receiveWebhook($webhook['body'], $webhook['headers']), 'The same event again is ignored.');
        $this->assertSame('paid', $this->service->confirm($reference), 'Checking again changes nothing.');

        $again = Donation::findByReference($reference);
        $this->assertSame($paid['paid_at'], $again['paid_at']);
        $this->assertSame(1, (int) Database::connection()->query("SELECT COUNT(*) FROM donations WHERE reference = '{$reference}' AND status = 'paid'")->fetchColumn());
        $this->assertSame(1, (int) Database::connection()->query("SELECT COUNT(*) FROM payment_events WHERE event_key = 'fake:evt_same_event'")->fetchColumn());
        $this->assertNotNull(PaymentEvent::findByKey('fake:evt_same_event')['processed_at']);
    }

    public function testNothingShowsPubliclyWhileTheSwitchIsOff(): void
    {
        $reference = $this->startGift();
        FakeGateway::pay($reference);
        $this->service->confirm($reference);

        foreach (['/donate', '/give', '/donations', '/supporters', '/webhooks/paystack', '/webhooks/payments'] as $uri) {
            $this->assertSame(404, $this->get($uri)->status(), $uri);
        }
        $this->assertSame(401, $this->get('/api/v1/donations')->status());
        $token = ApiToken::issue('Payments test', ['donations:read', 'donors:read'], date('Y-m-d H:i:s', strtotime('+1 day')), null)['token'];
        foreach (['/api/v1/donations', '/api/v1/donors'] as $uri) {
            $this->assertSame(404, App::instance()->handle(Request::create('GET', $uri, [], ['Authorization' => 'Bearer ' . $token]))->status(), $uri);
        }

        foreach (['/', '/get-involved', '/get-involved?as=give', '/about', '/programs/widows-heart'] as $uri) {
            $body = $this->get($uri)->body();
            $this->assertDoesNotMatchRegularExpression('/\bdonat(e|ion)|₦|paystack/i', strip_tags($body), $uri);
            $this->assertStringNotContainsString('Ada Giver', $body, $uri);
        }

        // "Give" in Get involved is still the plain form: what someone would like to give, no payment.
        $give = $this->get('/get-involved?as=give')->body();
        $this->assertStringContainsString('name="gifts[]"', $give);
        $this->assertStringNotContainsString('name="amount"', $give);
    }

    // The payment rules ------------------------------------------------

    public function testReturningToTheSiteProvesNothing(): void
    {
        $reference = $this->startGift();

        $this->assertSame('pending', $this->service->confirm($reference), 'Not paid at the provider yet.');
        $this->assertSame('pending', Donation::findByReference($reference)['status']);

        FakeGateway::decline($reference);
        $this->assertSame('failed', $this->service->confirm($reference));
        $this->assertSame('failed', Donation::findByReference($reference)['status']);
    }

    public function testAPaymentForTheWrongAmountIsNeverMarkedPaid(): void
    {
        $reference = $this->startGift();
        FakeGateway::pay($reference, 100);

        $this->assertSame('pending', $this->service->confirm($reference));
        $this->assertSame('pending', Donation::findByReference($reference)['status']);
    }

    public function testBadAndOldWebhooksAreRefusedAndNotStored(): void
    {
        $reference = $this->startGift();
        FakeGateway::pay($reference);
        $before = PaymentEvent::count();

        $good = FakeGateway::webhook('charge.success', $reference);
        $tampered = str_replace($reference, 'EEF-SOMEONE-ELSE', $good['body']);
        $old = FakeGateway::webhook('charge.success', $reference, null, time() - 301);

        foreach ([[$tampered, $good['headers']], [$good['body'], []], [$old['body'], $old['headers']]] as [$body, $headers]) {
            try {
                $this->service->receiveWebhook($body, $headers);
                $this->fail('A bad webhook was accepted.');
            } catch (InvalidWebhook) {
            }
        }

        $this->assertSame($before, PaymentEvent::count());
        $this->assertSame('pending', Donation::findByReference($reference)['status']);
    }

    public function testMoneyIsWholeKoboWithAUniqueReferenceAndOneDonorPerEmail(): void
    {
        $email = 'returning.' . bin2hex(random_bytes(3)) . '@example.org';
        $first = $this->startGift($email, 250050);
        $second = $this->startGift(strtoupper($email), 1000000);

        $this->assertNotSame($first, $second);
        $this->assertMatchesRegularExpression('/^EEF-\d{8}-[A-F0-9]{10}$/', $first);
        $this->assertSame(250050, (int) Donation::findByReference($first)['amount']);
        $this->assertSame('₦2,500.50', money(250050));
        $this->assertSame(Donation::findByReference($first)['donor_id'], Donation::findByReference($second)['donor_id']);
        $this->assertSame(0, (int) Donor::findByEmail($email)['show_publicly'], 'Private unless the donor ticks the box.');

        $this->expectException(ValidationException::class);
        $this->startGift('', 500);
    }

    // Owner screens ----------------------------------------------------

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

    public function testTheOwnerSeesDonationsAndDonorsOthersDoNot(): void
    {
        $reference = $this->startGift('screens.' . bin2hex(random_bytes(3)) . '@example.org');
        FakeGateway::pay($reference);
        $this->service->confirm($reference);
        $pending = $this->startGift();
        $donation = Donation::findByReference($reference);

        foreach (['editor', 'support'] as $role) {
            $_SESSION = [];
            $this->signIn($role);
            foreach (['/manage/donations', '/manage/donors', '/manage/donations/' . $donation['id']] as $uri) {
                $this->assertSame(403, $this->get($uri)->status(), $role . ' ' . $uri);
            }
            $this->assertStringNotContainsString('/manage/donations"', $this->get('/manage')->body());
        }

        $_SESSION = [];
        $this->signIn('owner');
        $list = $this->get('/manage/donations?status=paid')->body();
        $this->assertStringContainsString('Online giving is switched off', $list);
        $this->assertStringContainsString('₦5,000.00', $list);
        $this->assertStringContainsString($reference, $list);

        $detail = $this->get('/manage/donations/' . $donation['id'])->body();
        $this->assertStringContainsString('Test provider (no real money)', $detail);
        $this->assertStringNotContainsString('Check with the provider', $detail, 'Only waiting gifts can be checked.');

        $this->assertStringContainsString('Ada Giver', $this->get('/manage/donors')->body());
        $this->assertSame(200, $this->get('/manage/donors/' . $donation['donor_id'])->status());

        // The provider is asked again only when the Owner presses the button.
        $pendingRow = Donation::findByReference($pending);
        FakeGateway::pay($pending);
        App::instance()->handle(Request::create('POST', '/manage/donations/' . $pendingRow['id'] . '/check', ['_token' => Session::token()]));
        $this->assertSame('paid', Donation::findByReference($pending)['status']);
    }
}
