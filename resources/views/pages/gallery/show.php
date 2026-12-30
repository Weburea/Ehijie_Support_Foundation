<?php
/** @var Core\View $this */
/** @var array<string, mixed> $album */
/** @var list<array<string, mixed>> $photos */
/** @var list<array<string, mixed>> $videos */
/** @var array<string, mixed>|null $event */
$this->extend('layouts/app', ['title' => $title, 'description' => $description]);
?>
<?= $this->partial('partials/page-header', [
    'title' => $album['title'],
    'eyebrow' => ! empty($album['happened_on']) ? date('F Y', strtotime((string) $album['happened_on']) ?: time()) : 'Album',
    'intro' => $album['description'] ?? '',
    'crumbs' => [['Gallery', '/gallery']],
]) ?>

<section class="container-site section-space" x-data="lightbox" aria-label="Photos">
    <?php if ($photos === []): ?>
        <div class="rounded-card border border-ink/10 bg-paper p-8">
            <p class="heading-title">Photos are on their way</p>
            <p class="mt-2 text-ink/80">Photos from this outreach will appear here once they have been chosen.</p>
        </div>
    <?php else: ?>
        <ul class="columns-2 gap-2 sm:gap-3 md:columns-3 lg:columns-4">
            <?php foreach ($photos as $photo): ?>
                <li class="mb-2 break-inside-avoid sm:mb-3">
                    <a href="<?= e(media_url($photo, 1600)) ?>" data-lightbox-item data-caption="<?= e($photo['caption'] ?: $photo['alt_text']) ?>" x-bind="item" class="block overflow-hidden rounded-xl">
                        <?= media_img($photo, '(min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw', 'w-full transition-transform duration-500 hover:scale-105') ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
        <dialog x-ref="dialog" x-bind="dialog" class="lightbox m-auto max-h-[92vh] w-[min(64rem,94vw)] bg-transparent p-0 text-cream" aria-label="Photo viewer">
            <figure class="flex flex-col items-center gap-3">
                <img x-bind:src="src" x-bind:alt="alt" class="max-h-[78vh] w-auto rounded-lg" width="1600" height="1067">
                <figcaption class="text-center"><span x-text="caption"></span> · <span x-text="counter"></span></figcaption>
            </figure>
            <div class="mt-4 flex justify-center gap-3">
                <button type="button" class="btn bg-cream/15 px-4" @click="previous" x-show="several"><?= icon('chevron-left', 'size-5') ?> Previous</button>
                <button type="button" class="btn btn-amber px-4" @click="close"><?= icon('close', 'size-5') ?> Close</button>
                <button type="button" class="btn bg-cream/15 px-4" @click="next" x-show="several">Next <?= icon('chevron-right', 'size-5') ?></button>
            </div>
        </dialog>
    <?php endif ?>
</section>

<?php if ($videos !== []): ?>
    <section class="bg-ink on-dark" aria-labelledby="album-videos">
        <div class="container-site section-space">
            <h2 id="album-videos" class="heading-section">Videos</h2>
            <ul class="mt-8 grid gap-6 md:grid-cols-2">
                <?php foreach ($videos as $video): ?>
                    <?php $id = youtube_id((string) $video['video_url']) ?>
                    <li x-data="video" data-video-id="<?= e($id) ?>" data-title="<?= e($video['title']) ?>">
                        <div class="relative aspect-video overflow-hidden rounded-card bg-forest">
                            <a href="<?= e($video['video_url']) ?>" rel="noopener" x-bind="trigger" x-show="notPlaying" class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-center">
                                <span class="flex size-16 items-center justify-center rounded-full bg-amber text-ink"><?= icon('arrow-right', 'size-7') ?></span>
                                <span class="font-semibold">Play: <?= e($video['title']) ?></span>
                                <span class="text-sm text-cream/75">Plays from YouTube</span>
                            </a>
                            <div hidden x-bind="askBox" class="absolute inset-0 flex flex-col items-center justify-center gap-4 bg-forest p-5 text-center">
                                <p class="max-w-sm text-sm text-cream/90">This video plays from YouTube, which may set its own cookies.</p>
                                <div class="flex flex-wrap justify-center gap-2">
                                    <button type="button" x-bind="allow" class="btn btn-amber min-h-11 px-5 text-sm">Play this video</button>
                                    <a href="<?= e($video['video_url']) ?>" rel="noopener" class="btn min-h-11 border-2 border-cream/60 px-5 text-sm text-cream hover:bg-cream/10">Watch on YouTube</a>
                                </div>
                            </div>
                            <template x-if="playing">
                                <iframe x-bind="frame" class="absolute inset-0 h-full w-full" loading="lazy"></iframe>
                            </template>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
    </section>
<?php endif ?>

<section class="container-site flex flex-wrap items-center justify-between gap-6 py-12">
    <?php if ($event !== null): ?>
        <a href="<?= e(url('/events/' . $event['slug'])) ?>" class="link-arrow">About this event <?= icon('arrow-right', 'size-5') ?></a>
    <?php endif ?>
    <?= $this->partial('partials/share', ['shareUrl' => url('/gallery/' . $album['slug']), 'shareTitle' => $album['title']]) ?>
</section>
