<?php
/** @var Core\View $this */
/** @var string $heading */
/** @var string $message */
/** @var array<string, mixed>|null $photo */
/** @var string $badge */
/** @var array<string, string>|null $form A button that posts, such as the unsubscribe confirmation: action and label. */
$this->extend('layouts/app', ['title' => $title, 'noindex' => true]);
?>
<section class="container-site grid gap-14 py-16 sm:py-24 lg:grid-cols-12 lg:items-center lg:gap-10">
    <div class="lg:col-span-6">
        <p class="eyebrow text-love">Newsletter</p>
        <h1 class="heading-section mt-3"><?= e($heading) ?></h1>
        <p class="mt-5 max-w-prose text-lg"><?= e($message) ?></p>
        <?php if (! empty($form)): ?>
            <form method="post" action="<?= e($form['action']) ?>" class="mt-8">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary"><?= e($form['label']) ?></button>
            </form>
        <?php else: ?>
            <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
                <a href="<?= e(url('/')) ?>" class="btn btn-primary">Go to the home page</a>
                <a href="<?= e(url('/events')) ?>" class="link-arrow">See our events <?= icon('arrow-right', 'size-5') ?></a>
            </div>
        <?php endif ?>
    </div>

    <?php // A real photo from the outreaches, with the foundation's emblem ?>
    <div class="relative lg:col-span-6">
        <div class="pattern-block-grid absolute -right-3 -top-3 h-2/3 w-1/2 rounded-card sm:-right-5 sm:-top-5" aria-hidden="true"></div>
        <?php if (! empty($photo)): ?>
            <div class="relative overflow-hidden rounded-card shadow-xl">
                <?= media_img($photo, '(min-width: 1024px) 45vw, 100vw', 'aspect-[4/3] w-full object-cover', true) ?>
            </div>
        <?php else: ?>
            <div class="relative flex aspect-[4/3] items-center justify-center rounded-card bg-paper shadow-xl ring-1 ring-ink/10">
                <img src="<?= e(asset('assets/brand/logo-512.webp')) ?>" alt="" width="512" height="512" class="w-1/2 max-w-64">
            </div>
        <?php endif ?>
        <div class="absolute -bottom-6 left-4 flex max-w-[85%] items-center gap-3 rounded-card bg-white p-3 pr-5 shadow-xl ring-1 ring-ink/10 sm:left-6">
            <img src="<?= e(asset('assets/brand/logo-144.webp')) ?>" alt="" width="144" height="144" class="size-14 shrink-0 rounded-full">
            <p class="font-display text-sm font-bold leading-snug [font-stretch:112%] sm:text-base"><?= e($badge) ?></p>
        </div>
    </div>
</section>
