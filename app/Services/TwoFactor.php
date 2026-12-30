<?php

declare(strict_types=1);

namespace App\Services;

use LogicException;
use RobThree\Auth\Providers\Qr\IQRCodeProvider;
use RobThree\Auth\TwoFactorAuth;

/**
 * Six-digit login codes from an authenticator app, such as Google Authenticator
 * or Microsoft Authenticator. Secrets are stored encrypted (see Crypt).
 *
 * The setup screen shows the key as text and as an otpauth:// link that phone apps
 * open. No QR image is made, because the library's QR providers would send the
 * secret to an outside website.
 */
final class TwoFactor
{
    private const ISSUER = 'Ehijie Foundation';

    public static function newSecret(): string
    {
        return self::library()->createSecret();
    }

    /**
     * True when the code is right for now (allowing one step either side for clock
     * drift). $slice receives the code's time step, to stop it being used twice.
     */
    public static function verify(string $secret, string $code, ?int &$slice = null): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $timeslice = 0;
        $ok = self::library()->verifyCode($secret, $code, 1, null, $timeslice);
        $slice = $timeslice;

        return $ok;
    }

    /**
     * The link an authenticator app opens to add the account.
     */
    public static function uri(string $email, string $secret): string
    {
        return self::library()->getQRText($email, $secret);
    }

    /**
     * The current code. Used by tests.
     */
    public static function code(string $secret, ?int $time = null): string
    {
        return self::library()->getCode($secret, $time);
    }

    private static function library(): TwoFactorAuth
    {
        return new TwoFactorAuth(new class () implements IQRCodeProvider {
            public function getQRCodeImage(string $qrText, int $size): string
            {
                throw new LogicException('QR images are not made, to keep the secret private.');
            }

            public function getMimeType(): string
            {
                return 'image/png';
            }
        }, self::ISSUER);
    }
}
