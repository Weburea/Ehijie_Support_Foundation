<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Models\Program;
use App\Services\Seo;
use Core\Controller;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

final class ProgramController extends Controller
{
    public function index(Request $request): Response
    {
        $programs = Program::published();

        $groups = [];
        foreach ($programs as $program) {
            $groups[$program['service_slug']]['title'] = $program['service_title'];
            $groups[$program['service_slug']]['programs'][] = $program;
        }

        return $this->view('pages/programs/index', [
            'title' => 'Our programs',
            'description' => 'Six programs across humanitarian support and youth digital skills, each with an honest status.',
            'groups' => $groups,
            'images' => Media::findMany(array_map('intval', array_column($programs, 'image_id'))),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $program = Program::findPublishedBySlug($slug) ?? throw new NotFoundException();
        $events = Event::forProgram((int) $program['id']);

        // Photos from this program's events, a few from each.
        $photos = [];
        foreach ($events as $event) {
            $album = Album::forEvent((int) $event['id']);
            if ($album !== null) {
                $photos = array_merge($photos, Album::photos((int) $album['id'], 4));
            }
        }

        $image = Media::find($program['image_id'] !== null ? (int) $program['image_id'] : null);

        return $this->view('pages/programs/show', [
            'title' => $program['title'],
            'description' => $program['seo_description'] ?: $program['summary'],
            'seo' => Seo::item($program, $image),
            'program' => $program,
            'image' => $image,
            'events' => $events,
            'photos' => array_slice($photos, 0, 8),
        ]);
    }
}
