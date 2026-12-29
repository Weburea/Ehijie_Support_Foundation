<?php

declare(strict_types=1);

namespace App\Services;

use Core\ErrorHandler;
use Core\Request;
use RuntimeException;

/**
 * Cloudflare Turnstile, an invisible "are you human" check. It is switched off
 * until TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY are set in .env.
 */
final class Turnstile
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public static function enabled(): bool
    {
        return config('app.turnstile.site_key') !== '' && config('app.turnstile.secret_key') !== '';
    }

    /**
     * The widget, for inside a form. Empty when switched off.
     */
    public static function widget(): string
    {
        if (! self::enabled()) {
            return '';
        }

        return '<div class="cf-turnstile mt-2" data-sitekey="' . e((string) config('app.turnstile.site_key')) . '"></div>'
            . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
    }

    /**
     * True when Turnstile is off, or Cloudflare confirms the visitor passed.
     */
    public static function passes(Request $request): bool
    {
        if (! self::enabled()) {
            return true;
        }

        $token = $request->input('cf-turnstile-response');
        if (! is_string($token) || $token === '') {
            return false;
        }

        try {
            $curl = curl_init(self::VERIFY_URL);
            if ($curl === false) {
                throw new RuntimeException('curl could not start.');
            }
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'secret' => config('app.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
            ]);
            $body = curl_exec($curl);
            curl_close($curl);

            $result = is_string($body) ? json_decode($body, true) : null;

            return is_array($result) && ($result['success'] ?? false) === true;
        } catch (\Throwable $e) {
            // If Cloudflare cannot be reached, let the message through rather than lose it.
            ErrorHandler::log($e);

            return true;
        }
    }
}
