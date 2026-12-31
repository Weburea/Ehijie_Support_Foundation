<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Page;
use App\Services\AdminAuth;
use Core\Request;

/**
 * The text and photos of the fixed pages: Home, About, and the Privacy, Terms
 * and Cookies policies. Pages cannot be added or deleted here.
 */
final class PageController extends ResourceController
{
    private const LEGAL = ['privacy', 'terms', 'cookies'];

    private const PATHS = ['home' => '/', 'about' => '/about', 'privacy' => '/privacy', 'terms' => '/terms', 'cookies' => '/cookies'];

    protected function path(): string
    {
        return 'pages';
    }

    protected function names(): array
    {
        return ['page', 'Pages'];
    }

    protected function intro(): string
    {
        return 'The words and photos on the Home and About pages, and the policies.';
    }

    protected function canAdd(): bool
    {
        return false;
    }

    protected function canDelete(): bool
    {
        return false;
    }

    protected function columns(): array
    {
        return ['title' => 'Page', 'state' => 'Status', 'updated' => 'Last changed'];
    }

    protected function listing(Request $request, int $page): array
    {
        $rows = array_map(fn (array $row): array => [
            'cells' => [
                'title' => ['text' => $row['title'], 'sub' => self::PATHS[$row['key']] ?? ''],
                'state' => $row['needs_review'] ? ['badge' => 'Waiting for approval', 'tone' => 'amber'] : ['badge' => 'Live', 'tone' => 'green'],
                'updated' => $row['updated_at'] ? self::shortDate((string) $row['updated_at']) : 'Not yet',
            ],
            'url' => self::adminUrl('pages/' . $row['id'] . '/edit'),
        ], Page::adminList((string) $request->query('q', '')));

        return ['rows' => $rows, 'total' => count($rows)];
    }

    protected function find(int $id): ?array
    {
        $page = Page::adminFind($id);

        // The form reads values from the row, so the JSON fields sit beside the columns.
        return $page === null ? null : $page['fields'] + $page;
    }

    protected function publicUrl(array $row): ?string
    {
        return isset(self::PATHS[$row['key']]) ? url(self::PATHS[$row['key']]) : null;
    }

    protected function sections(?array $row): array
    {
        $row ??= [];
        $key = (string) ($row['key'] ?? '');
        $photos = self::photoChoices();

        $sections = match (true) {
            $key === 'home' => self::homeSections($row, $photos),
            $key === 'about' => self::aboutSections($row, $photos),
            in_array($key, self::LEGAL, true) => self::legalSections($row),
            default => [],
        };
        $sections[] = self::seoSection($row);

        return $sections;
    }

    protected function rules(?array $row): array
    {
        $rules = match ((string) ($row['key'] ?? '')) {
            'home' => [
                'hero_heading' => 'required|string|max:120',
                'hero_subheading' => 'nullable|string|max:200',
                'hero_text' => 'nullable|string|max:600',
                'intro' => 'required|string|max:1500',
                'widows_heart_heading' => 'required|string|max:120',
                'widows_heart_tagline' => 'nullable|string|max:200',
                'widows_heart_text' => 'nullable|string|max:1500',
                'widows_heart_scripture' => 'nullable|string|max:60',
                'get_involved_heading' => 'required|string|max:120',
                'get_involved_text' => 'nullable|string|max:600',
            ],
            'about' => [
                'intro' => 'required|string|max:800',
                'story' => 'nullable|string|max:6000',
                'divine_vision' => 'nullable|string|max:3000',
                'divine_mission' => 'nullable|string|max:3000',
                'divine_closing' => 'nullable|string|max:400',
                'vision' => 'required|string|max:400',
                'vision_detail' => 'nullable|string|max:3000',
                'mission' => 'required|string|max:400',
                'mission_detail' => 'nullable|string|max:3000',
                'purpose' => 'required|string|max:400',
                'purpose_detail' => 'nullable|string|max:3000',
                'values' => 'nullable|string|max:4000',
                'philosophy' => 'nullable|string|max:200',
                'faith' => 'nullable|string|max:6000',
                'alignment' => 'nullable|string|max:1500',
                'alignment_note' => 'nullable|string|max:600',
                'roadmap' => 'nullable|string|max:4000',
                'roadmap_note' => 'nullable|string|max:600',
            ],
            default => ['body' => 'required|string|max:100000'],
        };

        return $rules + self::seoRules();
    }

    protected function messages(): array
    {
        return ['body.required' => 'The page needs some text.'];
    }

    /**
     * Text boxes that hold several paragraphs or "Name: description" lines become lists again.
     */
    protected function prepare(array $data, ?array $row): array
    {
        foreach ($this->fieldsWith('list', $row) as $name => $kind) {
            if (array_key_exists($name, $data)) {
                $data[$name] = match ($kind) {
                    'pairs' => self::toPairs((string) $data[$name]),
                    'lines' => self::toLines((string) $data[$name]),
                    default => self::toParagraphs((string) $data[$name]),
                };
            }
        }

        return $data;
    }

    protected function persist(?int $id, array $data): int
    {
        $page = Page::adminFind((int) $id) ?? [];
        $fields = (array) ($page['fields'] ?? []);

        $seoTitle = $data['seo_title'] ?? null;
        $seoDescription = $data['seo_description'] ?? null;
        $seoImageId = isset($data['seo_image_id']) ? (int) $data['seo_image_id'] : null;
        $needsReview = (bool) ($page['needs_review'] ?? false);
        if (array_key_exists('approved', $data)) {
            $needsReview = ! $data['approved'];
        }
        unset($data['seo_title'], $data['seo_description'], $data['seo_image_id'], $data['approved']);

        foreach ($data as $name => $value) {
            $fields[$name] = $value;
        }

        Page::saveAdmin((int) $id, $fields, $needsReview, $seoTitle, $seoDescription, $seoImageId, isset(AdminAuth::user()['id']) ? (int) AdminAuth::user()['id'] : null);

        return (int) $id;
    }

    protected function remove(array $row): void
    {
        // Fixed pages are never deleted: canDelete() is false.
    }

    // Sections -----------------------------------------------------------

    /**
     * @param array<string, mixed> $row
     * @param list<array<string, mixed>> $photos
     * @return list<array<string, mixed>>
     */
    private static function homeSections(array $row, array $photos): array
    {
        $v = static fn (string $name): string => is_scalar($row[$name] ?? null) ? (string) $row[$name] : '';

        return [
            [
                'title' => 'Top of the page',
                'description' => 'The first words visitors read, over the video.',
                'fields' => [
                    ['name' => 'hero_heading', 'label' => 'Main heading', 'required' => true, 'value' => $v('hero_heading')],
                    ['name' => 'hero_subheading', 'label' => 'Second line', 'value' => $v('hero_subheading')],
                    ['name' => 'hero_text', 'label' => 'Short paragraph', 'type' => 'textarea', 'rows' => 3, 'value' => $v('hero_text')],
                ],
            ],
            [
                'title' => 'Who we are',
                'description' => 'The introduction under the video, with its photos.',
                'fields' => [
                    ['name' => 'intro', 'label' => 'Introduction', 'type' => 'textarea', 'rows' => 5, 'required' => true, 'value' => $v('intro')],
                    ['name' => 'who_images[]', 'label' => 'Photos', 'type' => 'media-multi', 'options' => $photos, 'value' => array_map('strval', (array) ($row['who_images'] ?? [])), 'hint' => 'Choose two or three.'],
                ],
            ],
            [
                'title' => 'The Widows’ Heart',
                'description' => 'The signature program, on the green band.',
                'fields' => [
                    ['name' => 'widows_heart_heading', 'label' => 'Heading', 'required' => true, 'value' => $v('widows_heart_heading')],
                    ['name' => 'widows_heart_tagline', 'label' => 'Tagline', 'value' => $v('widows_heart_tagline')],
                    ['name' => 'widows_heart_text', 'label' => 'Paragraph', 'type' => 'textarea', 'rows' => 4, 'value' => $v('widows_heart_text')],
                    ['name' => 'widows_heart_scripture', 'label' => 'Scripture reference', 'value' => $v('widows_heart_scripture'), 'hint' => 'For example Job 29:13.'],
                    ['name' => 'widows_heart_image', 'label' => 'Main photo', 'type' => 'media', 'options' => $photos, 'value' => $v('widows_heart_image')],
                    ['name' => 'widows_heart_slides[]', 'label' => 'Slideshow photos', 'type' => 'media-multi', 'options' => $photos, 'value' => array_map('strval', (array) ($row['widows_heart_slides'] ?? [])), 'hint' => 'They change every few seconds. Choose three to six.'],
                ],
            ],
            [
                'title' => 'Get involved',
                'description' => 'The invitation near the bottom of the page.',
                'fields' => [
                    ['name' => 'get_involved_heading', 'label' => 'Heading', 'required' => true, 'value' => $v('get_involved_heading')],
                    ['name' => 'get_involved_text', 'label' => 'Paragraph', 'type' => 'textarea', 'rows' => 3, 'value' => $v('get_involved_text')],
                    ['name' => 'get_involved_image', 'label' => 'Photo', 'type' => 'media', 'options' => $photos, 'value' => $v('get_involved_image'), 'hint' => 'Also shown on the Get involved page.'],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param list<array<string, mixed>> $photos
     * @return list<array<string, mixed>>
     */
    private static function aboutSections(array $row, array $photos): array
    {
        $v = static fn (string $name): string => is_scalar($row[$name] ?? null) ? (string) $row[$name] : '';
        $paragraphs = static fn (string $name): string => is_array($row[$name] ?? null) ? implode("\n\n", $row[$name]) : $v($name);
        $pairs = static fn (string $name): string => implode("\n", array_map(static fn ($pair): string => is_array($pair) ? implode(': ', $pair) : (string) $pair, (array) ($row[$name] ?? [])));
        $paragraphHint = 'Leave an empty line between paragraphs.';
        $pairHint = 'One per line: the name, a colon, then the description.';
        $lines = static fn (string $name): string => implode("
", array_map('strval', (array) ($row[$name] ?? [])));

        return [
            [
                'title' => 'Our story',
                'fields' => [
                    ['name' => 'intro', 'label' => 'Introduction', 'type' => 'textarea', 'rows' => 3, 'required' => true, 'value' => $v('intro'), 'hint' => 'Under the page title.'],
                    ['name' => 'story', 'label' => 'Story', 'type' => 'textarea', 'rows' => 10, 'list' => 'paragraphs', 'value' => $paragraphs('story'), 'hint' => $paragraphHint],
                    ['name' => 'story_image', 'label' => 'Photo beside the story', 'type' => 'media', 'options' => $photos, 'value' => $v('story_image')],
                ],
            ],
            [
                'title' => 'Divine vision and mission',
                'description' => 'The foundation’s calling, in its own words. Shown first, on the green band.',
                'fields' => [
                    ['name' => 'divine_vision', 'label' => 'Our divine vision', 'type' => 'textarea', 'rows' => 6, 'list' => 'paragraphs', 'value' => $paragraphs('divine_vision'), 'hint' => $paragraphHint . ' The first paragraph is shown large.'],
                    ['name' => 'divine_mission', 'label' => 'Our divine mission', 'type' => 'textarea', 'rows' => 7, 'list' => 'lines', 'value' => $lines('divine_mission'), 'hint' => 'One point per line. They are numbered on the page.'],
                    ['name' => 'divine_closing', 'label' => 'Closing words', 'type' => 'textarea', 'rows' => 2, 'list' => 'lines', 'value' => $lines('divine_closing'), 'hint' => 'One line each, such as “To God be all the glory.”'],
                ],
            ],
            [
                'title' => 'Vision, mission and purpose',
                'description' => 'How the calling is put into practice, for communities and partners. One short statement each, then a fuller explanation.',
                'fields' => [
                    ['name' => 'vision', 'label' => 'Vision', 'type' => 'textarea', 'rows' => 2, 'required' => true, 'value' => $v('vision')],
                    ['name' => 'vision_detail', 'label' => 'Vision explained', 'type' => 'textarea', 'rows' => 4, 'list' => 'paragraphs', 'value' => $paragraphs('vision_detail'), 'hint' => $paragraphHint],
                    ['name' => 'mission', 'label' => 'Mission', 'type' => 'textarea', 'rows' => 2, 'required' => true, 'value' => $v('mission')],
                    ['name' => 'mission_detail', 'label' => 'Mission explained', 'type' => 'textarea', 'rows' => 4, 'list' => 'paragraphs', 'value' => $paragraphs('mission_detail'), 'hint' => $paragraphHint],
                    ['name' => 'purpose', 'label' => 'Purpose', 'type' => 'textarea', 'rows' => 2, 'required' => true, 'value' => $v('purpose')],
                    ['name' => 'purpose_detail', 'label' => 'Purpose explained', 'type' => 'textarea', 'rows' => 4, 'list' => 'paragraphs', 'value' => $paragraphs('purpose_detail'), 'hint' => $paragraphHint],
                ],
            ],
            [
                'title' => 'Values and faith',
                'fields' => [
                    ['name' => 'values', 'label' => 'Our values', 'type' => 'textarea', 'rows' => 10, 'list' => 'pairs', 'value' => $pairs('values'), 'hint' => $pairHint . ' For example “Hope: Helping families see a better future.”'],
                    ['name' => 'philosophy', 'label' => 'Guiding line', 'value' => $v('philosophy'), 'hint' => 'For example “Love must be seen in action.”'],
                    ['name' => 'faith', 'label' => 'Inspired by faith', 'type' => 'textarea', 'rows' => 8, 'list' => 'paragraphs', 'value' => $paragraphs('faith'), 'hint' => $paragraphHint],
                    ['name' => 'faith_image', 'label' => 'Photo beside the faith section', 'type' => 'media', 'options' => $photos, 'value' => $v('faith_image')],
                ],
            ],
            [
                'title' => 'Goals and the road ahead',
                'fields' => [
                    ['name' => 'alignment', 'label' => 'How our work fits wider goals', 'type' => 'textarea', 'rows' => 4, 'value' => $v('alignment')],
                    ['name' => 'alignment_note', 'label' => 'Note under it', 'type' => 'textarea', 'rows' => 2, 'value' => $v('alignment_note')],
                    ['name' => 'roadmap', 'label' => 'Phases of growth', 'type' => 'textarea', 'rows' => 6, 'list' => 'pairs', 'value' => $pairs('roadmap'), 'hint' => $pairHint],
                    ['name' => 'roadmap_note', 'label' => 'Note under the phases', 'type' => 'textarea', 'rows' => 2, 'value' => $v('roadmap_note')],
                    ['name' => 'team_image', 'label' => 'Team photo', 'type' => 'media', 'options' => $photos, 'value' => $v('team_image')],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return list<array<string, mixed>>
     */
    private static function legalSections(array $row): array
    {
        return [
            [
                'title' => 'Text',
                'description' => 'Use the heading button for each numbered part.',
                'fields' => [
                    ['name' => 'body', 'label' => 'Page text', 'type' => 'richtext', 'required' => true, 'value' => (string) ($row['body'] ?? '')],
                ],
            ],
            [
                'title' => 'Approval',
                'description' => 'The foundation should read and approve this text before the website launches.',
                'fields' => [
                    ['name' => 'approved', 'label' => 'The foundation has approved this text', 'type' => 'checkbox', 'value' => empty($row['needs_review']) ? '1' : '0'],
                ],
            ],
        ];
    }

    // Helpers ------------------------------------------------------------

    /**
     * Names of the fields that carry an option, with its value.
     *
     * @param array<string, mixed>|null $row
     * @return array<string, mixed>
     */
    private function fieldsWith(string $option, ?array $row): array
    {
        $found = [];
        foreach ($this->sections($row) as $section) {
            foreach ($section['fields'] as $field) {
                if (isset($field[$option])) {
                    $found[(string) $field['name']] = $field[$option];
                }
            }
        }

        return $found;
    }

    /**
     * @return list<string>
     */
    private static function toLines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: []), static fn (string $line): bool => $line !== ''));
    }

    /**
     * @return list<string>
     */
    private static function toParagraphs(string $text): array
    {
        $text = str_replace("\r\n", "\n", $text);

        return array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $text) ?: []), static fn (string $p): bool => $p !== ''));
    }

    /**
     * "Name: description" lines as [name, description] pairs.
     *
     * @return list<array{0: string, 1: string}>
     */
    private static function toPairs(string $text): array
    {
        $pairs = [];
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$name, $description] = array_pad(array_map('trim', explode(':', $line, 2)), 2, '');
            $pairs[] = [$name, $description];
        }

        return $pairs;
    }
}
