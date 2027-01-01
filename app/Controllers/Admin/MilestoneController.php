<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Album;
use App\Models\Milestone;
use App\Models\Program;
use Core\Request;

/**
 * The Recent work timeline on the home and about pages.
 */
final class MilestoneController extends ResourceController
{
    private const PRECISION = ['day' => 'The exact day', 'month' => 'Only the month', 'year' => 'Only the year'];

    protected function path(): string
    {
        return 'timeline';
    }

    protected function names(): array
    {
        return ['timeline entry', 'Timeline'];
    }

    protected function intro(): string
    {
        return 'The Recent work timeline on the home and about pages. Each entry can open its photo album.';
    }

    protected function columns(): array
    {
        return ['title' => 'Entry', 'date' => 'Date', 'shown' => 'On timeline'];
    }

    protected function listing(Request $request, int $page): array
    {
        $result = Milestone::adminSearch((string) $request->query('q', ''), [], 'happened_on DESC', $page, $this->perPage());

        return [
            'total' => $result['total'],
            'tabs' => self::sectionTabs('timeline'),
            'rows' => array_map(fn (array $row): array => [
                'cells' => [
                    'title' => ['text' => $row['title'], 'sub' => trim(($row['description'] ?? '') . ($row['location'] ? ', ' . $row['location'] : ''), ', ')],
                    'date' => Milestone::formatDate((string) $row['happened_on'], (string) $row['date_precision']),
                    'shown' => (int) $row['is_featured'] === 1 ? ['badge' => 'Shown', 'tone' => 'green'] : ['badge' => 'Hidden', 'tone' => 'grey'],
                ],
                'url' => self::adminUrl('timeline/' . $row['id'] . '/edit'),
            ], $result['items']),
        ];
    }

    /**
     * Timeline and Impact numbers share one menu, as two tabs.
     *
     * @return list<array{label: string, url: string, active: bool}>
     */
    public static function sectionTabs(string $current): array
    {
        return [
            ['label' => 'Timeline', 'url' => self::adminUrl('timeline'), 'active' => $current === 'timeline'],
            ['label' => 'Impact numbers', 'url' => self::adminUrl('impact'), 'active' => $current === 'impact'],
        ];
    }

    protected function sections(?array $row): array
    {
        return [
            ['title' => 'Entry', 'fields' => [
                ['name' => 'title', 'label' => 'Title', 'required' => true, 'value' => $row['title'] ?? '', 'placeholder' => 'Christmas Outreach'],
                ['name' => 'description', 'label' => 'Line under the title', 'value' => $row['description'] ?? '', 'placeholder' => 'The Widows’ Heart'],
                ['type' => 'row', 'fields' => [
                    ['name' => 'happened_on', 'label' => 'Date', 'type' => 'date', 'required' => true, 'value' => $row['happened_on'] ?? ''],
                    ['name' => 'date_precision', 'label' => 'How much of the date is known', 'type' => 'choice', 'required' => true, 'options' => self::PRECISION, 'value' => $row['date_precision'] ?? 'day', 'hint' => '“Only the month” shows December 2024.'],
                ]],
                ['name' => 'location', 'label' => 'Place', 'value' => $row['location'] ?? ''],
            ]],
            ['title' => 'Links', 'description' => 'The album opens from the timeline’s “See the photos”.', 'fields' => [
                ['type' => 'row', 'fields' => [
                    ['name' => 'album_id', 'label' => 'Photo album', 'type' => 'select', 'int' => true, 'options' => Album::adminOptions('title', 'happened_on DESC'), 'value' => (string) ($row['album_id'] ?? '')],
                    ['name' => 'program_id', 'label' => 'Program', 'type' => 'select', 'int' => true, 'options' => Program::adminOptions('title', 'sort_order'), 'value' => (string) ($row['program_id'] ?? '')],
                ]],
            ]],
            ['title' => 'On the website', 'fields' => [
                ['name' => 'is_featured', 'label' => 'Show on the timeline', 'type' => 'checkbox', 'value' => (string) ($row['is_featured'] ?? 1)],
                ['name' => 'sort_order', 'label' => 'Order on the same date', 'type' => 'number', 'value' => (string) ($row['sort_order'] ?? 0)],
            ]],
        ];
    }

    protected function rules(?array $row): array
    {
        return [
            'title' => 'required|string|max:190',
            'description' => 'nullable|string|max:500',
            'happened_on' => 'required|date',
            'date_precision' => 'required|in:day,month,year',
            'location' => 'nullable|string|max:190',
            'album_id' => 'nullable|integer',
            'program_id' => 'nullable|integer',
            'is_featured' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ];
    }

    protected function prepare(array $data, ?array $row): array
    {
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    protected function find(int $id): ?array
    {
        return Milestone::adminFind($id);
    }

    protected function persist(?int $id, array $data): int
    {
        return Milestone::adminSave($id, $data);
    }

    protected function remove(array $row): void
    {
        Milestone::adminDelete((int) $row['id']);
    }
}
