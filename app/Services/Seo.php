<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Media;
use Core\App;

/**
 * Everything in the page <head> that search engines and link previews read:
 * title, description, canonical address, robots, Open Graph, X card, region,
 * and Schema.org data (the foundation, the website, breadcrumbs, plus any
 * nodes a page adds, such as an Event or NewsArticle).
 *
 * Pages pass "title" and "description" as before, and may add "seo":
 *   title (search title, overrides the page title), description, image (a media row),
 *   image_alt, type (website or article), schema (list of nodes), published, modified,
 *   canonical (a path), noindex.
 *
 * Dummy contact details never appear here: only confirmed settings are used.
 */
final class Seo
{
    private const TITLE_LIMIT = 65;

    private const DESCRIPTION_LIMIT = 155;

    /** Parent pages that are not in the header menu. */
    private const LABELS = [
        '/news' => 'News',
        '/get-involved' => 'Get involved',
    ];

    /**
     * @param array<string, mixed> $page The layout's data.
     * @return array<string, mixed>
     */
    public static function build(array $page): array
    {
        $seo = is_array($page['seo'] ?? null) ? $page['seo'] : [];
        $request = App::instance()->request();
        $path = $request?->path() ?? '/';
        $siteName = (string) config('seo.site_name');

        $name = trim((string) ($seo['title'] ?? $page['title'] ?? ''));
        $title = self::title($name, $siteName);
        $description = self::description((string) ($seo['description'] ?? $page['description'] ?? ''))
            ?: self::description((string) config('seo.description'));
        $canonical = self::canonical((string) ($seo['canonical'] ?? $path), $request?->query() ?? []);
        $noindex = ! empty($page['noindex']) || ! empty($seo['noindex']) || config('app.env') !== 'production';

        $image = ShareImage::fromMedia(is_array($seo['image'] ?? null) ? $seo['image'] : null) ?? ShareImage::fallback();
        if (! empty($seo['image_alt'])) {
            $image['alt'] = (string) $seo['image_alt'];
        }

        $graph = [self::organization(), self::website()];
        if ($path !== '/' && $name !== '') {
            $graph[] = self::breadcrumbs($path, (string) ($page['title'] ?? $name), $canonical);
        }
        foreach ((array) ($seo['schema'] ?? []) as $node) {
            if (is_array($node) && $node !== []) {
                $graph[] = $node;
            }
        }

        $xHandle = self::xHandle(Settings::confirmed('x'));

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large',
            'og' => [
                'type' => in_array($seo['type'] ?? '', ['article', 'website'], true) ? $seo['type'] : 'website',
                'title' => $name !== '' ? $name : $siteName,
                'description' => $description,
                'url' => $canonical,
                'site_name' => $siteName,
                'locale' => (string) config('seo.locale', 'en_NG'),
                'image' => $image,
                'published' => self::isoDate($seo['published'] ?? null),
                'modified' => self::isoDate($seo['modified'] ?? null),
            ],
            'twitter_site' => $xHandle,
            'placename' => self::placename(),
            'jsonld' => self::json(['@context' => 'https://schema.org', '@graph' => $graph]),
        ];
    }

    /**
     * The "seo" data for an item with Search and sharing fields: its search title,
     * and its share image, or the given photo when none was chosen.
     *
     * @param array<string, mixed> $row
     * @param array<string, mixed>|null $image A media row.
     * @return array<string, mixed>
     */
    public static function item(array $row, ?array $image = null): array
    {
        $shareId = $row['seo_image_id'] ?? null;
        $share = $shareId !== null ? Media::find((int) $shareId) : null;

        return array_filter([
            'title' => trim((string) ($row['seo_title'] ?? '')) ?: null,
            'image' => $share ?? $image,
        ], static fn (mixed $value): bool => $value !== null);
    }

    // Schema.org ---------------------------------------------------------

    public static function organizationId(): string
    {
        return url('/') . '#organization';
    }

    /**
     * The foundation as an NGO. No registration number, ratings or impact figures
     * until they are verified; no dummy contact details.
     *
     * @return array<string, mixed>
     */
    private static function organization(): array
    {
        $node = [
            '@type' => 'NGO',
            '@id' => self::organizationId(),
            'name' => (string) config('seo.site_name'),
            'url' => url('/'),
            'logo' => [
                '@type' => 'ImageObject',
                'url' => asset('assets/brand/icon-512.png'),
                'width' => 512,
                'height' => 512,
            ],
            'slogan' => Settings::get('slogan', (string) config('seo.slogan')),
            'description' => (string) config('seo.description'),
            'areaServed' => ['@type' => 'Country', 'name' => 'Nigeria'],
        ];

        $sameAs = [];
        foreach (['facebook', 'instagram', 'youtube', 'linkedin', 'tiktok', 'x'] as $network) {
            $link = Settings::confirmed($network);
            if (preg_match('#^https://#', $link)) {
                $sameAs[] = $link;
            }
        }
        if ($sameAs !== []) {
            $node['sameAs'] = $sameAs;
        }

        $email = Settings::confirmed('contact_email');
        if ($email !== '') {
            $node['email'] = $email;
        }
        $phone = Settings::confirmed('phone');
        if ($phone !== '') {
            $node['telephone'] = $phone;
        }
        $address = Settings::confirmed('address');
        if ($address !== '') {
            $node['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $address, 'addressCountry' => 'NG'];
        }

        return $node;
    }

    /**
     * @return array<string, mixed>
     */
    private static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => url('/') . '#website',
            'url' => url('/'),
            'name' => (string) config('seo.site_name'),
            'inLanguage' => 'en-NG',
            'publisher' => ['@id' => self::organizationId()],
        ];
    }

    /**
     * Home, then each parent page, then this page, worked out from the address
     * the same way the page header shows them.
     *
     * @return array<string, mixed>
     */
    private static function breadcrumbs(string $path, string $title, string $canonical): array
    {
        $labels = self::LABELS;
        foreach ((array) config('app.navigation', []) as $item) {
            $labels[(string) $item['path']] = (string) $item['label'];
        }

        $items = [['name' => 'Home', 'item' => url('/')]];
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));
        $parent = '';
        foreach (array_slice($segments, 0, -1) as $segment) {
            $parent .= '/' . $segment;
            if (isset($labels[$parent])) {
                $items[] = ['name' => $labels[$parent], 'item' => url($parent)];
            }
        }
        $items[] = ['name' => $title, 'item' => $canonical];

        $list = [];
        foreach ($items as $i => $item) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $item['name'], 'item' => $item['item']];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    /**
     * An Event: dates as the foundation confirmed them, the venue only once confirmed.
     *
     * @param array<string, mixed> $event
     * @param array{url: string}|null $image
     * @return array<string, mixed>
     */
    public static function event(array $event, ?array $image): array
    {
        $timeConfirmed = (int) ($event['time_confirmed'] ?? 0) === 1;
        $start = (string) $event['starts_at'];
        $end = (string) ($event['ends_at'] ?? '');
        $venue = (int) ($event['venue_confirmed'] ?? 0) === 1 ? trim((string) ($event['venue'] ?? '')) : '';
        $town = trim((string) ($event['address'] ?? ''));

        $address = ['@type' => 'PostalAddress', 'addressCountry' => 'NG'];
        if ($town !== '') {
            $address['addressLocality'] = $town;
        }

        $node = [
            '@type' => 'Event',
            '@id' => url('/events/' . $event['slug']) . '#event',
            'name' => (string) $event['title'],
            'url' => url('/events/' . $event['slug']),
            'startDate' => $timeConfirmed ? date(DATE_ATOM, strtotime($start) ?: 0) : substr($start, 0, 10),
            'eventStatus' => 'https://schema.org/' . match ((string) $event['status']) {
                'cancelled' => 'EventCancelled',
                'postponed' => 'EventPostponed',
                default => 'EventScheduled',
            },
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => [
                '@type' => 'Place',
                'name' => $venue !== '' ? $venue : ($town !== '' ? $town : 'Venue to be confirmed'),
                'address' => $address,
            ],
            'organizer' => ['@id' => self::organizationId()],
        ];
        if ($end !== '') {
            $node['endDate'] = $timeConfirmed ? date(DATE_ATOM, strtotime($end) ?: 0) : substr($end, 0, 10);
        }
        $summary = trim((string) ($event['summary'] ?? ''));
        if ($summary !== '') {
            $node['description'] = $summary;
        }
        if ($image !== null) {
            $node['image'] = [$image['url']];
        }

        return $node;
    }

    /**
     * @param array<string, mixed> $post
     * @param array{url: string}|null $image
     * @return array<string, mixed>
     */
    public static function article(array $post, ?array $image): array
    {
        $node = [
            '@type' => 'NewsArticle',
            '@id' => url('/news/' . $post['slug']) . '#article',
            'headline' => mb_strimwidth((string) $post['title'], 0, 110, '…'),
            'mainEntityOfPage' => url('/news/' . $post['slug']),
            'datePublished' => self::isoDate($post['published_at'] ?? null),
            'dateModified' => self::isoDate($post['updated_at'] ?? null) ?? self::isoDate($post['published_at'] ?? null),
            'author' => ! empty($post['author_name'])
                ? ['@type' => 'Person', 'name' => (string) $post['author_name']]
                : ['@id' => self::organizationId()],
            'publisher' => ['@id' => self::organizationId()],
        ];
        if ($image !== null) {
            $node['image'] = [$image['url']];
        }
        $excerpt = trim((string) ($post['excerpt'] ?? ''));
        if ($excerpt !== '') {
            $node['description'] = $excerpt;
        }

        return $node;
    }

    /**
     * A YouTube video shown in an album. The upload date is when it was added here.
     *
     * @param array<string, mixed> $video
     * @return array<string, mixed>|null
     */
    public static function video(array $video, string $youtubeId, string $pageUrl, ?string $description): ?array
    {
        if (! preg_match('/^[A-Za-z0-9_-]{6,20}$/', $youtubeId)) {
            return null;
        }

        return [
            '@type' => 'VideoObject',
            'name' => (string) $video['title'],
            'description' => $description !== null && $description !== '' ? $description : (string) $video['title'],
            'thumbnailUrl' => ['https://i.ytimg.com/vi/' . $youtubeId . '/hqdefault.jpg'],
            'uploadDate' => self::isoDate($video['created_at'] ?? null),
            'contentUrl' => 'https://www.youtube.com/watch?v=' . $youtubeId,
            'embedUrl' => 'https://www.youtube.com/embed/' . $youtubeId,
            'url' => $pageUrl,
            'publisher' => ['@id' => self::organizationId()],
        ];
    }

    // Helpers ------------------------------------------------------------

    /**
     * "Page | Site", or just the page title when that would be too long for search results.
     */
    private static function title(string $name, string $siteName): string
    {
        if ($name === '' || $name === $siteName) {
            return $siteName . ' | ' . Settings::get('slogan', (string) config('seo.slogan'));
        }
        $full = $name . config('seo.title_separator', ' | ') . $siteName;

        return mb_strlen($full) <= self::TITLE_LIMIT ? $full : $name;
    }

    private static function description(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));
        if (mb_strlen($text) <= self::DESCRIPTION_LIMIT) {
            return $text;
        }
        $cut = mb_substr($text, 0, self::DESCRIPTION_LIMIT - 1);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space !== false && $space > 100 ? mb_substr($cut, 0, $space) : $cut, " ,;:.-") . '…';
    }

    /**
     * The page's own address. Only "page" is kept from the query, for lists.
     *
     * @param array<string, mixed> $query
     */
    private static function canonical(string $path, array $query): string
    {
        $page = isset($query['page']) && is_string($query['page']) && ctype_digit($query['page']) ? (int) $query['page'] : 1;

        return url($path) . ($page > 1 ? '?page=' . $page : '');
    }

    private static function isoDate(mixed $value): ?string
    {
        return is_string($value) && $value !== '' && ($time = strtotime($value)) !== false ? date(DATE_ATOM, $time) : null;
    }

    /**
     * "@handle" from an X profile link, for the X card.
     */
    private static function xHandle(string $link): ?string
    {
        return preg_match('#^https://(?:www\.)?(?:x|twitter)\.com/([A-Za-z0-9_]{1,15})/?$#', $link, $m) ? '@' . $m[1] : null;
    }

    /**
     * The town for geo.placename, once the office address is confirmed.
     */
    private static function placename(): ?string
    {
        $address = Settings::confirmed('address');

        return $address !== '' ? $address : null;
    }

    /**
     * JSON that is safe inside a <script> element.
     *
     * @param array<string, mixed> $data
     */
    private static function json(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }
}
