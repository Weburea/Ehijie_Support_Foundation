<?php

declare(strict_types=1);

namespace App\Services\Payments;

use RuntimeException;

/**
 * A webhook that must be ignored: wrong signature, too old, or unreadable.
 */
final class InvalidWebhook extends RuntimeException
{
}
