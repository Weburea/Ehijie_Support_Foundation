<?php
/** @var Core\View $this */
$this->extend('layouts/app');
?>
<section class="mx-auto max-w-3xl px-4 py-16">
    <h1 class="text-3xl font-bold"><?= e(config('seo.site_name')) ?></h1>
    <p class="mt-4 text-lg"><?= e(config('seo.slogan')) ?></p>
</section>
