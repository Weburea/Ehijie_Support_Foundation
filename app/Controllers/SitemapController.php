<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Album;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Service;
use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * sitemap.xml lists every public page that should be found; robots.txt points
 * search engines to it. Outside production, robots.txt asks them to stay away.
 */
final class SitemapController extends Controller
{
    private const PAGES = ['/', '/about', '/services', '/programs', '/events', '/gallery', '/news', '/get-involved', '/contact', '/privacy', '/terms', '/cookies'];

    /** Fixed pages whose text is edited in the admin, by address. */
    private const PAGE_KEYS = ['/' => 'home', '/about' => 'about', '/privacy' => 'privacy', '/terms' => 'terms', '/cookies' => 'cookies'];

    public function sitemap(Request $request): Response
    {
        $entries = [];
        foreach (self::PAGES as $path) {
            $page = isset(self::PAGE_KEYS[$path]) ? Page::findByKey(self::PAGE_KEYS[$path]) : null;
            $entries[] = [$path, $page['updated_at'] ?? $page['created_at'] ?? null];
        }

        $groups = [
            '/services/' => Service::published(),
            '/programs/' => Program::published(),
            '/events/' => Event::forSitemap(),
            '/news/' => Post::forSitemap(),
            '/gallery/' => Album::published(),
        ];
        foreach ($groups as $prefix => $rows) {
            foreach ($rows as $row) {
                $entries[] = [$prefix . $row['slug'], $row['updated_at'] ?? $row['created_at'] ?? null];
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($entries as [$path, $changed]) {
            $xml .= '  <url><loc>' . htmlspecialchars(url($path), ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
            if (is_string($changed) && ($time = strtotime($changed)) !== false) {
                $xml .= '<lastmod>' . date('Y-m-d', $time) . '</lastmod>';
            }
            $xml .= "</url>\n";
        }
        $xml .= '</urlset>' . "\n";

        return new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function robots(Request $request): Response
    {
        $text = config('app.env') === 'production'
            ? "User-agent: *\nDisallow: /api/\n\nSitemap: " . url('/sitemap.xml') . "\n"
            : "# Not the live website: please do not index.\nUser-agent: *\nDisallow: /\n";

        return new Response($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
