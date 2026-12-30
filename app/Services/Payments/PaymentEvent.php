<?php

declare(strict_types=1);

namespace App\Services\Payments;

/**
 * One webhook event, after its signature has been checked. "key" is unique per
 * event, so an event the provider sends again is stored and processed once.
 * (The stored copy is the App\Models\PaymentEvent row.)
 */
final readonly class PaymentEvent
{
    /**
     * @param string $type Such as "charge.success".
     * @param array<string, mixed> $payload The event as received.
     */
    public function __construct(
        public string $key,
        public string $type,
        public ?string $reference,
        public array $payload,
    ) {
    }

    public function isSuccessfulCharge(): bool
    {
        return $this->type === 'charge.success';
    }
}
