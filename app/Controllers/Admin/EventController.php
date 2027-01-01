<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Event;
use App\Models\Program;
use Core\Request;

final class EventController extends ResourceController
{
    private const STATUSES = [
        'scheduled' => 'Coming up',
        'completed' => 'Took place',
        'postponed' => 'Postponed',
        'cancelled' => 'Cancelled',
    ];

    private const TONES = ['scheduled' => 'blue', 'completed' => 'green', 'postponed' => 'amber', 'cancelled' => 'red'];

    protected function path(): string
    {
        return 'events';
    }

    protected function names(): array
    {
        return ['event', 'Events'];
    }

    protected function intro(): string
    {
        return 'Outreaches and gatherings. The next one coming up shows on the home page with a countdown.';
    }

    protected function columns(): array
    {
        return ['title' => 'Event', 'when' => 'When', 'status' => 'Status', 'published' => 'On website'];
    }

    protected function listing(Request $request, int $page): array
    {
        $tab = (string) $request->query('tab', 'all');
        $where = isset(self::STATUSES[$tab]) ? ['status' => $tab] : [];
        $result = Event::adminSearch((string) $request->query('q', ''), $where, 'starts_at DESC', $page, $this->perPage());

        $tabs = ['all' => ['All', Event::adminSearch()['total']]];
        foreach (['scheduled', 'completed'] as $status) {
            $tabs[$status] = [self::STATUSES[$status], Event::adminSearch('', ['status' => $status])['total']];
        }

        $tones = self::TONES;

        return [
            'total' => $result['total'],
            'tabs' => $this->tabs($request, $tabs),
            'rows' => array_map(fn (array $row): array => [
                'cells' => [
                    'title' => ['text' => $row['title'], 'sub' => event_place($row)],
                    'when' => ['text' => self::shortDate((string) $row['starts_at']), 'sub' => (int) $row['time_confirmed'] === 1 ? date('g:i a', strtotime((string) $row['starts_at']) ?: time()) : 'Time not shown'],
                    'status' => ['badge' => self::STATUSES[$row['status']] ?? $row['status'], 'tone' => $tones[$row['status']] ?? 'grey'],
                    'published' => (int) $row['is_published'] === 1 ? ['badge' => 'Shown', 'tone' => 'green'] : ['badge' => 'Hidden', 'tone' => 'grey'],
                ],
                'url' => self::adminUrl('events/' . $row['id'] . '/edit'),
            ], $result['items']),
        ];
    }

    protected function sections(?array $row): array
    {
        $date = static fn (?string $value): string => $value ? date('Y-m-d\TH:i', strtotime($value) ?: time()) : '';

        return [
            ['title' => 'Event', 'description' => 'Its name and when it happens.', 'fields' => [
                ['name' => 'title', 'label' => 'Name of the event', 'required' => true, 'value' => $row['title'] ?? '', 'placeholder' => 'Christmas Outreach 2027'],
                ['type' => 'row', 'fields' => [
                    ['name' => 'starts_at', 'label' => 'Starts', 'type' => 'datetime-local', 'required' => true, 'value' => $date($row['starts_at'] ?? null)],
                    ['name' => 'ends_at', 'label' => 'Ends', 'type' => 'datetime-local', 'value' => $date($row['ends_at'] ?? null)],
                ]],
                ['name' => 'time_confirmed', 'label' => 'Show the time', 'type' => 'checkbox', 'value' => (string) ($row['time_confirmed'] ?? 1), 'hint' => 'Untick if only the date is known.'],
                ['type' => 'row', 'fields' => [
                    ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'required' => true, 'options' => self::STATUSES, 'tones' => self::TONES, 'value' => $row['status'] ?? 'scheduled'],
                    ['name' => 'program_id', 'label' => 'Part of which program', 'type' => 'select', 'int' => true, 'options' => Program::adminOptions('title', 'sort_order'), 'value' => (string) ($row['program_id'] ?? '')],
                ]],
            ]],
            ['title' => 'Place', 'description' => 'Where it happens. Visitors get a link to open it in Google Maps.', 'fields' => [
                ['type' => 'row', 'fields' => [
                    ['name' => 'venue', 'label' => 'Venue', 'value' => $row['venue'] ?? '', 'placeholder' => 'Iki Opoji Town Hall'],
                    ['name' => 'address', 'label' => 'Town or address', 'value' => $row['address'] ?? '', 'placeholder' => 'Opoji'],
                ]],
                ['name' => 'venue_confirmed', 'label' => 'Show the venue', 'type' => 'checkbox', 'value' => (string) ($row['venue_confirmed'] ?? 1), 'hint' => 'Untick while the venue is not confirmed. Only the town shows.'],
            ]],
            ['title' => 'Description', 'fields' => [
                ['name' => 'summary', 'label' => 'Short summary', 'type' => 'textarea', 'rows' => 2, 'value' => $row['summary'] ?? ''],
                ['name' => 'body', 'label' => 'More about the event', 'type' => 'richtext', 'value' => $row['body'] ?? ''],
            ]],
            ['title' => 'Photo', 'fields' => [
                ['name' => 'image_id', 'label' => 'Photo', 'type' => 'media', 'options' => self::photoChoices(), 'value' => (string) ($row['image_id'] ?? ''), 'hint' => 'If empty, the event’s album cover is used.'],
            ]],
            ['title' => 'Registration', 'description' => 'Online registration is switched off for the whole site for now.', 'fields' => [
                ['name' => 'registration_open', 'label' => 'Take registrations for this event', 'type' => 'checkbox', 'value' => (string) ($row['registration_open'] ?? 0)],
                ['name' => 'capacity', 'label' => 'Places available', 'type' => 'number', 'value' => (string) ($row['capacity'] ?? ''), 'hint' => 'Leave empty for no limit.'],
            ]],
            ['title' => 'On the website', 'fields' => [
                ['name' => 'is_published', 'label' => 'Show this event on the website', 'type' => 'checkbox', 'value' => (string) ($row['is_published'] ?? 1)],
                ['name' => 'slug', 'label' => 'Web address', 'value' => $row['slug'] ?? '', 'hint' => 'Leave empty to make it from the name.'],
            ]],
            self::seoSection($row),
        ];
    }

    protected function rules(?array $row): array
    {
        return [
            'title' => 'required|string|max:190',
            'starts_at' => 'required|datetime',
            'ends_at' => 'nullable|datetime',
            'time_confirmed' => 'nullable|boolean',
            'status' => 'required|in:' . implode(',', array_keys(self::STATUSES)),
            'program_id' => 'nullable|integer',
            'venue' => 'nullable|string|max:190',
            'address' => 'nullable|string|max:255',
            'venue_confirmed' => 'nullable|boolean',
            'summary' => 'nullable|string|max:2000',
            'image_id' => 'nullable|integer',
            'registration_open' => 'nullable|boolean',
            'capacity' => 'nullable|integer|min:1',
            'is_published' => 'nullable|boolean',
            'slug' => 'nullable|string|max:190',
        ] + self::seoRules();
    }

    protected function messages(): array
    {
        return [
            'title.required' => 'Please give the event a name.',
            'starts_at.required' => 'Please choose when the event starts.',
        ];
    }

    protected function prepare(array $data, ?array $row): array
    {
        $data['slug'] = self::uniqueSlug($data['slug'], (string) $data['title'], $row !== null ? (int) $row['id'] : null, Event::adminSlugTaken(...));
        $data['capacity'] = $data['capacity'] !== null ? (int) $data['capacity'] : null;

        if ($data['ends_at'] !== null && $data['ends_at'] < $data['starts_at']) {
            $this->reject('ends_at', 'The end must be after the start.');
        }

        return $data;
    }

    protected function find(int $id): ?array
    {
        return Event::adminFind($id);
    }

    protected function persist(?int $id, array $data): int
    {
        return Event::adminSave($id, $data);
    }

    protected function remove(array $row): void
    {
        Event::adminDelete((int) $row['id']);
    }

    protected function publicUrl(array $row): ?string
    {
        return (int) $row['is_published'] === 1 ? url('/events/' . $row['slug']) : null;
    }
}
