<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Category;
use App\Models\Post;
use Core\Request;
use Core\Validator;

/**
 * News and stories.
 */
final class PostController extends ResourceController
{
    protected function path(): string
    {
        return 'news';
    }

    protected function names(): array
    {
        return ['story', 'News'];
    }

    protected function intro(): string
    {
        return 'Announcements, activities and community stories. Published stories appear on the website’s News page, and the three newest also show on the home page under “Latest news”. The News link appears in the website’s menu once the first story is published. Drafts stay hidden.';
    }

    protected function listActions(): array
    {
        return [['Open the News page', url('/news'), 'external', 'ghost']];
    }

    protected function columns(): array
    {
        return ['title' => 'Story', 'category' => 'Category', 'status' => 'Status', 'date' => 'Date'];
    }

    protected function listing(Request $request, int $page): array
    {
        $categories = Category::adminOptions('name', 'sort_order');
        $drafts = $request->query('tab') === 'drafts';
        $result = Post::adminSearch((string) $request->query('q', ''), $drafts ? ['published_at' => null] : [], 'id DESC', $page, $this->perPage());

        return [
            'total' => $result['total'],
            'tabs' => $this->tabs($request, [
                'all' => ['All', Post::adminSearch()['total']],
                'drafts' => ['Drafts', Post::adminSearch('', ['published_at' => null])['total']],
            ]),
            'rows' => array_map(function (array $row) use ($categories): array {
                $published = $row['published_at'] !== null;
                $scheduled = $published && strtotime((string) $row['published_at']) > time();

                return [
                    'cells' => [
                        'title' => ['text' => $row['title'], 'sub' => mb_strimwidth((string) ($row['excerpt'] ?? ''), 0, 80, '…')],
                        'category' => $categories[(string) $row['category_id']] ?? '',
                        'status' => match (true) {
                            ! $published => ['badge' => 'Draft', 'tone' => 'grey'],
                            $scheduled => ['badge' => 'Scheduled', 'tone' => 'amber'],
                            default => ['badge' => 'Published', 'tone' => 'green'],
                        },
                        'date' => self::shortDate($row['published_at'] ?? $row['created_at']),
                    ],
                    'url' => self::adminUrl('news/' . $row['id'] . '/edit'),
                ];
            }, $result['items']),
        ];
    }

    protected function sections(?array $row): array
    {
        $published = $row !== null && $row['published_at'] !== null;

        return [
            ['title' => 'Story', 'fields' => [
                ['name' => 'title', 'label' => 'Headline', 'required' => true, 'value' => $row['title'] ?? ''],
                ['name' => 'category_id', 'label' => 'Category', 'type' => 'select', 'int' => true, 'options' => Category::adminOptions('name', 'sort_order'), 'value' => (string) ($row['category_id'] ?? '')],
                ['name' => 'excerpt', 'label' => 'Short summary', 'type' => 'textarea', 'rows' => 2, 'value' => $row['excerpt'] ?? '', 'hint' => 'One or two sentences, shown on the news page.'],
                ['name' => 'body', 'label' => 'The story', 'type' => 'richtext', 'required' => true, 'value' => $row['body'] ?? ''],
            ]],
            ['title' => 'Photo', 'description' => 'Without a photo, the cloth pattern is shown.', 'fields' => [
                ['name' => 'image_id', 'label' => 'Photo', 'type' => 'media', 'options' => self::photoChoices(), 'value' => (string) ($row['image_id'] ?? '')],
            ]],
            ['title' => 'Publishing', 'description' => 'Keep it as a draft until it is ready.', 'fields' => [
                ['name' => 'state', 'label' => 'Status', 'type' => 'radio-cards', 'required' => true, 'value' => $published ? 'published' : 'draft', 'options' => ['draft' => 'Draft', 'published' => 'Published'], 'hints' => ['draft' => 'Only the team can see it.', 'published' => 'Shown on the website.']],
                ['name' => 'published_at', 'label' => 'Publish date', 'type' => 'datetime-local', 'value' => $published ? date('Y-m-d\TH:i', strtotime((string) $row['published_at']) ?: time()) : '', 'hint' => 'Leave empty for now. A future date publishes it then.'],
                ['name' => 'slug', 'label' => 'Web address', 'value' => $row['slug'] ?? '', 'hint' => 'Leave empty to make it from the headline.'],
            ]],
            self::seoSection($row),
        ];
    }

    protected function rules(?array $row): array
    {
        return [
            'title' => 'required|string|max:190',
            'category_id' => 'nullable|integer',
            'excerpt' => 'nullable|string|max:500',
            'body' => 'required|string',
            'image_id' => 'nullable|integer',
            'state' => 'required|in:draft,published',
            'published_at' => 'nullable|datetime',
            'slug' => 'nullable|string|max:190',
        ] + self::seoRules();
    }

    protected function messages(): array
    {
        return ['title.required' => 'Please write a headline.', 'body.required' => 'Please write the story.'];
    }

    protected function prepare(array $data, ?array $row): array
    {
        $data['slug'] = self::uniqueSlug($data['slug'], (string) $data['title'], $row !== null ? (int) $row['id'] : null, Post::adminSlugTaken(...));
        $data['published_at'] = $data['state'] === 'published' ? ($data['published_at'] ?? date('Y-m-d H:i:s')) : null;
        unset($data['state']);

        if ($row === null) {
            $data['author_id'] = (int) $this->user()['id'];
        }

        return $data;
    }

    protected function find(int $id): ?array
    {
        return Post::adminFind($id);
    }

    protected function persist(?int $id, array $data): int
    {
        return Post::adminSave($id, $data);
    }

    protected function remove(array $row): void
    {
        Post::adminDelete((int) $row['id']);
    }

    protected function publicUrl(array $row): ?string
    {
        return $row['published_at'] !== null && strtotime((string) $row['published_at']) <= time() ? url('/news/' . $row['slug']) : null;
    }
}
