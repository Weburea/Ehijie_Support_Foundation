<?php
/** @var Core\View $this */
/** @var list<array<string, mixed>> $posts */
/** @var array<int, array<string, mixed>> $images */
/** @var list<array<string, mixed>> $categories */
/** @var array<string, mixed>|null $category */
/** @var int $page */
/** @var int $pages */
$this->extend('layouts/app', ['title' => $title, 'description' => $description]);
$base = $category !== null ? '/news?category=' . rawurlencode((string) $category['slug']) . '&page=' : '/news?page=';
?>
<?= $this->partial('partials/page-header', [
    'title' => $category['name'] ?? 'News and stories',
    'eyebrow' => 'News',
    'intro' => 'Announcements, activities and community stories from the foundation.',
    'crumbs' => $category !== null ? [['News', '/news']] : [],
]) ?>

<section class="container-site section-space">
    <?php if ($categories !== []): ?>
        <nav aria-label="News categories" class="mb-10">
            <ul class="flex flex-wrap gap-2">
                <li><a href="<?= e(url('/news')) ?>" class="pill min-h-11 px-5 <?= $category === null ? 'bg-ink text-cream' : 'bg-ink/5' ?>" <?= $category === null ? 'aria-current="page"' : '' ?>>All</a></li>
                <?php foreach ($categories as $item): ?>
                    <?php $current = $category !== null && $category['id'] === $item['id'] ?>
                    <li><a href="<?= e(url('/news?category=' . rawurlencode((string) $item['slug']))) ?>" class="pill min-h-11 px-5 <?= $current ? 'bg-ink text-cream' : 'bg-ink/5' ?>" <?= $current ? 'aria-current="page"' : '' ?>><?= e($item['name']) ?></a></li>
                <?php endforeach ?>
            </ul>
        </nav>
    <?php endif ?>

    <?php if ($posts === []): ?>
        <div class="grid gap-8 rounded-card bg-paper p-6 sm:p-10 lg:grid-cols-12 lg:items-center">
            <div class="pattern-cloths aspect-[16/9] rounded-xl lg:col-span-5" aria-hidden="true"></div>
            <div class="lg:col-span-7">
                <p class="heading-title">The first stories are being written</p>
                <p class="mt-3 text-lg text-ink/80">News from the outreaches and programs will appear here. Until then, see the photos from past outreaches, or leave your email to hear when we publish.</p>
                <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3">
                    <a href="<?= e(url('/gallery')) ?>" class="btn btn-primary">See the gallery</a>
                    <a href="<?= e('#newsletter') ?>" class="link-arrow">Get news by email <?= icon('arrow-right', 'size-5') ?></a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($posts as $post): ?>
                <?php $image = $images[(int) $post['image_id']] ?? null ?>
                <li>
                    <article class="card h-full">
                        <?php if ($image !== null): ?>
                            <?= media_img($image, '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw', 'aspect-[16/10] w-full object-cover') ?>
                        <?php else: ?>
                            <div class="pattern-cloths aspect-[16/10]" aria-hidden="true"></div>
                        <?php endif ?>
                        <div class="flex flex-1 flex-col p-6">
                            <p class="eyebrow text-love"><?= e($post['category_name'] ?? 'News') ?></p>
                            <h2 class="heading-title mt-3"><a href="<?= e(url('/news/' . $post['slug'])) ?>" class="hover:underline"><?= e($post['title']) ?></a></h2>
                            <?php if (! empty($post['excerpt'])): ?>
                                <p class="mt-2 text-ink/75"><?= e($post['excerpt']) ?></p>
                            <?php endif ?>
                            <p class="mt-auto pt-4 text-sm text-ink/70"><?= e(date('j F Y', strtotime((string) $post['published_at']) ?: time())) ?></p>
                        </div>
                    </article>
                </li>
            <?php endforeach ?>
        </ul>

        <?php if ($pages > 1): ?>
            <nav aria-label="Pages" class="mt-12 flex items-center justify-between gap-4">
                <?php if ($page > 1): ?>
                    <a href="<?= e(url($base . ($page - 1))) ?>" class="link-arrow"><?= icon('arrow-left', 'size-5') ?> Newer stories</a>
                <?php else: ?><span></span><?php endif ?>
                <span class="text-ink/70">Page <?= e($page) ?> of <?= e($pages) ?></span>
                <?php if ($page < $pages): ?>
                    <a href="<?= e(url($base . ($page + 1))) ?>" class="link-arrow">Older stories <?= icon('arrow-right', 'size-5') ?></a>
                <?php else: ?><span></span><?php endif ?>
            </nav>
        <?php endif ?>
    <?php endif ?>
</section>

<?= $this->partial('partials/newsletter', ['from' => '/news']) ?>
