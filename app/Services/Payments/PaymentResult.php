<?php

declare(strict_types=1);

namespace App\Services\Payments;

/**
 * What the provider says about one payment, read from its verify reply.
 * For Paystack this is data.status, not the top-level status (which only
 * says the API call worked).
 */
final readonly class PaymentResult
{
    /**
     * @param string $status paid, failed, abandoned or pending.
     * @param int $amount Whole number in the smallest unit, such as kobo.
     */
    public function __construct(
        public string $reference,
        public string $status,
        public int $amount,
        public string $currency,
        public ?string $paidAt = null,
    ) {
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
