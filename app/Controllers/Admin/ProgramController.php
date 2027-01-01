<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Program;
use App\Models\Service;
use Core\Request;

final class ProgramController extends ResourceController
{
    private const TONES = ['active' => 'green', 'yearly' => 'green', 'planned' => 'amber', 'to_confirm' => 'grey'];

    protected function path(): string
    {
        return 'programs';
    }

    protected function names(): array
    {
        return ['program', 'Programs'];
    }

    protected function intro(): string
    {
        return 'Each program shows its status on the website, so planned work is never presented as done.';
    }

    protected function columns(): array
    {
        return ['title' => 'Program', 'status' => 'Status', 'published' => 'On website', 'order' => 'Order'];
    }

    protected function listing(Request $request, int $page): array
    {
        $services = Service::adminOptions('title', 'sort_order');
        $tab = (string) $request->query('tab', 'all');
        $where = $tab !== 'all' && isset($services[$tab]) ? ['service_id' => (int) $tab] : [];
        $result = Program::adminSearch((string) $request->query('q', ''), $where, 'service_id, sort_order, id', $page, $this->perPage());

        $tabs = ['all' => ['All', Program::adminSearch()['total']]];
        foreach ($services as $id => $title) {
            $tabs[$id] = [$title, Program::adminSearch('', ['service_id' => (int) $id])['total']];
        }

        $tones = self::TONES;

        return [
            'total' => $result['total'],
            'tabs' => $this->tabs($request, $tabs),
            'rows' => array_map(fn (array $row): array => [
                'cells' => [
                    'title' => ['text' => $row['title'], 'sub' => $services[(string) $row['service_id']] ?? ''],
                    'status' => ['badge' => Program::statusLabel((string) $row['status']), 'tone' => $tones[$row['status']] ?? 'grey'],
                    'published' => (int) $row['is_published'] === 1 ? ['badge' => 'Shown', 'tone' => 'green'] : ['badge' => 'Hidden', 'tone' => 'grey'],
                    'order' => (string) $row['sort_order'],
                ],
                'url' => self::adminUrl('programs/' . $row['id'] . '/edit'),
            ], $result['items']),
        ];
    }

    protected function sections(?array $row): array
    {
        return [
            ['title' => 'Program', 'description' => 'Its name, the pillar it belongs to, and whether it is running or planned.', 'fields' => [
                ['name' => 'title', 'label' => 'Name', 'required' => true, 'value' => $row['title'] ?? ''],
                ['type' => 'row', 'fields' => [
                    ['name' => 'service_id', 'label' => 'Pillar', 'type' => 'select', 'required' => true, 'int' => true, 'options' => Service::adminOptions('title', 'sort_order'), 'value' => (string) ($row['service_id'] ?? '')],
                    ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'required' => true, 'options' => Program::STATUS_LABELS, 'tones' => self::TONES, 'value' => $row['status'] ?? 'planned', 'hint' => 'Planned work is never shown as done.'],
                ]],
                ['name' => 'tagline', 'label' => 'Short line under the name', 'value' => $row['tagline'] ?? '', 'placeholder' => 'Bringing smiles, restoring dignity and renewing hope.'],
                ['name' => 'slug', 'label' => 'Web address', 'value' => $row['slug'] ?? '', 'hint' => 'The end of the page address, such as widows-heart. Leave empty to make it from the name.'],
            ]],
            ['title' => 'Description', 'description' => 'A short summary for cards, then the full description for the program page.', 'fields' => [
                ['name' => 'summary', 'label' => 'Summary', 'type' => 'textarea', 'rows' => 3, 'required' => true, 'value' => $row['summary'] ?? ''],
                ['name' => 'body', 'label' => 'Full description', 'type' => 'richtext', 'value' => $row['body'] ?? ''],
            ]],
            ['title' => 'Photo', 'description' => 'Only programs that have run should show a photo. Planned programs show the cloth pattern.', 'fields' => [
                ['name' => 'image_id', 'label' => 'Photo', 'type' => 'media', 'options' => self::photoChoices(), 'value' => (string) ($row['image_id'] ?? '')],
            ]],
            ['title' => 'On the website', 'fields' => [
                ['name' => 'is_published', 'label' => 'Show this program on the website', 'type' => 'checkbox', 'value' => (string) ($row['is_published'] ?? 1)],
                ['name' => 'is_featured', 'label' => 'Feature it', 'type' => 'checkbox', 'value' => (string) ($row['is_featured'] ?? 0)],
                ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'value' => (string) ($row['sort_order'] ?? 0), 'hint' => 'Lower numbers come first.'],
            ]],
            self::seoSection($row),
        ];
    }

    protected function rules(?array $row): array
    {
        return [
            'title' => 'required|string|max:190',
            'service_id' => 'required|integer',
            'status' => 'required|in:' . implode(',', array_keys(Program::STATUS_LABELS)),
            'tagline' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:190',
            'summary' => 'required|string|max:2000',
            'image_id' => 'nullable|integer',
            'is_published' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ] + self::seoRules();
    }

    protected function messages(): array
    {
        return ['title.required' => 'Please enter the program’s name.', 'summary.required' => 'Please write a short summary.'];
    }

    protected function prepare(array $data, ?array $row): array
    {
        $data['slug'] = self::uniqueSlug($data['slug'], (string) $data['title'], $row !== null ? (int) $row['id'] : null, Program::adminSlugTaken(...));
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    protected function find(int $id): ?array
    {
        return Program::adminFind($id);
    }

    protected function persist(?int $id, array $data): int
    {
        return Program::adminSave($id, $data);
    }

    protected function remove(array $row): void
    {
        Program::adminDelete((int) $row['id']);
    }

    protected function publicUrl(array $row): ?string
    {
        return (int) $row['is_published'] === 1 ? url('/programs/' . $row['slug']) : null;
    }
}
