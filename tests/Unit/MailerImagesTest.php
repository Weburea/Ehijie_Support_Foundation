<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Mailer;
use Core\App;
use PHPUnit\Framework\TestCase;

/**
 * Email images are linked from a web address, not attached, so mail apps such as
 * Gmail do not list the logo and patterns as attachments.
 */
final class MailerImagesTest extends TestCase
{
    private mixed $imageUrl;

    private mixed $appUrl;

    protected function setUp(): void
    {
        $this->imageUrl = config('mail.image_url');
        $this->appUrl = config('app.url');
    }

    protected function tearDown(): void
    {
        App::instance()->setConfig('mail.image_url', $this->imageUrl);
        App::instance()->setConfig('app.url', $this->appUrl);
    }

    public function testCidImagesBecomeWebAddresses(): void
    {
        $html = '<img src="cid:logo"><img src="cid:strip"><img src="cid:medallion"><img src="cid:unknown">';

        $linked = Mailer::linkImages($html, 'https://cdn.example.org/email/');

        $this->assertSame(
            '<img src="https://cdn.example.org/email/logo.png"><img src="https://cdn.example.org/email/strip.png"><img src="https://cdn.example.org/email/medallion.jpg"><img src="">',
            $linked,
        );
    }

    public function testTheSetAddressWinsThenThePublicSiteThenAttaching(): void
    {
        App::instance()->setConfig('mail.image_url', 'https://raw.githubusercontent.com/org/repo/main/public/assets/email/');
        $this->assertSame('https://raw.githubusercontent.com/org/repo/main/public/assets/email', Mailer::imageBase());

        App::instance()->setConfig('mail.image_url', '');
        App::instance()->setConfig('app.url', 'https://ehijiefoundation.org');
        $this->assertStringEndsWith('/assets/email', (string) Mailer::imageBase());
        $this->assertStringStartsWith('https://ehijiefoundation.org', (string) Mailer::imageBase());

        // A site on this computer cannot be reached by Gmail, so images are attached instead.
        foreach (['http://localhost/ehijie-support-foundation-starter', 'http://127.0.0.1:8000', 'http://foundation.test'] as $local) {
            App::instance()->setConfig('app.url', $local);
            $this->assertNull(Mailer::imageBase(), $local);
        }
    }
}
