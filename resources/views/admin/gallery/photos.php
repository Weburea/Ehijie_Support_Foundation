<?php
/** @var Core\View $this */
/** @var array<string, mixed> $album */
/** @var list<array<string, mixed>> $photos */
/** @var list<array<string, mixed>> $videos */
$admin = config('app.admin_path');
$base = url($admin . '/gallery/' . $album['id']);
$this->extend('layouts/admin', ['title' => $album['title'], 'crumbs' => [['Gallery', url($admin . '/gallery')]]]);
$focusOptions = ['center' => 'Middle', 'top' => 'Top', 'bottom' => 'Bottom', 'left' => 'Left', 'right' => 'Right'];
?>
<?= $this->partial('admin/partials/page-head', [
    'title' => $album['title'],
    'intro' => count($photos) . ' ' . (count($photos) === 1 ? 'photo' : 'photos') . ($album['happened_on'] ? ' · ' . known_date($album['happened_on'], (string) $album['date_precision']) : ''),
    'back' => [url($admin . '/gallery'), 'All albums'],
    'actions' => array_merge(
        [['Album details', $base . '/edit', 'edit', 'ghost']],
        (int) $album['is_published'] === 1 ? [['View on website', url('/gallery/' . $album['slug']), 'external', 'ghost']] : [],
    ),
]) ?>
<?= $this->partial('admin/partials/status') ?>

<?php // Upload many at once ?>
<section class="adm-card p-5 sm:p-6" aria-labelledby="upload-heading">
    <h2 id="upload-heading" class="adm-subtitle">Add photos</h2>
    <p class="mt-1 text-sm text-ink/60">Choose up to 30 at once. They are resized for phones and computers automatically. Photos of people need their consent, especially children.</p>
    <form method="post" action="<?= e($base . '/photos/upload') ?>" enctype="multipart/form-data" class="mt-4 grid gap-4 lg:grid-cols-[1fr_20rem] lg:items-end">
        <?= csrf_field() ?>
        <?= $this->partial('admin/partials/field', ['name' => 'photos[]', 'label' => 'Photos', 'type' => 'file', 'multiple' => true, 'accept' => 'image/jpeg,image/png,image/webp']) ?>
        <div class="grid gap-3">
            <?= $this->partial('admin/partials/field', ['name' => 'alt_text', 'label' => 'Description for all of them', 'placeholder' => 'Women receiving food packs at the outreach', 'hint' => 'You can change each one after uploading.']) ?>
            <button type="submit" class="adm-btn adm-btn-primary"><?= icon('upload', 'size-4') ?> Upload photos</button>
        </div>
    </form>
</section>

<?php // The album's photos ?>
<section class="mt-6" aria-labelledby="photos-heading">
    <?php if ($photos === []): ?>
        <div class="adm-card flex flex-col items-center px-6 py-14 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-cream text-ink/40"><?= icon('images', 'size-6') ?></span>
            <p id="photos-heading" class="mt-4 font-semibold">No photos in this album yet</p>
            <p class="mt-1 text-sm text-ink/55">Use “Add photos” above.</p>
        </div>
    <?php else: ?>
        <form method="post" action="<?= e($base . '/photos') ?>">
            <?= csrf_field() ?>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 id="photos-heading" class="adm-subtitle">Photos in this album</h2>
                <button type="submit" class="adm-btn adm-btn-primary"><?= icon('check', 'size-4') ?> Save photos</button>
            </div>
            <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($photos as $photo): ?>
                    <?php $mid = (int) $photo['id']; $isCover = (int) $album['cover_id'] === $mid; ?>
                    <li class="adm-card overflow-hidden">
                        <div class="relative aspect-[4/3] bg-cream">
                            <?= media_img($photo, '(min-width: 1280px) 30vw, (min-width: 640px) 45vw, 100vw', 'h-full w-full object-cover', false, '') ?>
                            <?php if ($isCover): ?><span class="adm-badge absolute left-2 top-2 bg-amber text-ink">Cover</span><?php endif ?>
                        </div>
                        <div class="grid gap-3 p-4">
                            <div>
                                <label for="alt-<?= e($mid) ?>" class="adm-label">Description</label>
                                <textarea id="alt-<?= e($mid) ?>" name="photos[<?= e($mid) ?>][alt]" rows="2" class="adm-input mt-1 text-sm" <?= error('alt' . $mid) !== '' ? 'aria-invalid="true"' : '' ?>><?= e($photo['alt_text']) ?></textarea>
                                <?php if (error('alt' . $mid) !== ''): ?><p class="adm-error">Please describe this photo in a few words.</p><?php endif ?>
                            </div>
                            <div>
                                <label for="cap-<?= e($mid) ?>" class="adm-label">Caption <span class="font-normal text-ink/45">optional</span></label>
                                <input id="cap-<?= e($mid) ?>" name="photos[<?= e($mid) ?>][caption]" value="<?= e($photo['caption'] ?? '') ?>" class="adm-input mt-1 text-sm">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="ord-<?= e($mid) ?>" class="adm-label">Order</label>
                                    <input id="ord-<?= e($mid) ?>" type="number" name="photos[<?= e($mid) ?>][order]" value="<?= e($photo['photo_order'] ?? 0) ?>" class="adm-input mt-1 text-sm">
                                </div>
                                <div>
                                    <label for="foc-<?= e($mid) ?>" class="adm-label">Keep in view</label>
                                    <select id="foc-<?= e($mid) ?>" name="photos[<?= e($mid) ?>][focus]" class="adm-input mt-1 text-sm">
                                        <?php foreach ($focusOptions as $value => $text): ?>
                                            <option value="<?= e($value) ?>" <?= $photo['focus'] === $value ? 'selected' : '' ?>><?= e($text) ?></option>
                                        <?php endforeach ?>
                                    </select>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink/[0.07] pt-3 text-sm">
                                <label class="flex items-center gap-2">
                                    <input type="radio" name="cover" value="<?= e($mid) ?>" class="size-4 accent-love" <?= $isCover ? 'checked' : '' ?>> Album cover
                                </label>
                                <label class="flex items-center gap-2 text-love">
                                    <input type="checkbox" name="remove[]" value="<?= e($mid) ?>" class="size-4 accent-love"> Remove
                                </label>
                            </div>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="adm-btn adm-btn-primary"><?= icon('check', 'size-4') ?> Save photos</button>
            </div>
        </form>
    <?php endif ?>
</section>

<?php // Videos ?>
<section class="mt-8 grid gap-4 lg:grid-cols-[16rem_1fr] lg:gap-8" aria-labelledby="videos-heading">
    <div class="pt-1">
        <h2 id="videos-heading" class="adm-subtitle">Videos</h2>
        <p class="mt-1 text-sm text-ink/60">Upload videos to YouTube, then paste the link here. A video loads only when a visitor presses play.</p>
    </div>
    <div class="adm-card divide-y divide-ink/[0.07]">
        <?php foreach ($videos as $video): ?>
            <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div class="min-w-0">
                    <p class="font-semibold"><?= e($video['title']) ?> <?php if ((int) $video['is_featured'] === 1): ?><span class="adm-badge bg-amber/20 text-[#8A4B00]">On home page</span><?php endif ?></p>
                    <a href="<?= e($video['video_url']) ?>" target="_blank" rel="noopener" class="truncate text-sm text-ink/55 hover:underline"><?= e($video['video_url']) ?></a>
                </div>
                <form method="post" action="<?= e($base . '/videos/' . $video['id'] . '/delete') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="adm-btn adm-btn-ghost min-h-9 text-love"><?= icon('trash', 'size-4') ?> Remove</button>
                </form>
            </div>
        <?php endforeach ?>
        <form method="post" action="<?= e($base . '/videos') ?>" class="grid gap-4 p-4 sm:p-5">
            <?= csrf_field() ?>
            <div class="grid gap-4 sm:grid-cols-2">
                <?= $this->partial('admin/partials/field', ['name' => 'video_title', 'label' => 'Video title', 'required' => true]) ?>
                <?= $this->partial('admin/partials/field', ['name' => 'video_url', 'label' => 'YouTube link', 'type' => 'url', 'required' => true, 'placeholder' => 'https://youtu.be/…']) ?>
            </div>
            <?= $this->partial('admin/partials/field', ['name' => 'video_featured', 'label' => 'Show this video on the home page', 'type' => 'checkbox']) ?>
            <div><button type="submit" class="adm-btn adm-btn-ghost"><?= icon('plus', 'size-4') ?> Add video</button></div>
        </form>
    </div>
</section>
