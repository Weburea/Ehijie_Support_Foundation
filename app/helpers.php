<?php

declare(strict_types=1);

use Core\App;
use Core\Session;

if (! function_exists('e')) {
    /**
     * Escape a value for HTML. Use for every value printed in a view.
     */
    function e(mixed $value): string
    {
        if ($value instanceof Stringable) {
            $value = (string) $value;
        }

        return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (! function_exists('env')) {
    /**
     * Read an environment value. "true", "false", "null" and "empty" become real values.
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null) {
            return $default;
        }

        return match (strtolower((string) $value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }
}

if (! function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return App::instance()->config($key, $default);
    }
}

if (! function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        return App::instance()->basePath($path);
    }
}

if (! function_exists('url')) {
    /**
     * Full address of a page on this site, such as url('/events').
     */
    function url(string $path = '/'): string
    {
        return config('app.url') . '/' . ltrim($path, '/');
    }
}

if (! function_exists('asset')) {
    /**
     * Address of a built file. Vite sources such as "resources/css/app.css" are looked up
     * in the build manifest and give "" until "npm run build" has been run.
     * Anything else is treated as a file in public/.
     */
    function asset(string $path): string
    {
        if (! str_starts_with($path, 'resources/')) {
            return url($path);
        }

        static $manifest = null;
        if ($manifest === null) {
            $file = base_path('public/assets/build/.vite/manifest.json');
            $manifest = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        }

        $built = $manifest[$path]['file'] ?? null;

        return $built === null ? '' : url('assets/build/' . $built);
    }
}

if (! function_exists('setting')) {
    /**
     * A site setting, such as setting('phone'). "" means hide it.
     */
    function setting(string $key, string $default = ''): string
    {
        return \App\Services\Settings::get($key, $default);
    }
}

if (! function_exists('icon')) {
    /**
     * An inline SVG icon from resources/svg/icons. Decorative unless a label is given.
     */
    function icon(string $name, string $class = 'size-5', string $label = ''): string
    {
        static $cache = [];

        if (! preg_match('/^[a-z0-9-]+$/', $name)) {
            return '';
        }

        $cache[$name] ??= (string) @file_get_contents(base_path('resources/svg/icons/' . $name . '.svg'));
        if ($cache[$name] === '') {
            return '';
        }

        $a11y = $label === ''
            ? 'aria-hidden="true" focusable="false"'
            : 'role="img" aria-label="' . e($label) . '"';

        return preg_replace('/^<svg\b/', '<svg class="' . e($class) . '" ' . $a11y, $cache[$name], 1) ?? '';
    }
}

if (! function_exists('media_img')) {
    /**
     * A responsive <img> for an uploaded image: srcset of the WebP widths, width and
     * height so the page does not jump, and a crop that keeps the subject in view.
     *
     * @param array<string, mixed>|null $media A media row with decoded "sizes".
     * @param string $sizes How wide the image shows, such as "(min-width: 1024px) 50vw, 100vw".
     */
    function media_img(?array $media, string $sizes, string $class = '', bool $eager = false, ?string $alt = null): string
    {
        if ($media === null || empty($media['sizes'])) {
            return '';
        }

        $widths = $media['sizes'];
        ksort($widths, SORT_NUMERIC);
        $srcset = [];
        foreach ($widths as $width => $path) {
            $srcset[] = url((string) $path) . ' ' . (int) $width . 'w';
        }
        $fallback = $widths[960] ?? end($widths);

        $focus = [
            'top' => 'object-top',
            'bottom' => 'object-bottom',
            'left' => 'object-left',
            'right' => 'object-right',
        ][$media['focus'] ?? 'center'] ?? 'object-center';

        return sprintf(
            '<img src="%s" srcset="%s" sizes="%s" width="%d" height="%d" alt="%s" class="%s" loading="%s" decoding="async"%s>',
            e(url((string) $fallback)),
            e(implode(', ', $srcset)),
            e($sizes),
            (int) $media['width'],
            (int) $media['height'],
            e($alt ?? (string) $media['alt_text']),
            e(trim($focus . ' ' . $class)),
            $eager ? 'eager' : 'lazy',
            $eager ? ' fetchpriority="high"' : '',
        );
    }
}

if (! function_exists('media_url')) {
    /**
     * Address of the copy closest to a width, for links and share images.
     *
     * @param array<string, mixed>|null $media
     */
    function media_url(?array $media, int $width = 1600): string
    {
        if ($media === null || empty($media['sizes'])) {
            return '';
        }

        $best = null;
        foreach ($media['sizes'] as $w => $path) {
            if ($best === null || abs((int) $w - $width) < abs((int) $best[0] - $width)) {
                $best = [(int) $w, (string) $path];
            }
        }

        return url($best[1]);
    }
}

if (! function_exists('youtube_id')) {
    /**
     * The video ID from a YouTube address (watch, youtu.be, embed or shorts), or ''.
     */
    function youtube_id(string $url): string
    {
        return preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', $url, $m) ? $m[1] : '';
    }
}

if (! function_exists('money')) {
    /**
     * An amount stored in the smallest unit, for people: money(500000) is "₦5,000.00".
     */
    function money(int $amount, string $currency = 'NGN'): string
    {
        $symbols = ['NGN' => '₦', 'USD' => '$', 'GBP' => '£', 'EUR' => '€'];
        $sign = $amount < 0 ? '-' : '';

        return $sign . ($symbols[$currency] ?? $currency . ' ') . number_format(abs($amount) / 100, 2);
    }
}

if (! function_exists('event_date')) {
    /**
     * "Friday 18 December 2026, 3:00 pm", or the date alone when the time is not confirmed.
     *
     * @param array<string, mixed> $event
     */
    function event_date(array $event, bool $withTime = true): string
    {
        $time = strtotime((string) $event['starts_at']) ?: time();
        $text = date('l j F Y', $time);

        if ($withTime && (int) ($event['time_confirmed'] ?? 0) === 1) {
            $text .= ', ' . date('g:i a', $time);
        }

        return $text;
    }
}

if (! function_exists('site_navigation')) {
    /**
     * The main menu. News joins it, before Contact, once the first story is
     * published, so the menu never leads to an empty page.
     *
     * @return list<array{label: string, path: string}>
     */
    function site_navigation(): array
    {
        $navigation = config('app.navigation', []);
        try {
            if (\App\Models\Post::anyPublished()) {
                array_splice($navigation, max(0, count($navigation) - 1), 0, [['label' => 'News', 'path' => '/news']]);
            }
        } catch (Throwable) {
            // Without the database (an error page), the menu stays as it is.
        }

        return $navigation;
    }
}

if (! function_exists('known_date')) {
    /**
     * "18 December 2026", "December 2024" or "2024", depending on how much of the
     * date is known (day, month or year). Used by the timeline and the albums.
     */
    function known_date(?string $date, string $precision = 'day'): string
    {
        if ($date === null || $date === '') {
            return '';
        }
        $time = strtotime($date) ?: time();

        return match ($precision) {
            'year' => date('Y', $time),
            'month' => date('F Y', $time),
            default => date('j F Y', $time),
        };
    }
}

if (! function_exists('rich_text')) {
    /**
     * Stored rich text (program descriptions, news stories), cleaned by HTML Purifier
     * so only safe tags and links remain. Use this instead of printing HTML directly.
     */
    function rich_text(?string $html): string
    {
        // Links such as href="/contact" point at this site, wherever it is installed.
        return (string) preg_replace('#href="/(?!/)#', 'href="' . rtrim(url('/'), '/') . '/', clean_html($html));
    }
}

if (! function_exists('clean_html')) {
    /**
     * Rich text with only safe tags and links kept. Used before saving admin text,
     * and again before printing it. A Trix heading (h1) becomes an h2, because each
     * page already has its one h1.
     */
    function clean_html(?string $html): string
    {
        static $purifier = null;

        if ($purifier === null) {
            $cache = base_path('storage/cache/purifier');
            if (! is_dir($cache)) {
                mkdir($cache, 0775, true);
            }

            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', $cache);
            $config->set('HTML.Allowed', 'p,div,br,strong,em,b,i,u,del,a[href|title],ul,ol,li,h2,h3,h4,blockquote,pre,table,thead,tbody,tr,th,td');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
            $config->set('AutoFormat.RemoveEmpty', true);
            $purifier = new HTMLPurifier($config);
        }

        $html = (string) preg_replace('#<(/?)h1(\s[^>]*)?>#i', '<$1h2>', (string) $html);

        return trim($purifier->purify($html));
    }
}

if (! function_exists('event_place')) {
    /**
     * Where an event happens. A venue that is not confirmed yet is left out.
     *
     * @param array<string, mixed> $event
     */
    function event_place(array $event): string
    {
        $venue = (int) ($event['venue_confirmed'] ?? 0) === 1 ? (string) ($event['venue'] ?? '') : '';
        $place = implode(', ', array_filter([$venue, (string) ($event['address'] ?? '')]));

        return $place !== '' ? $place : 'Venue to be confirmed';
    }
}

if (! function_exists('active_path')) {
    /**
     * True when the current address is this path or below it, for "current page" marks.
     */
    function active_path(string $path): bool
    {
        $current = Core\Request::stripBaseFolder(
            (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH),
            (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'),
        );
        $current = '/' . trim($current, '/');
        $path = '/' . trim($path, '/');

        return $path === '/' ? $current === '/' : ($current === $path || str_starts_with($current, $path . '/'));
    }
}

if (! function_exists('slugify')) {
    /**
     * A web address part from a title: "The Widows’ Heart" becomes "the-widows-heart".
     */
    function slugify(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = (string) (function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) : $text);
        $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);

        return trim(substr($text, 0, 120), '-') ?: 'item';
    }
}

if (! function_exists('vite_css')) {
    /**
     * Stylesheets that Vite built for a JavaScript entry, such as admin.js.
     *
     * @return list<string>
     */
    function vite_css(string $entry): array
    {
        $file = base_path('public/assets/build/.vite/manifest.json');
        $manifest = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];

        return array_map(static fn (string $css): string => url('assets/build/' . $css), $manifest[$entry]['css'] ?? []);
    }
}

if (! function_exists('vite_font')) {
    /**
     * The built address of a font file, such as vite_font('archivo-normal-latin'), for a
     * preload link. '' when it is not in the build.
     */
    function vite_font(string $name): string
    {
        static $assets = null;
        if ($assets === null) {
            $file = base_path('public/assets/build/.vite/manifest.json');
            $manifest = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
            $assets = $manifest['resources/css/app.css']['assets'] ?? [];
        }

        foreach ($assets as $asset) {
            // Vite adds an 8-character hash, so "latin" never matches "latin-ext".
            if (preg_match('#^assets/' . preg_quote($name, '#') . '-[A-Za-z0-9_-]{8}\.woff2$#', (string) $asset)) {
                return url('assets/build/' . $asset);
            }
        }

        return '';
    }
}

if (! function_exists('old')) {
    /**
     * A value the visitor typed before the form was sent back with errors.
     */
    function old(string $key, string $default = ''): string
    {
        $value = Session::get('old', [])[$key] ?? $default;

        return is_scalar($value) ? (string) $value : $default;
    }
}

if (! function_exists('old_list')) {
    /**
     * Ticked checkboxes from a form that was sent back with errors.
     *
     * @return list<string>
     */
    function old_list(string $key): array
    {
        $value = Session::get('old', [])[$key] ?? [];

        return is_array($value) ? array_values(array_map('strval', array_filter($value, 'is_scalar'))) : [];
    }
}

if (! function_exists('error')) {
    /**
     * The validation message for a field, or "".
     */
    function error(string $field): string
    {
        return (string) (Session::get('errors', [])[$field] ?? '');
    }
}

if (! function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Session::token();
    }
}

if (! function_exists('csrf_field')) {
    /**
     * Hidden form token. Put inside every form that posts.
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(Session::token()) . '">';
    }
}
