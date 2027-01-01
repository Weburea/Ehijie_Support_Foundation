<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Services\ImageUploader;
use Core\Exceptions\NotFoundException;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Validator;
use RuntimeException;

/**
 * Photo albums, one for each outreach. The album form holds its details; the
 * photos screen uploads many photos at once and edits their descriptions.
 */
final class AlbumController extends ResourceController
{
    private const MAX_UPLOAD = 30;

    private const PRECISION = ['day' => 'The exact day', 'month' => 'Only the month', 'year' => 'Only the year'];

    protected function path(): string
    {
        return 'gallery';
    }

    protected function names(): array
    {
        return ['album', 'Gallery'];
    }

    protected function intro(): string
    {
        return 'One album for each outreach. Open an album to upload photos and describe them.';
    }

    protected function columns(): array
    {
        return ['cover' => 'Cover', 'title' => 'Album', 'photos' => 'Photos', 'shown' => 'On website'];
    }

    protected function listing(Request $request, int $page): array
    {
        $result = Album::adminSearch((string) $request->query('q', ''), [], 'happened_on DESC, id DESC', $page, $this->perPage());
        $covers = Media::findMany(array_map('intval', array_column($result['items'], 'cover_id')));

        return [
            'total' => $result['total'],
            'rows' => array_map(fn (array $row): array => [
                'cells' => [
                    'cover' => isset($covers[(int) $row['cover_id']]) ? ['image' => $covers[(int) $row['cover_id']]] : '',
                    'title' => ['text' => $row['title'], 'sub' => known_date($row['happened_on'], (string) $row['date_precision'])],
                    'photos' => (string) Album::photoCount((int) $row['id']),
                    'shown' => (int) $row['is_published'] === 1 ? ['badge' => 'Shown', 'tone' => 'green'] : ['badge' => 'Hidden', 'tone' => 'grey'],
                ],
                'url' => self::adminUrl('gallery/' . $row['id'] . '/photos'),
            ], $result['items']),
        ];
    }

    protected function sections(?array $row): array
    {
        return [
            ['title' => 'Album', 'fields' => [
                ['name' => 'title', 'label' => 'Name', 'required' => true, 'value' => $row['title'] ?? '', 'placeholder' => 'Christmas Outreach 2027'],
                ['type' => 'row', 'fields' => [
                    ['name' => 'happened_on', 'label' => 'Date of the outreach', 'type' => 'date', 'value' => $row['happened_on'] ?? ''],
                    ['name' => 'date_precision', 'label' => 'How much of the date is known', 'type' => 'choice', 'required' => true, 'options' => self::PRECISION, 'value' => $row['date_precision'] ?? 'month', 'hint' => '“Only the year” shows 2024. Pick any day in that year above.'],
                ]],
                ['name' => 'event_id', 'label' => 'Event', 'type' => 'select', 'int' => true, 'options' => Event::adminOptions('title', 'starts_at DESC'), 'value' => (string) ($row['event_id'] ?? '')],
                ['name' => 'description', 'label' => 'A few words about it', 'type' => 'textarea', 'rows' => 3, 'value' => $row['description'] ?? ''],
            ]],
            ['title' => 'On the website', 'fields' => [
                ['name' => 'is_published', 'label' => 'Show this album on the website', 'type' => 'checkbox', 'value' => (string) ($row['is_published'] ?? 1)],
                ['name' => 'slug', 'label' => 'Web address', 'value' => $row['slug'] ?? '', 'hint' => 'Leave empty to make it from the name.'],
                ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'value' => (string) ($row['sort_order'] ?? 0)],
            ]],
            self::seoSection($row, withImage: false),
        ];
    }

    protected function rules(?array $row): array
    {
        return [
            'title' => 'required|string|max:190',
            'happened_on' => 'nullable|date',
            'date_precision' => 'nullable|in:day,month,year',
            'event_id' => 'nullable|integer',
            'description' => 'nullable|string|max:2000',
            'is_published' => 'nullable|boolean',
            'slug' => 'nullable|string|max:190',
            'sort_order' => 'nullable|integer',
        ] + self::seoRules(withImage: false);
    }

    protected function prepare(array $data, ?array $row): array
    {
        $data['slug'] = self::uniqueSlug($data['slug'], (string) $data['title'], $row !== null ? (int) $row['id'] : null, Album::adminSlugTaken(...));
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['date_precision'] = $data['date_precision'] ?? 'month';

        return $data;
    }

    protected function find(int $id): ?array
    {
        return Album::adminFind($id);
    }

    protected function persist(?int $id, array $data): int
    {
        return Album::adminSave($id, $data);
    }

    protected function remove(array $row): void
    {
        // The photos stay in the media library; only the album goes.
        Album::adminDelete((int) $row['id']);
    }

    protected function headerActions(array $row): array
    {
        return [['Manage photos', self::adminUrl('gallery/' . $row['id'] . '/photos'), 'images', 'primary']];
    }

    protected function publicUrl(array $row): ?string
    {
        return (int) $row['is_published'] === 1 ? url('/gallery/' . $row['slug']) : null;
    }

    public function store(Request $request): Response
    {
        $response = parent::store($request);

        // After making an album, go straight to adding its photos.
        $location = (string) $response->header('Location');

        return $this->toAdmin(preg_replace('#^.*?/gallery/(\d+)/edit$#', 'gallery/$1/photos', $location) ?? 'gallery', 'Album made. Now add its photos.');
    }

    // Photos screen ----------------------------------------------------

    public function photos(Request $request, string $id): Response
    {
        $album = $this->album($id);

        return $this->view('admin/gallery/photos', [
            'title' => $album['title'],
            'album' => $album,
            'photos' => Album::photos((int) $album['id']),
            'videos' => Album::videos((int) $album['id']),
        ]);
    }

    public function upload(Request $request, string $id): Response
    {
        $album = $this->album($id);
        $files = $request->fileList('photos');

        if ($files === []) {
            throw new ValidationException(['photos' => 'Please choose at least one photo.']);
        }
        if (count($files) > self::MAX_UPLOAD) {
            throw new ValidationException(['photos' => 'Please upload up to ' . self::MAX_UPLOAD . ' photos at a time.']);
        }

        $alt = trim((string) $request->input('alt_text', ''));
        $alt = $alt !== '' ? mb_substr($alt, 0, 255) : 'A photo from the ' . $album['title'];
        $added = 0;
        $failed = [];

        foreach ($files as $file) {
            if (! $file->isValid()) {
                $failed[] = $file->name() . ': ' . $file->errorMessage();
                continue;
            }
            try {
                $mediaId = ImageUploader::store($file->path(), $file->name(), $alt, 'center', (int) $this->user()['id']);
                Album::addPhoto((int) $album['id'], $mediaId);
                if ($album['cover_id'] === null) {
                    Album::setCover((int) $album['id'], $mediaId);
                    $album['cover_id'] = $mediaId;
                }
                $added++;
            } catch (RuntimeException $e) {
                $failed[] = $file->name() . ': ' . $e->getMessage();
            }
        }

        if ($failed !== []) {
            \Core\Session::flash('errors', array_combine(array_map(static fn (int $i): string => 'photo' . $i, array_keys($failed)), $failed));
        }

        return $this->toAdmin(
            'gallery/' . $album['id'] . '/photos',
            $added === 0 ? null : $added . ' ' . ($added === 1 ? 'photo' : 'photos') . ' added. Give each one its own description below.',
        );
    }

    /**
     * Save descriptions, captions and order; set the cover; remove photos from the album.
     */
    public function savePhotos(Request $request, string $id): Response
    {
        $album = $this->album($id);
        $photos = (array) $request->input('photos', []);
        $remove = array_map('intval', (array) $request->input('remove', []));
        $cover = (int) $request->input('cover', 0);
        $errors = [];

        foreach (Album::photos((int) $album['id']) as $photo) {
            $mediaId = (int) $photo['id'];
            if (in_array($mediaId, $remove, true)) {
                Album::removePhoto((int) $album['id'], $mediaId);
                continue;
            }

            $input = is_array($photos[$mediaId] ?? null) ? $photos[$mediaId] : [];
            $alt = trim((string) ($input['alt'] ?? $photo['alt_text']));
            $focus = (string) ($input['focus'] ?? $photo['focus']);
            if (mb_strlen($alt) < 5) {
                $errors['alt' . $mediaId] = 'Photo ' . ($photo['original_name'] ?? '') . ' needs a description of a few words.';
                continue;
            }

            Media::updateDetails($mediaId, mb_substr($alt, 0, 255), in_array($focus, ['center', 'top', 'bottom', 'left', 'right'], true) ? $focus : 'center');
            $caption = trim((string) ($input['caption'] ?? ''));
            Album::updatePhoto((int) $album['id'], $mediaId, (int) ($input['order'] ?? 0), $caption !== '' ? mb_substr($caption, 0, 255) : null);
        }

        if ($cover > 0 && ! in_array($cover, $remove, true)) {
            Album::setCover((int) $album['id'], $cover);
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $this->toAdmin('gallery/' . $album['id'] . '/photos', 'Photos saved.');
    }

    public function addVideo(Request $request, string $id): Response
    {
        $album = $this->album($id);
        $validator = new Validator($request->all(), [
            'video_title' => 'required|string|max:190',
            'video_url' => ['required', 'url', 'max:255', 'regex:~^https://(www\.)?(youtube\.com/(watch\?v=|shorts/)|youtu\.be/)[A-Za-z0-9_-]{11}~'],
        ], [
            'video_title.required' => 'Please give the video a title.',
            'video_url.regex' => 'Please paste a YouTube link, such as https://www.youtube.com/watch?v=… or https://youtu.be/….',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $request->all());
        }

        Album::addVideo((int) $album['id'], $validator->validated()['video_title'], $validator->validated()['video_url'], $request->input('video_featured') === '1');

        return $this->toAdmin('gallery/' . $album['id'] . '/photos', 'Video added.');
    }

    public function deleteVideo(Request $request, string $id, string $videoId): Response
    {
        $album = $this->album($id);
        Album::deleteVideo((int) $album['id'], (int) $videoId);

        return $this->toAdmin('gallery/' . $album['id'] . '/photos', 'Video removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function album(string $id): array
    {
        return ctype_digit($id) ? (Album::adminFind((int) $id) ?? throw new NotFoundException()) : throw new NotFoundException();
    }
}
