<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Media;
use App\Models\Program;
use App\Models\Service;
use Core\Controller;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

final class ServiceController extends Controller
{
    public function index(Request $request): Response
    {
        $services = array_map(static function (array $service): array {
            $service['programs'] = Program::forService((int) $service['id']);

            return $service;
        }, Service::published());

        return $this->view('pages/services/index', [
            'title' => 'Our services',
            'description' => 'Two pillars: Humanitarian Love and Social Support, and Digital Innovation and Youth Empowerment.',
            'services' => $services,
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $service = Service::findPublishedBySlug($slug) ?? throw new NotFoundException();
        $programs = Program::forService((int) $service['id']);

        return $this->view('pages/services/show', [
            'title' => $service['title'],
            'description' => $service['seo_description'] ?: $service['summary'],
            'service' => $service,
            'programs' => $programs,
            'images' => Media::findMany(array_map('intval', array_column($programs, 'image_id'))),
        ]);
    }
}
