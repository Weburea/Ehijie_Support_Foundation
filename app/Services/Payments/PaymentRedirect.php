<?php

declare(strict_types=1);

namespace App\Services\Payments;

/**
 * Where to send the donor to pay.
 */
final readonly class PaymentRedirect
{
    public function __construct(
        public string $url,
        public string $reference,
    ) {
    }
}
