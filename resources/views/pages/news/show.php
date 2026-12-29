<?php
/** @var Core\View $this */
/** @var array<string, mixed> $post */
/** @var array<string, mixed>|null $image */
/** @var list<array<string, mixed>> $related */
$this->extend('layouts/app', ['title' => $title, 'description' => $description]);
?>
<?= $this->partial('partials/page-header', [
    'title' => $post['title'],
    'eyebrow' => $post['category_name'] ?? 'News',
    'intro' => $post['excerpt'] ?? '',
    'crumbs' => [['News', '/news']],
]) ?>

<article class="container-site section-space grid gap-10 lg:grid-cols-12">
    <div class="lg:col-span-8">
        <p class="text-ink/70">
            <time datetime="<?= e(date('Y-m-d', strtotime((string) $post['published_at']) ?: time())) ?>"><?= e(date('j F Y', strtotime((string) $post['published_at']) ?: time())) ?></time>
            <?php if (! empty($post['author_name'])): ?> · <?= e($post['author_name']) ?><?php endif ?>
        </p>
        <?php if ($image !== null): ?>
            <?= media_img($image, '(min-width: 1024px) 66vw, 100vw', 'mt-6 aspect-[16/9] w-full rounded-card object-cover', true) ?>
        <?php endif ?>
        <div class="prose-site mt-8 text-lg"><?= rich_text($post['body']) ?></div>
    </div>
    <aside class="lg:col-span-4">
        <?= $this->partial('partials/share', ['shareUrl' => url('/news/' . $post['slug']), 'shareTitle' => $post['title']]) ?>
    </aside>
</article>

<?php if ($related !== []): ?>
    <section class="bg-paper" aria-labelledby="related-heading">
        <div class="container-site section-space">
            <h2 id="related-heading" class="heading-section">More stories</h2>
            <ul class="mt-8 grid gap-6 md:grid-cols-3">
                <?php foreach ($related as $item): ?>
                    <li class="border-t-4 border-ember pt-4">
                        <p class="eyebrow text-love"><?= e($item['category_name'] ?? 'News') ?></p>
                        <h3 class="heading-title mt-2"><a href="<?= e(url('/news/' . $item['slug'])) ?>" class="hover:underline"><?= e($item['title']) ?></a></h3>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
    </section>
<?php endif ?>
