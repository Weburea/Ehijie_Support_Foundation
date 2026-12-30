<?php

declare(strict_types=1);

namespace App\Services\Payments;

/**
 * A pretend payment provider for tests and for trying the admin screens.
 * It behaves like Paystack where it matters: payments are confirmed only by
 * verify(), and webhooks carry an HMAC SHA-512 signature over the timestamp
 * and raw body, refused after 300 seconds. No money moves and nothing is sent.
 */
final class FakeGateway implements PaymentGateway
{
    private const MAX_AGE = 300;

    /**
     * The provider's own records: reference => amount, currency, status, paid_at.
     *
     * @var array<string, array{amount: int, currency: string, status: string, paid_at: ?string}>
     */
    private static array $payments = [];

    public function name(): string
    {
        return 'fake';
    }

    public function initialize(array $donation, string $email, string $callbackUrl): PaymentRedirect
    {
        $reference = (string) $donation['reference'];
        self::$payments[$reference] = [
            'amount' => (int) $donation['amount'],
            'currency' => (string) $donation['currency'],
            'status' => 'pending',
            'paid_at' => null,
        ];

        // ".invalid" addresses can never be reached, so a fake checkout can never be mistaken for a real one.
        return new PaymentRedirect('https://checkout.fake.invalid/pay/' . rawurlencode($reference) . '?return=' . rawurlencode($callbackUrl), $reference);
    }

    public function verify(string $reference): PaymentResult
    {
        $payment = self::$payments[$reference] ?? null;
        if ($payment === null) {
            return new PaymentResult($reference, 'failed', 0, (string) config('payments.currency', 'NGN'));
        }

        return new PaymentResult($reference, $payment['status'], $payment['amount'], $payment['currency'], $payment['paid_at']);
    }

    public function parseWebhook(string $rawBody, array $headers): PaymentEvent
    {
        $header = (string) ($headers['x-fake-signature'] ?? '');
        if (! preg_match('/^t=(\d+),v1=([a-f0-9]{128})$/', $header, $m)) {
            throw new InvalidWebhook('The webhook has no valid signature header.');
        }
        if (! hash_equals(self::sign((int) $m[1], $rawBody), $m[2])) {
            throw new InvalidWebhook('The webhook signature does not match.');
        }
        if (abs(time() - (int) $m[1]) > self::MAX_AGE) {
            throw new InvalidWebhook('The webhook is older than ' . self::MAX_AGE . ' seconds.');
        }

        $event = json_decode($rawBody, true);
        if (! is_array($event) || ! isset($event['id'], $event['event']) || ! is_string($event['event'])) {
            throw new InvalidWebhook('The webhook body cannot be read.');
        }

        return new PaymentEvent(
            'fake:' . $event['id'],
            $event['event'],
            isset($event['data']['reference']) ? (string) $event['data']['reference'] : null,
            $event,
        );
    }

    // Test helpers: the donor's side and the provider's side -------------

    /**
     * The donor pays. $amount lets a test pretend the provider charged a different sum.
     */
    public static function pay(string $reference, ?int $amount = null): void
    {
        if (isset(self::$payments[$reference])) {
            self::$payments[$reference]['status'] = 'paid';
            self::$payments[$reference]['paid_at'] = date('Y-m-d H:i:s');
            if ($amount !== null) {
                self::$payments[$reference]['amount'] = $amount;
            }
        }
    }

    public static function decline(string $reference): void
    {
        if (isset(self::$payments[$reference])) {
            self::$payments[$reference]['status'] = 'failed';
        }
    }

    /**
     * A signed webhook the provider would send.
     *
     * @return array{body: string, headers: array<string, string>}
     */
    public static function webhook(string $type, string $reference, ?string $eventId = null, ?int $sentAt = null): array
    {
        $sentAt ??= time();
        $body = (string) json_encode([
            'id' => $eventId ?? bin2hex(random_bytes(8)),
            'event' => $type,
            'data' => ['reference' => $reference],
        ], JSON_THROW_ON_ERROR);

        return ['body' => $body, 'headers' => ['x-fake-signature' => 't=' . $sentAt . ',v1=' . self::sign($sentAt, $body)]];
    }

    public static function reset(): void
    {
        self::$payments = [];
    }

    private static function sign(int $timestamp, string $body): string
    {
        return hash_hmac('sha512', $timestamp . '.' . $body, (string) config('payments.fake_secret', 'fake-webhook-secret'));
    }
}
