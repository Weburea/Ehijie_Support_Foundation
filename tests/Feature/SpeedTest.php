<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Media;
use App\Services\ImageUploader;
use Core\App;
use Core\Request;
use Core\Response;
use PHPUnit\Framework\TestCase;

/**
 * Step 12: the parts of speed, motion and access that the server controls.
 * Lighthouse scores and the motion itself are checked in a browser; see the
 * step 12 notes in the commit.
 */
final class SpeedTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_ACCEPT_ENCODING']);
    }

    private function home(): string
    {
        return App::instance()->handle(Request::create('GET', '/'))->body();
    }

    public function testPagesAreCompressedOnlyWhenTheBrowserAcceptsIt(): void
    {
        $html = '<!doctype html><title>Test</title>' . str_repeat('<p>Love in action. Hope for humanity.</p>', 100);

        $_SERVER['HTTP_ACCEPT_ENCODING'] = 'gzip, deflate, br';
        $response = Response::html($html);
        ob_start();
        $response->send();
        $sent = (string) ob_get_clean();
        $this->assertSame('gzip', $response->header('Content-Encoding'));
        $this->assertStringContainsString('Accept-Encoding', (string) $response->header('Vary'));
        $this->assertSame($html, gzdecode($sent));
        $this->assertLessThan(strlen($html) / 5, strlen($sent));

        unset($_SERVER['HTTP_ACCEPT_ENCODING']);
        $plain = Response::html($html);
        ob_start();
        $plain->send();
        $this->assertSame($html, ob_get_clean());
        $this->assertNull($plain->header('Content-Encoding'));

        // Tiny responses and images are left alone.
        $_SERVER['HTTP_ACCEPT_ENCODING'] = 'gzip';
        $small = Response::html('<p>Hi</p>');
        ob_start();
        $small->send();
        $this->assertSame('<p>Hi</p>', ob_get_clean());
    }

    public function testTheHeroImageIsFetchedFirstAndTheVideoWaits(): void
    {
        $html = $this->home();

        $this->assertMatchesRegularExpression('#<img src="[^"]*hero-poster-1024\.webp"\s+srcset="[^"]*hero-poster-640\.webp 640w, [^"]*hero-poster-1024\.webp 1024w"\s+sizes="100vw" width="1024" height="576" alt="" fetchpriority="high"#', $html);
        $this->assertMatchesRegularExpression('#<video x-ref="video"[^>]*preload="none"#', $html);
        $this->assertStringNotContainsString('poster=', $html);
        $this->assertStringNotContainsString('hero-poster.webp', $html);
    }

    public function testThePhotoViewerDoesNotDownloadItsLargePhotoUntilOpened(): void
    {
        // The test database has no photos, so check the templates: the viewer's image has
        // no src of its own (lightbox.js sets it on opening) and no fixed size.
        foreach (['pages/home.php', 'pages/gallery/show.php', 'pages/styleguide.php'] as $view) {
            $source = (string) file_get_contents(base_path('resources/views/' . $view));
            $this->assertSame(1, preg_match_all('#<img x-bind:src="src" x-bind:alt="alt" class="h-auto [^"]+">#', $source), $view);
        }
        $script = (string) file_get_contents(base_path('resources/js/components/lightbox.js'));
        $this->assertStringContainsString('return this.opened ? this.current.src : null;', $script);
    }

    public function testMotionIsMarkedButNothingIsHiddenInTheHtml(): void
    {
        $html = $this->home();

        $this->assertStringContainsString('data-motion="timeline"', $html);
        $this->assertStringContainsString('class="render-later ', $html);
        // Motion only adds movement: no element starts hidden in the page itself.
        $this->assertDoesNotMatchRegularExpression('#data-motion="[^"]+"[^>]*(hidden|style=|opacity-0|invisible)#', $html);

        $about = App::instance()->handle(Request::create('GET', '/about'))->body();
        $this->assertStringContainsString('data-motion="timeline"', $about);
    }

    public function testTheCookieBannerComesFirstForKeyboardUsers(): void
    {
        $html = $this->home();
        $skip = strpos($html, 'Skip to content');
        $banner = strpos($html, 'id="cookie-banner-title"');
        $header = strpos($html, '<header');

        $this->assertNotFalse($banner);
        $this->assertTrue($skip < $banner && $banner < $header, 'Skip link, then the banner, then the header.');
    }

    public function testTheMainFontsArePreloadedWhenBuilt(): void
    {
        if (vite_font('archivo-normal-latin') === '') {
            $this->markTestSkipped('Run "npm run build" first.');
        }
        $html = $this->home();
        foreach (['archivo-normal-latin', 'plus-jakarta-sans-normal-latin'] as $font) {
            $this->assertStringContainsString('<link rel="preload" href="' . vite_font($font) . '" as="font" type="font/woff2" crossorigin>', $html);
        }
        $this->assertStringNotContainsString('latin-ext', implode('', array_filter(explode("\n", $html), static fn ($l) => str_contains($l, 'rel="preload"'))));
    }

    public function testPhotosCanBeRemadeFromTheirOriginalsUnderTheSameAddresses(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        $image = imagecreatetruecolor(1200, 900);
        for ($i = 0; $i < 300; $i++) {
            imagefilledellipse($image, random_int(0, 1200), random_int(0, 900), 80, 80, imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        }
        imagejpeg($image, $path, 95);
        $id = ImageUploader::store($path, 'recompress-test.jpg', 'Coloured circles for a test', 'center', null);
        $media = Media::find($id);

        $total = ImageUploader::regenerate($media);

        $this->assertIsInt($total);
        $this->assertGreaterThan(0, $total);
        foreach ($media['sizes'] as $file) {
            $this->assertFileExists(base_path('public/' . $file), 'Same address as before');
            unlink(base_path('public/' . $file));
        }
        foreach (glob(base_path('storage/uploads/' . preg_replace('#^uploads/(.+)-\d+\.webp$#', '$1', (string) reset($media['sizes'])) . '.*')) ?: [] as $original) {
            unlink($original);
        }
        $this->assertNull(ImageUploader::regenerate(['sizes' => ['480' => 'uploads/none/missing-480.webp']]));
    }
}
