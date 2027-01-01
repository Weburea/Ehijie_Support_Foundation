<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Subscriber;

/**
 * Asking to join the newsletter, from the sign-up band or by ticking the box on the
 * contact or Get involved form. Nobody receives news until they click the
 * confirmation link (double opt-in), so a mistyped or borrowed address is never
 * added by someone else.
 */
final class NewsletterSignup
{
    /**
     * Returns the token for the confirmation link, or null when the address is
     * already confirmed and nothing needs sending.
     */
    public static function request(string $email, ?string $name, string $source): ?string
    {
        $subscriber = Subscriber::findByEmail($email);

        return match (true) {
            $subscriber === null => Subscriber::create($email, $name, $source),
            $subscriber['unsubscribed_at'] !== null => Subscriber::restart((int) $subscriber['id'], $name),
            $subscriber['confirmed_at'] === null => (string) $subscriber['token'],
            default => null,
        };
    }

    public static function confirmUrl(string $token): string
    {
        return url('/newsletter/confirm/' . $token);
    }

    /** The page where a subscriber confirms they want to leave. */
    public static function unsubscribeUrl(string $token): string
    {
        return url('/newsletter/unsubscribe/' . $token);
    }

    /** Where mail apps' own Unsubscribe button posts: one click, no page. */
    public static function oneClickUrl(string $token): string
    {
        return url('/webhooks/unsubscribe/' . $token);
    }
}
