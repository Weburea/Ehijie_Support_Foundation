<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Media;
use App\Models\Milestone;
use App\Models\Page;
use App\Models\TeamMember;
use App\Services\Seo;
use Core\Controller;
use Core\Request;
use Core\Response;

final class AboutController extends Controller
{
    public function index(Request $request): Response
    {
        $row = Page::findByKey('about') ?? [];
        $page = $row['fields'] ?? [];
        $media = Media::findMany([$page['story_image'] ?? 0, $page['faith_image'] ?? 0, $page['team_image'] ?? 0]);
        $find = static fn (mixed $id): ?array => $media[(int) $id] ?? null;

        return $this->view('pages/about', [
            'title' => 'About us',
            'description' => ($row['seo_description'] ?? '') ?: 'Our story, vision, mission and values, the faith that inspires our work, the trustees and the road ahead.',
            'seo' => Seo::item($row, $find($page['story_image'] ?? 0)),
            'page' => $page,
            'storyImage' => $find($page['story_image'] ?? 0),
            'faithImage' => $find($page['faith_image'] ?? 0),
            'teamImage' => $find($page['team_image'] ?? 0),
            'trustees' => TeamMember::published(),
            'timeline' => Milestone::timeline(),
        ]);
    }
}
