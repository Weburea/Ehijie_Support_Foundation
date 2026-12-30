<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Page;
use App\Services\Seo;
use Core\Controller;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

/**
 * Editable text pages: Privacy, Terms and Cookies.
 */
final class PageController extends Controller
{
    public function privacy(Request $request): Response
    {
        return $this->legal('privacy');
    }

    public function terms(Request $request): Response
    {
        return $this->legal('terms');
    }

    public function cookies(Request $request): Response
    {
        return $this->legal('cookies');
    }

    private function legal(string $key): Response
    {
        $page = Page::findByKey($key) ?? throw new NotFoundException();

        return $this->view('pages/legal', [
            'title' => $page['title'],
            'description' => $page['seo_description'] ?? null,
            'seo' => Seo::item($page),
            'page' => $page,
        ]);
    }
}
