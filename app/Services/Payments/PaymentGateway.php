<?php

declare(strict_types=1);

namespace App\Services\Payments;

/**
 * A payment provider. Phase one has only FakeGateway, for tests. Paystack is
 * added in phase two as PaystackGateway, with no change to DonationService.
 *
 * Donations are passed as database rows (arrays), as everywhere in this app.
 */
interface PaymentGateway
{
    /** Short name stored with each donation and event, such as "fake" or "paystack". */
    public function name(): string;

    /**
     * Start a payment for a pending donation and return where to send the donor.
     *
     * @param array<string, mixed> $donation A donations row.
     */
    public function initialize(array $donation, string $email, string $callbackUrl): PaymentRedirect;

    /**
     * Ask the provider, server to server, what happened to a payment.
     * The donor returning to the site proves nothing; only this does.
     */
    public function verify(string $reference): PaymentResult;

    /**
     * Check a webhook's signature and age, and read it.
     *
     * @param array<string, string> $headers Lower-case names.
     * @throws InvalidWebhook When the signature is wrong or the event is too old.
     */
    public function parseWebhook(string $rawBody, array $headers): PaymentEvent;
}
