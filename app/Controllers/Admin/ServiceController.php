<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Program;
use App\Models\Service;
use Core\Request;

/**
 * The pillars (services) that programs belong to.
 */
final class ServiceController extends ResourceController
{
    protected function path(): string
    {
        return 'pillars';
    }

    protected function names(): array
    {
        return ['pillar', 'Pillars'];
    }

    protected function intro(): string
    {
        return 'The foundation’s two areas of work. Each program belongs to one pillar.';
    }

    protected function columns(): array
    {
        return ['title' => 'Pillar', 'programs' => 'Programs', 'published' => 'On website', 'order' => 'Order'];
    }

    protected function listing(Request $request, int $page): array
    {
        $result = Service::adminSearch((string) $request->query('q', ''), [], 'sort_order, id', $page, $this->perPage());

        return [
            'total' => $result['total'],
            'rows' => array_map(fn (array $row): array => [
                'cells' => [
                    'title' => ['text' => $row['title'], 'sub' => mb_strimwidth((string) $row['summary'], 0, 90, '…')],
                    'programs' => (string) Program::adminSearch('', ['service_id' => (int) $row['id']])['total'],
                    'published' => (int) $row['is_published'] === 1 ? ['badge' => 'Shown', 'tone' => 'green'] : ['badge' => 'Hidden', 'tone' => 'grey'],
                    'order' => (string) $row['sort_order'],
                ],
                'url' => self::adminUrl('pillars/' . $row['id'] . '/edit'),
            ], $result['items']),
        ];
    }

    protected function sections(?array $row): array
    {
        return [
            ['title' => 'Pillar', 'fields' => [
                ['name' => 'title', 'label' => 'Name', 'required' => true, 'value' => $row['title'] ?? ''],
                ['name' => 'slug', 'label' => 'Web address', 'value' => $row['slug'] ?? '', 'hint' => 'Leave empty to make it from the name.'],
                ['name' => 'summary', 'label' => 'Summary', 'type' => 'textarea', 'rows' => 3, 'required' => true, 'value' => $row['summary'] ?? ''],
                ['name' => 'who_we_help', 'label' => 'Who it helps', 'type' => 'textarea', 'rows' => 2, 'value' => $row['who_we_help'] ?? ''],
                ['name' => 'body', 'label' => 'What it covers', 'type' => 'richtext', 'value' => $row['body'] ?? '', 'hint' => 'A list works well here.'],
            ]],
            ['title' => 'On the website', 'fields' => [
                ['name' => 'image_id', 'label' => 'Photo', 'type' => 'media', 'options' => self::photoChoices(), 'value' => (string) ($row['image_id'] ?? '')],
                ['name' => 'is_published', 'label' => 'Show this pillar on the website', 'type' => 'checkbox', 'value' => (string) ($row['is_published'] ?? 1)],
                ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'value' => (string) ($row['sort_order'] ?? 0), 'hint' => 'Lower numbers come first.'],
            ]],
            self::seoSection($row),
        ];
    }

    protected function rules(?array $row): array
    {
        return [
            'title' => 'required|string|max:190',
            'slug' => 'nullable|string|max:190',
            'summary' => 'required|string|max:2000',
            'who_we_help' => 'nullable|string|max:1000',
            'image_id' => 'nullable|integer',
            'is_published' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ] + self::seoRules();
    }

    protected function prepare(array $data, ?array $row): array
    {
        $data['slug'] = self::uniqueSlug($data['slug'], (string) $data['title'], $row !== null ? (int) $row['id'] : null, Service::adminSlugTaken(...));
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    protected function find(int $id): ?array
    {
        return Service::adminFind($id);
    }

    protected function persist(?int $id, array $data): int
    {
        return Service::adminSave($id, $data);
    }

    protected function remove(array $row): void
    {
        Service::adminDelete((int) $row['id']);
    }

    protected function cannotDelete(array $row): ?string
    {
        $count = Program::adminSearch('', ['service_id' => (int) $row['id']])['total'];

        return $count > 0 ? "This pillar has {$count} programs. Move or delete them first." : null;
    }

    protected function publicUrl(array $row): ?string
    {
        return (int) $row['is_published'] === 1 ? url('/services/' . $row['slug']) : null;
    }
}
