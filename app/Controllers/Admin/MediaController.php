<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Media;
use App\Services\ImageUploader;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Validator;
use RuntimeException;

/**
 * Every uploaded image. Each upload is checked and resized by ImageUploader.
 */
final class MediaController extends AdminController
{
    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $result = Media::paginate($page, 30);

        return $this->view('admin/media/index', [
            'title' => 'Media library',
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / 30)),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('admin/form', [
            'title' => 'Upload a photo',
            'crumbs' => [['Media library', self::adminUrl('media')]],
            'intro' => 'Photos of people need their consent, especially children.',
            'back' => [self::adminUrl('media'), 'Media library'],
            'action' => self::adminUrl('media'),
            'submit' => 'Upload photo',
            'multipart' => true,
            'fields' => [
                ['name' => 'photo', 'label' => 'Photo', 'type' => 'file', 'required' => true, 'accept' => 'image/jpeg,image/png,image/webp'],
                ['name' => 'alt_text', 'label' => 'Description', 'required' => true, 'hint' => 'For people who cannot see it, such as “Women receiving food packs at the Opoji outreach”. Do not start with “Photo of”.'],
                ['name' => 'focus', 'label' => 'Keep this part in view when cropped', 'type' => 'select', 'required' => true, 'value' => 'center', 'options' => [
                    'center' => 'The middle', 'top' => 'The top', 'bottom' => 'The bottom', 'left' => 'The left side', 'right' => 'The right side',
                ]],
            ],
        ]);
    }

    public function store(Request $request): Response
    {
        $validator = new Validator($request->all(), [
            'alt_text' => 'required|string|min:5|max:255',
            'focus' => 'required|in:center,top,bottom,left,right',
        ], [
            'alt_text.required' => 'Please describe the photo, for people who cannot see it.',
            'alt_text.min' => 'Please describe the photo in a few words.',
        ]);
        $errors = $validator->errors();

        $file = $request->file('photo');
        if ($file === null || ! $file->isValid()) {
            $errors['photo'] = $file?->errorMessage() ?? 'Please choose a photo.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors, $request->all());
        }

        try {
            ImageUploader::store($file->path(), $file->name(), $validator->validated()['alt_text'], $validator->validated()['focus'], (int) $this->user()['id']);
        } catch (RuntimeException $e) {
            throw new ValidationException(['photo' => $e->getMessage()], $request->all());
        }

        return $this->toAdmin('media', 'Photo uploaded.');
    }
}
