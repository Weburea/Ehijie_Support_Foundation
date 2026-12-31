<?php
/** @var Core\View $this */
/** @var list<array<string, mixed>> $albums */
/** @var array<int, array<string, mixed>> $covers */
/** @var int $totalPhotos */
$this->extend('layouts/app', ['title' => $title, 'description' => $description]);

$featured = $albums[0] ?? null;
$others = array_slice($albums, 1);
$when = static fn (array $album): string => known_date($album['happened_on'], (string) $album['date_precision']);
$count = static fn (array $album): string => (int) $album['photo_count'] . ((int) $album['photo_count'] === 1 ? ' photo' : ' photos');
?>
<?= $this->partial('partials/page-header', [
    'title' => 'Gallery',
    'eyebrow' => 'Photos and videos',
    'intro' => count($albums) . ' outreaches, ' . $totalPhotos . ' photos. One album for each outreach.',
]) ?>

<?php if ($featured === null): ?>
    <section class="container-site section-space">
        <p class="text-lg">Albums appear here after each outreach.</p>
    </section>
<?php else: ?>
    <?php $cover = $covers[(int) $featured['cover_id']] ?? null ?>

    <?php // The newest album, large, with a strip of its photos ?>
    <section class="container-site pt-12 sm:pt-16" aria-labelledby="featured-album">
        <a href="<?= e(url('/gallery/' . $featured['slug'])) ?>" class="group grid overflow-hidden rounded-card bg-ink on-dark lg:grid-cols-12">
            <div class="relative overflow-hidden lg:col-span-7">
                <?php if ($cover !== null): ?>
                    <?= media_img($cover, '(min-width: 1024px) 58vw, 100vw', 'aspect-[4/3] h-full w-full object-cover transition-transform duration-700 group-hover:scale-105 lg:aspect-auto', true) ?>
                <?php else: ?>
                    <div class="pattern-block-grid aspect-[4/3] h-full"></div>
                <?php endif ?>
                <span class="pill absolute left-4 top-4 bg-amber text-ink">Latest album</span>
            </div>
            <div class="flex flex-col p-6 sm:p-10 lg:col-span-5">
                <p class="eyebrow text-leaf"><?= e($when($featured)) ?></p>
                <h2 id="featured-album" class="heading-section mt-3 text-[clamp(1.75rem,1.3rem+1.6vw,2.75rem)]"><?= e($featured['title']) ?></h2>
                <p class="mt-3 text-cream/85"><?= e($count($featured)) ?></p>
                <?php if ($featured['previews'] !== []): ?>
                    <ul class="mt-8 grid grid-cols-4 gap-2" aria-hidden="true">
                        <?php foreach (array_slice($featured['previews'], 0, 4) as $photo): ?>
                            <li class="overflow-hidden rounded-lg"><?= media_img($photo, '120px', 'aspect-square w-full object-cover', false, '') ?></li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>
                <span class="btn btn-amber mt-8 self-start lg:mt-auto">Open the album <?= icon('arrow-right', 'size-5 transition-transform group-hover:translate-x-1') ?></span>
            </div>
        </a>
    </section>

    <?php // Earlier albums, in alternating rows ?>
    <?php if ($others !== []): ?>
        <section class="container-site section-space" aria-labelledby="earlier-albums">
            <h2 id="earlier-albums" class="heading-section">Earlier outreaches</h2>
            <ul class="mt-10 space-y-6">
                <?php foreach ($others as $i => $album): ?>
                    <?php $cover = $covers[(int) $album['cover_id']] ?? null ?>
                    <li>
                        <a href="<?= e(url('/gallery/' . $album['slug'])) ?>" class="group grid items-center gap-6 rounded-card border border-ink/10 bg-paper p-4 transition-shadow hover:shadow-xl sm:p-5 md:grid-cols-12 md:gap-8">
                            <div class="overflow-hidden rounded-xl md:col-span-5 <?= $i % 2 === 1 ? 'md:order-2' : '' ?>">
                                <?php if ($cover !== null): ?>
                                    <?= media_img($cover, '(min-width: 768px) 40vw, 100vw', 'aspect-[16/10] w-full object-cover transition-transform duration-700 group-hover:scale-105') ?>
                                <?php else: ?>
                                    <div class="pattern-block-grid aspect-[16/10]"></div>
                                <?php endif ?>
                            </div>
                            <div class="md:col-span-7 <?= $i % 2 === 1 ? 'md:order-1 md:pl-4' : 'md:pr-4' ?>">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="font-display text-4xl font-bold text-love [font-stretch:125%]"><?= e(date('Y', strtotime((string) $album['happened_on']) ?: time())) ?></span>
                                    <span class="pill bg-ink/5"><?= e($count($album)) ?></span>
                                </div>
                                <h3 class="heading-title mt-3 group-hover:text-love"><?= e($album['title']) ?></h3>
                                <?php if ($album['date_precision'] !== 'year'): ?>
                                    <p class="mt-1 text-ink/70"><?= e($when($album)) ?></p>
                                <?php endif ?>
                                <?php if ($album['previews'] !== []): ?>
                                    <ul class="mt-5 flex gap-2" aria-hidden="true">
                                        <?php foreach (array_slice($album['previews'], 0, 4) as $photo): ?>
                                            <li class="size-14 overflow-hidden rounded-lg sm:size-16"><?= media_img($photo, '64px', 'h-full w-full object-cover', false, '') ?></li>
                                        <?php endforeach ?>
                                    </ul>
                                <?php endif ?>
                                <span class="link-arrow mt-4">See the photos <?= icon('arrow-right', 'size-5') ?></span>
                            </div>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </section>
    <?php endif ?>
<?php endif ?>
