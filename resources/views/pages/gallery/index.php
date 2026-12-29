<?php
/** @var Core\View $this */
/** @var list<array<string, mixed>> $albums */
/** @var array<int, array<string, mixed>> $covers */
$this->extend('layouts/app', ['title' => $title, 'description' => $description]);
?>
<?= $this->partial('partials/page-header', [
    'title' => 'Gallery',
    'eyebrow' => 'Photos and videos',
    'intro' => 'One album for each outreach.',
]) ?>

<section class="container-site section-space">
    <ul class="grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($albums as $album): ?>
            <?php $cover = $covers[(int) $album['cover_id']] ?? null ?>
            <li>
                <a href="<?= e(url('/gallery/' . $album['slug'])) ?>" class="group block">
                    <div class="relative overflow-hidden rounded-card">
                        <?php if ($cover !== null): ?>
                            <?= media_img($cover, '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw', 'aspect-[4/3] w-full object-cover transition-transform duration-500 group-hover:scale-105') ?>
                        <?php else: ?>
                            <div class="pattern-block-grid aspect-[4/3]" aria-hidden="true"></div>
                        <?php endif ?>
                        <span class="pill absolute bottom-3 left-3 bg-ink/85 text-cream"><?= e((int) $album['photo_count']) ?> <?= (int) $album['photo_count'] === 1 ? 'photo' : 'photos' ?></span>
                    </div>
                    <h2 class="heading-title mt-4 group-hover:text-love group-hover:underline"><?= e($album['title']) ?></h2>
                    <?php if (! empty($album['happened_on'])): ?>
                        <p class="mt-1 text-ink/70"><?= e(date('F Y', strtotime((string) $album['happened_on']) ?: time())) ?></p>
                    <?php endif ?>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
    <?php if ($albums === []): ?>
        <p class="text-lg">Albums appear here after each outreach.</p>
    <?php endif ?>
</section>
