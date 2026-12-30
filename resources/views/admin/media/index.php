<?php
/** @var Core\View $this */
/** @var list<array<string, mixed>> $items */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
$this->extend('layouts/admin', ['title' => $title]);
$admin = config('app.admin_path');
?>
<?= $this->partial('admin/partials/page-head', [
    'title' => 'Media library',
    'intro' => 'Every photo on the website. New photos are resized automatically for phones and computers.',
    'actions' => [['Upload a photo', url($admin . '/media/upload'), 'upload']],
]) ?>
<?= $this->partial('admin/partials/status') ?>

<?php if ($items === []): ?>
    <div class="adm-card flex flex-col items-center px-6 py-16 text-center">
        <span class="flex size-12 items-center justify-center rounded-full bg-cream text-ink/40"><?= icon('images', 'size-6') ?></span>
        <p class="mt-4 font-semibold">No photos yet</p>
        <a href="<?= e(url($admin . '/media/upload')) ?>" class="adm-btn adm-btn-primary mt-5"><?= icon('upload', 'size-4') ?> Upload the first one</a>
    </div>
<?php else: ?>
    <p class="mb-3 text-sm text-ink/55"><?= e($total) ?> photos</p>
    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5">
        <?php foreach ($items as $media): ?>
            <li class="adm-card group overflow-hidden">
                <a href="<?= e(media_url($media, 1600)) ?>" class="relative block aspect-square overflow-hidden bg-cream" target="_blank" rel="noopener">
                    <?= media_img($media, '(min-width: 1024px) 20vw, (min-width: 640px) 33vw, 50vw', 'h-full w-full object-cover transition-transform duration-300 group-hover:scale-105', false, '') ?>
                    <span class="absolute right-2 top-2 inline-flex items-center gap-1 rounded-md bg-ink/70 px-2 py-1 text-xs font-semibold text-cream opacity-0 transition-opacity group-hover:opacity-100"><?= icon('eye', 'size-3.5') ?> Open</span>
                </a>
                <div class="p-3">
                    <?php if ($media['alt_text'] !== ''): ?>
                        <p class="line-clamp-2 text-sm leading-snug text-ink/80"><?= e($media['alt_text']) ?></p>
                    <?php else: ?>
                        <p class="text-sm font-semibold text-love">No description yet</p>
                    <?php endif ?>
                    <p class="mt-2 flex items-center justify-between gap-2 text-xs text-ink/45">
                        <span class="truncate"><?= e($media['original_name']) ?></span>
                        <span class="shrink-0"><?= e(date('j M Y', strtotime((string) $media['created_at']) ?: time())) ?></span>
                    </p>
                </div>
            </li>
        <?php endforeach ?>
    </ul>

    <?php if ($pages > 1): ?>
        <nav aria-label="Pages" class="mt-6 flex items-center justify-center gap-2 text-sm text-ink/60">
            <?php if ($page > 1): ?><a href="<?= e(url($admin . '/media?page=' . ($page - 1))) ?>" class="adm-btn adm-btn-ghost min-h-9">Previous</a><?php endif ?>
            <span class="px-2">Page <?= e($page) ?> of <?= e($pages) ?></span>
            <?php if ($page < $pages): ?><a href="<?= e(url($admin . '/media?page=' . ($page + 1))) ?>" class="adm-btn adm-btn-ghost min-h-9">Next</a><?php endif ?>
        </nav>
    <?php endif ?>
<?php endif ?>
