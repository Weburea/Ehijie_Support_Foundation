<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use Core\Exceptions\NotFoundException;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Validator;

/**
 * A content menu with a list, an add form, an edit form and delete, built on the
 * shared list and form screens. Each menu describes its columns, fields and rules;
 * this class does the rest.
 */
abstract class ResourceController extends AdminController
{
    /** The form being saved, so prepare() can send it back with a message. */
    protected ?Request $request = null;

    /** Admin path, such as "programs". */
    abstract protected function path(): string;

    /** @return array{0: string, 1: string} Singular and plural names, such as ['program', 'Programs']. */
    abstract protected function names(): array;

    /** @return array<string, string> Column key => heading. */
    abstract protected function columns(): array;

    /**
     * Rows for the list, already turned into cells.
     *
     * @return array{rows: list<array{cells: array<string, mixed>, url?: string}>, total: int, tabs?: list<array<string, mixed>>}
     */
    abstract protected function listing(Request $request, int $page): array;

    /**
     * Form sections, filled from $row when editing.
     *
     * @param array<string, mixed>|null $row
     * @return list<array{title: string, description?: string, fields: list<array<string, mixed>>}>
     */
    abstract protected function sections(?array $row): array;

    /**
     * @param array<string, mixed>|null $row
     * @return array<string, string|list<string>>
     */
    abstract protected function rules(?array $row): array;

    /** @return array<string, mixed>|null */
    abstract protected function find(int $id): ?array;

    /** @param array<string, mixed> $data */
    abstract protected function persist(?int $id, array $data): int;

    /** @param array<string, mixed> $row */
    abstract protected function remove(array $row): void;

    protected function intro(): string
    {
        return '';
    }

    /**
     * Extra buttons at the top of the list, beside Add.
     *
     * @return list<array{0: string, 1: string, 2?: string, 3?: string}>
     */
    protected function listActions(): array
    {
        return [];
    }

    /** @return array<string, string> Custom messages, keyed "field.rule". */
    protected function messages(): array
    {
        return [];
    }

    /**
     * Last changes before saving, such as filling a web address.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $row
     * @return array<string, mixed>
     */
    protected function prepare(array $data, ?array $row): array
    {
        return $data;
    }

    /**
     * Where the item can be seen on the website, if anywhere.
     *
     * @param array<string, mixed> $row
     */
    protected function publicUrl(array $row): ?string
    {
        return null;
    }

    /**
     * Extra buttons at the top of the edit form.
     *
     * @param array<string, mixed> $row
     * @return list<array{0: string, 1: string, 2?: string, 3?: string}>
     */
    protected function headerActions(array $row): array
    {
        return [];
    }

    /**
     * Why an item cannot be deleted, or null when it can.
     *
     * @param array<string, mixed> $row
     */
    protected function cannotDelete(array $row): ?string
    {
        return null;
    }

    /** Whether new items can be added. Fixed pages cannot. */
    protected function canAdd(): bool
    {
        return true;
    }

    /** Whether items can be deleted at all. */
    protected function canDelete(): bool
    {
        return true;
    }

    protected function perPage(): int
    {
        return 25;
    }

    // Screens --------------------------------------------------------

    public function index(Request $request): Response
    {
        [$singular, $plural] = $this->names();
        $page = max(1, (int) $request->query('page', 1));
        $listing = $this->listing($request, $page);

        $query = array_filter(['tab' => $request->query('tab'), 'q' => $request->query('q')], 'is_string');

        return $this->view('admin/list', [
            'title' => $plural,
            'intro' => $this->intro(),
            'actions' => array_merge($this->listActions(), $this->canAdd() ? [['Add ' . $singular, self::adminUrl($this->path() . '/create'), 'plus']] : []),
            'columns' => $this->columns(),
            'rows' => $listing['rows'],
            'total' => $listing['total'],
            'tabs' => $listing['tabs'] ?? [],
            'search' => true,
            'query' => (string) $request->query('q', ''),
            'empty' => 'Nothing here yet.',
            'rowLabel' => 'Edit',
            'page' => $page,
            'pages' => max(1, (int) ceil($listing['total'] / $this->perPage())),
            'baseUrl' => self::adminUrl($this->path()) . ($query !== [] ? '?' . http_build_query($query) : ''),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->canAdd() || throw new NotFoundException();

        return $this->form(null);
    }

    public function store(Request $request): Response
    {
        $this->canAdd() || throw new NotFoundException();
        $id = $this->persist(null, $this->validated($request, null));

        return $this->toAdmin($this->path() . '/' . $id . '/edit', ucfirst($this->names()[0]) . ' added.');
    }

    public function edit(Request $request, string $id): Response
    {
        return $this->form($this->findOrFail($id));
    }

    public function update(Request $request, string $id): Response
    {
        $row = $this->findOrFail($id);
        $this->persist((int) $row['id'], $this->validated($request, $row));
        $this->keepOldAddress($row, $this->find((int) $row['id']));

        return $this->toAdmin($this->path() . '/' . $row['id'] . '/edit', 'Changes saved.');
    }

    public function destroy(Request $request, string $id): Response
    {
        $row = $this->findOrFail($id);
        $this->canDelete() || throw new NotFoundException();

        if ($request->input('confirm') !== '1') {
            throw new ValidationException(['confirm' => 'Tick the box to confirm you want to delete this.']);
        }
        $reason = $this->cannotDelete($row);
        if ($reason !== null) {
            throw new ValidationException(['confirm' => $reason]);
        }

        $this->remove($row);

        return $this->toAdmin($this->path(), ucfirst($this->names()[0]) . ' deleted.');
    }

    // Helpers --------------------------------------------------------

    /**
     * @param array<string, mixed>|null $row
     */
    private function form(?array $row): Response
    {
        [$singular, $plural] = $this->names();
        $title = $row === null ? 'Add ' . $singular : (string) ($row['title'] ?? $row['label'] ?? $row['name'] ?? ucfirst($singular));

        $sections = $this->sections($row);
        foreach ($sections as $i => $section) {
            if (($section['kind'] ?? '') === 'seo') {
                $sections[$i]['preview']['url'] = ($row !== null ? $this->publicUrl($row) : null) ?? rtrim(url('/'), '/') . '/' . $this->path() . '/…';
            }
        }

        return $this->view('admin/form', [
            'title' => $title,
            'crumbs' => [[$plural, self::adminUrl($this->path())]],
            'back' => [self::adminUrl($this->path()), 'All ' . lcfirst($plural)],
            'action' => self::adminUrl($row === null ? $this->path() : $this->path() . '/' . $row['id']),
            'submit' => $row === null ? 'Add ' . $singular : 'Save changes',
            'sections' => $sections,
            'viewUrl' => $row !== null ? $this->publicUrl($row) : null,
            'headActions' => $row !== null ? $this->headerActions($row) : [],
            'extra' => $row === null || ! $this->canDelete() ? null : ['admin/partials/delete', [
                'action' => self::adminUrl($this->path() . '/' . $row['id'] . '/delete'),
                'singular' => $singular,
                'blocked' => $this->cannotDelete($row),
            ]],
        ]);
    }

    /**
     * Check the form, then turn each field's text into what the database stores.
     *
     * @param array<string, mixed>|null $row
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?array $row): array
    {
        $this->request = $request;
        $fields = $this->fieldList($this->sections($row));
        $rules = $this->rules($row);
        foreach ($fields as $name => $field) {
            $rules[$name] ??= ($field['type'] ?? '') === 'media-multi' ? 'nullable|array' : 'nullable';
        }

        $validator = new Validator($request->all(), $rules, $this->messages());
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $request->all());
        }

        $data = [];
        foreach ($validator->validated() as $name => $value) {
            $type = $fields[$name]['type'] ?? 'text';
            $data[$name] = match (true) {
                $type === 'checkbox' => in_array($value, ['1', 1, true, 'on'], true) ? 1 : 0,
                $type === 'richtext' => $value === null ? null : clean_html((string) $value),
                $type === 'datetime-local' => $value === null ? null : Validator::parseDateTime((string) $value),
                $type === 'media', ! empty($fields[$name]['int']) => $value === null || $value === '' ? null : (int) $value,
                $type === 'media-multi' => array_values(array_map('intval', (array) $value)),
                default => $value === '' ? null : $value,
            };
        }

        $this->storeUploads($request, $fields, $data, $row);

        return $this->prepare($data, $row);
    }

    /**
     * Photos uploaded from the computer in a photo picker. Each goes into the media
     * library; a single picker then uses it in place of the one chosen below, and a
     * picker of several adds it to those chosen. Runs only once the rest of the form
     * is valid, so a rejected form leaves no stray photos behind.
     *
     * @param array<string, array<string, mixed>> $fields
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $row
     */
    private function storeUploads(Request $request, array $fields, array &$data, ?array $row): void
    {
        foreach ($fields as $name => $field) {
            $type = $field['type'] ?? '';
            if ($type !== 'media' && $type !== 'media-multi') {
                continue;
            }
            $files = array_values(array_filter($request->fileList($name . '_upload'), static fn ($file): bool => $file->wasChosen()));
            if ($files === []) {
                continue;
            }

            $alt = trim((string) $request->input($name . '_upload_alt', ''));
            if ($alt === '') {
                $alt = 'Photo for ' . trim((string) ($data['title'] ?? $row['title'] ?? $field['label'] ?? 'the website'));
            }

            $ids = [];
            foreach ($type === 'media' ? array_slice($files, 0, 1) : $files as $file) {
                if (! $file->isValid()) {
                    $this->reject($name, $file->name() . ': ' . $file->errorMessage());
                }
                try {
                    $ids[] = \App\Services\ImageUploader::store($file->path(), $file->name(), mb_substr($alt, 0, 255), 'center', (int) ($this->user()['id'] ?? 0) ?: null);
                } catch (\RuntimeException $e) {
                    $this->reject($name, $file->name() . ': ' . $e->getMessage());
                }
            }

            $data[$name] = $type === 'media'
                ? $ids[0]
                : array_values(array_unique(array_merge((array) ($data[$name] ?? []), $ids)));
        }
    }

    /**
     * Every field by name, including those inside rows.
     *
     * @param list<array{fields: list<array<string, mixed>>}> $sections
     * @return array<string, array<string, mixed>>
     */
    private function fieldList(array $sections): array
    {
        $list = [];
        foreach ($sections as $section) {
            foreach ($section['fields'] as $field) {
                foreach (($field['type'] ?? '') === 'row' ? $field['fields'] : [$field] as $inner) {
                    // "photos[]" is sent as a list called "photos".
                    $list[str_replace('[]', '', (string) $inner['name'])] = $inner;
                }
            }
        }

        return $list;
    }

    /**
     * When an edit changes where the item lives on the website, send the old address
     * to the new one, so shared links and search results keep working.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed>|null $after
     */
    private function keepOldAddress(array $before, ?array $after): void
    {
        $old = $this->publicUrl($before);
        $new = $after !== null ? $this->publicUrl($after) : null;
        if ($old === null || $new === null || $old === $new) {
            return;
        }

        $base = rtrim(url('/'), '/');
        $path = static fn (string $address): string => '/' . ltrim(substr($address, strlen($base)), '/');
        \App\Models\Redirect::record($path($old), $path($new));
    }

    /**
     * Send the form back with one message, keeping what was typed.
     */
    protected function reject(string $field, string $message): never
    {
        throw new ValidationException([$field => $message], $this->request?->all() ?? []);
    }

    /**
     * A web address that is unique in the table: from the given slug, or the title.
     *
     * @param callable(string, ?int): bool $taken
     */
    protected static function uniqueSlug(?string $slug, string $title, ?int $id, callable $taken): string
    {
        $base = slugify($slug !== null && $slug !== '' ? $slug : $title);
        $candidate = $base;
        for ($n = 2; $taken($candidate, $id); $n++) {
            $candidate = $base . '-' . $n;
        }

        return $candidate;
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(string $id): array
    {
        return ctype_digit($id) ? ($this->find((int) $id) ?? throw new NotFoundException()) : throw new NotFoundException();
    }

    /**
     * The "Search and sharing" section: how an item looks on Google and when shared.
     *
     * @param array<string, mixed>|null $row
     * @return array{title: string, description: string, fields: list<array<string, mixed>>}
     */
    protected static function seoSection(?array $row, bool $withImage = true): array
    {
        $fields = [
            ['name' => 'seo_title', 'label' => 'Title for search', 'value' => (string) ($row['seo_title'] ?? ''), 'hint' => 'Up to 70 characters.'],
            ['name' => 'seo_description', 'label' => 'Description for search', 'type' => 'textarea', 'rows' => 2, 'value' => (string) ($row['seo_description'] ?? ''), 'hint' => 'Up to 170 characters.'],
        ];
        if ($withImage) {
            $fields[] = ['name' => 'seo_image_id', 'label' => 'Picture when shared', 'type' => 'media', 'options' => self::photoChoices(), 'value' => (string) ($row['seo_image_id'] ?? ''),
                'hint' => 'Shown in link previews on WhatsApp, Facebook and X. Leave as “No photo” to use the main photo. It is cut to a wide shape around its focus point.'];
        }

        // Shown apart from the main fields, folded, with a preview of the Google result
        // (see admin/form.php): it is optional, and most people can leave it empty.
        $summary = '';
        foreach (['summary', 'excerpt', 'description', 'intro'] as $key) {
            if (is_string($row[$key] ?? null) && trim(strip_tags($row[$key])) !== '') {
                $summary = trim((string) preg_replace('/\s+/u', ' ', strip_tags($row[$key])));
                break;
            }
        }

        return [
            'title' => 'Search and sharing',
            'description' => 'How this looks on Google, and when shared on WhatsApp or Facebook. Leave empty to use the title, summary and main photo.',
            'fields' => $fields,
            'kind' => 'seo',
            'preview' => ['title' => (string) ($row['title'] ?? ''), 'description' => $summary],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected static function seoRules(bool $withImage = true): array
    {
        return ['seo_title' => 'nullable|string|max:70', 'seo_description' => 'nullable|string|max:170']
            + ($withImage ? ['seo_image_id' => 'nullable|integer'] : []);
    }

    /**
     * Photos to choose from, newest first.
     *
     * @return list<array<string, mixed>>
     */
    protected static function photoChoices(): array
    {
        return \App\Models\Media::recent(150);
    }

    /**
     * "18 Dec 2026", for lists.
     */
    protected static function shortDate(?string $date): string
    {
        return $date ? date('j M Y', strtotime($date) ?: time()) : '';
    }

    /**
     * Status tabs for a list, each with its count.
     *
     * @param array<string, array{0: string, 1: int}> $tabs Key => label, count.
     * @return list<array{label: string, url: string, active: bool, count: int}>
     */
    protected function tabs(Request $request, array $tabs): array
    {
        $current = (string) $request->query('tab', array_key_first($tabs));
        $list = [];
        foreach ($tabs as $key => [$label, $count]) {
            $list[] = [
                'label' => $label,
                'url' => self::adminUrl($this->path()) . ($key === array_key_first($tabs) ? '' : '?tab=' . $key),
                'active' => $current === $key,
                'count' => $count,
            ];
        }

        return $list;
    }
}
