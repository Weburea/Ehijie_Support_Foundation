<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\Donation;
use App\Models\Donor;
use App\Models\PaymentEvent as StoredEvent;
use Core\ErrorHandler;
use Core\Exceptions\ValidationException;
use InvalidArgumentException;
use RuntimeException;

/**
 * Every donation goes through here, whichever provider takes the money.
 *
 * 1. A donation is saved as "pending", with its own reference, before the donor is sent to pay.
 * 2. Money is a whole number in the smallest unit (kobo), never a decimal.
 * 3. It becomes "paid" only after the server verifies it with the provider and the
 *    amount, currency and reference all match. The donor returning to the site proves nothing.
 * 4. Each webhook event is stored once and processed once, however often it is sent.
 * 5. Card details never reach this site.
 *
 * Nothing here is public while online giving is switched off (FEATURE_DONATIONS=false).
 */
final class DonationService
{
    public function __construct(private readonly PaymentGateway $gateway)
    {
    }

    /**
     * The service with the provider named in config/payments.php.
     */
    public static function make(): self
    {
        return match ((string) config('payments.gateway', 'fake')) {
            'fake' => new self(new FakeGateway()),
            default => throw new RuntimeException('Unknown payment gateway in config/payments.php.'),
        };
    }

    /**
     * Save a pending donation and start the payment. Returns where to send the donor.
     *
     * @param array{name: string, email: string, phone?: ?string, country?: ?string, amount: int,
     *              currency?: string, program_id?: ?int, show_publicly?: bool} $gift
     */
    public function start(array $gift, string $callbackUrl): PaymentRedirect
    {
        $amount = $gift['amount'];
        $currency = strtoupper($gift['currency'] ?? (string) config('payments.currency', 'NGN'));
        if ($amount < (int) config('payments.min_amount', 10000)) {
            throw new ValidationException(['amount' => 'The smallest gift is ' . money((int) config('payments.min_amount', 10000), $currency) . '.']);
        }
        if ($currency !== (string) config('payments.currency', 'NGN')) {
            throw new ValidationException(['currency' => 'Gifts are taken in ' . config('payments.currency', 'NGN') . ' only.']);
        }

        $email = mb_strtolower(trim($gift['email']));
        $donor = Donor::findByEmail($email);
        if ($donor === null) {
            $donorId = Donor::create([
                'name' => $gift['name'],
                'email' => $email,
                'phone' => $gift['phone'] ?? null,
                'country' => $gift['country'] ?? null,
                'show_publicly' => ! empty($gift['show_publicly']) ? 1 : 0,
                'consented_at' => date('Y-m-d H:i:s'),
            ]);
        } else {
            $donorId = (int) $donor['id'];
            Donor::refresh($donorId, $gift['name'], $gift['phone'] ?? null, ! empty($gift['show_publicly']));
        }

        $reference = self::newReference();
        $id = Donation::create([
            'donor_id' => $donorId,
            'program_id' => $gift['program_id'] ?? null,
            'reference' => $reference,
            'amount' => $amount,
            'currency' => $currency,
            'frequency' => 'once',
            'status' => 'pending',
            'gateway' => $this->gateway->name(),
        ]);

        return $this->gateway->initialize(Donation::find($id) ?? [], $email, $callbackUrl);
    }

    /**
     * Ask the provider what happened, and record it. Safe to call any number of times.
     *
     * @return string The donation's status afterwards: paid, pending, failed or abandoned.
     */
    public function confirm(string $reference): string
    {
        $donation = Donation::findByReference($reference) ?? throw new InvalidArgumentException('No donation has this reference.');
        if ($donation['status'] === 'paid') {
            return 'paid';
        }

        $result = $this->gateway->verify($reference);

        if ($result->isPaid()) {
            $matches = $result->reference === $donation['reference']
                && $result->amount === (int) $donation['amount']
                && $result->currency === $donation['currency'];

            if (! $matches) {
                // Leave it pending for a person to look at; never mark paid on a mismatch.
                ErrorHandler::log(new RuntimeException(sprintf(
                    'Payment %s does not match: expected %d %s, provider reported %d %s.',
                    $reference,
                    $donation['amount'],
                    $donation['currency'],
                    $result->amount,
                    $result->currency,
                )));

                return 'pending';
            }

            Donation::markPaid((int) $donation['id'], $result->paidAt ?? date('Y-m-d H:i:s'));

            return 'paid';
        }

        if (in_array($result->status, ['failed', 'abandoned'], true)) {
            Donation::markUnpaid((int) $donation['id'], $result->status);

            return $result->status;
        }

        return 'pending';
    }

    /**
     * A webhook from the provider: check it, store it once, then process it.
     *
     * @param array<string, string> $headers Lower-case names.
     * @return bool True when the event was new; false when it had been received before.
     * @throws InvalidWebhook
     */
    public function receiveWebhook(string $rawBody, array $headers): bool
    {
        $event = $this->gateway->parseWebhook($rawBody, $headers);

        $id = StoredEvent::record($this->gateway->name(), $event->key, $event->type, $event->payload);
        if ($id === null) {
            return false;
        }

        // Even a signed "charge.success" is checked with the provider before anything is marked paid.
        if ($event->isSuccessfulCharge() && $event->reference !== null && Donation::findByReference($event->reference) !== null) {
            $this->confirm($event->reference);
        }
        StoredEvent::markProcessed($id);

        return true;
    }

    /**
     * "EEF-20261230-9F3A61C2B4". Unique, and says nothing about the donor.
     */
    private static function newReference(): string
    {
        do {
            $reference = 'EEF-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        } while (Donation::findByReference($reference) !== null);

        return $reference;
    }
}
