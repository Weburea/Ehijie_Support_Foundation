<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\ImpactStat;
use Core\Request;

/**
 * Impact numbers for the home page. The section stays hidden until one is shown.
 * Every number needs a note saying where it comes from.
 */
final class ImpactController extends ResourceController
{
    protected function path(): string
    {
        return 'impact';
    }

    protected function names(): array
    {
        return ['impact number', 'Impact numbers'];
    }

    protected function intro(): string
    {
        return 'Only verified figures, such as households reached. The home page section stays hidden until at least one is shown.';
    }

    protected function columns(): array
    {
        return ['label' => 'Number', 'source' => 'Where it comes from', 'shown' => 'On website'];
    }

    protected function listing(Request $request, int $page): array
    {
        $result = ImpactStat::adminSearch((string) $request->query('q', ''), [], 'sort_order, id', $page, $this->perPage());

        return [
            'total' => $result['total'],
            'tabs' => MilestoneController::sectionTabs('impact'),
            'rows' => array_map(fn (array $row): array => [
                'cells' => [
                    'label' => ['text' => number_format((int) $row['value']) . ($row['suffix'] ?? ''), 'sub' => $row['label']],
                    'source' => (string) $row['source_note'],
                    'shown' => (int) $row['is_published'] === 1 ? ['badge' => 'Shown', 'tone' => 'green'] : ['badge' => 'Hidden', 'tone' => 'grey'],
                ],
                'url' => self::adminUrl('impact/' . $row['id'] . '/edit'),
            ], $result['items']),
        ];
    }

    protected function sections(?array $row): array
    {
        return [
            ['title' => 'Number', 'description' => 'Shown large, with the label underneath.', 'fields' => [
                ['type' => 'row', 'fields' => [
                    ['name' => 'value', 'label' => 'Number', 'type' => 'number', 'required' => true, 'value' => (string) ($row['value'] ?? '')],
                    ['name' => 'suffix', 'label' => 'After the number', 'value' => $row['suffix'] ?? '', 'placeholder' => '+', 'hint' => 'Such as + or %.'],
                ]],
                ['name' => 'label', 'label' => 'What it counts', 'required' => true, 'value' => $row['label'] ?? '', 'placeholder' => 'Households reached at Christmas 2026'],
            ]],
            ['title' => 'Proof', 'description' => 'Donors treat these numbers as evidence. Note where each one comes from.', 'fields' => [
                ['name' => 'source_note', 'label' => 'Where this number comes from', 'type' => 'textarea', 'rows' => 2, 'required' => true, 'value' => $row['source_note'] ?? '', 'placeholder' => 'Distribution register, 18 December 2026'],
            ]],
            ['title' => 'On the website', 'fields' => [
                ['name' => 'is_published', 'label' => 'Show this number', 'type' => 'checkbox', 'value' => (string) ($row['is_published'] ?? 0)],
                ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'value' => (string) ($row['sort_order'] ?? 0)],
            ]],
        ];
    }

    protected function rules(?array $row): array
    {
        return [
            'value' => 'required|integer|min:0',
            'suffix' => 'nullable|string|max:20',
            'label' => 'required|string|max:150',
            'source_note' => 'required|string|max:255',
            'is_published' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ];
    }

    protected function messages(): array
    {
        return ['source_note.required' => 'Please note where this number comes from. Only verified figures go on the website.'];
    }

    protected function prepare(array $data, ?array $row): array
    {
        $data['value'] = (int) $data['value'];
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    protected function find(int $id): ?array
    {
        return ImpactStat::adminFind($id);
    }

    protected function persist(?int $id, array $data): int
    {
        return ImpactStat::adminSave($id, $data);
    }

    protected function remove(array $row): void
    {
        ImpactStat::adminDelete((int) $row['id']);
    }
}
