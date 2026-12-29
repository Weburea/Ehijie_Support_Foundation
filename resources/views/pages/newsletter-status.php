<?php
/** @var Core\View $this */
/** @var string $heading */
/** @var string $message */
$this->extend('layouts/app', ['title' => $title, 'noindex' => true]);
?>
<section class="container-site grid gap-10 py-16 sm:py-24 lg:grid-cols-12 lg:items-center">
    <div class="lg:col-span-7">
        <p class="eyebrow text-love">Newsletter</p>
        <h1 class="heading-section mt-3"><?= e($heading) ?></h1>
        <p class="mt-5 max-w-prose text-lg"><?= e($message) ?></p>
        <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
            <a href="<?= e(url('/')) ?>" class="btn btn-primary">Go to the home page</a>
            <a href="<?= e(url('/events')) ?>" class="link-arrow">See our events <?= icon('arrow-right', 'size-5') ?></a>
        </div>
    </div>
    <div class="pattern-medallion aspect-[4/3] rounded-card lg:col-span-5" aria-hidden="true"></div>
</section>
