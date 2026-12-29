<?php
/** @var Core\View $this */
/** @var string|null $sent */
$this->extend('layouts/app');
?>
<section class="mx-auto max-w-3xl px-4 py-16">
    <h1 class="text-3xl font-bold">Core check</h1>
    <p class="mt-4">This page loads through the router. It only exists on a local copy of the site.</p>

    <?php if ($sent !== null): ?>
        <p class="mt-4" role="status">Form received with a valid token. Name: <?= e($sent) ?></p>
    <?php endif ?>

    <form method="post" action="<?= e(url('/core-check')) ?>" class="mt-8" novalidate>
        <?= csrf_field() ?>
        <label for="name" class="block font-semibold">Name</label>
        <input id="name" name="name" type="text" value="<?= e(old('name')) ?>"
            <?= error('name') !== '' ? 'aria-invalid="true" aria-describedby="name-error"' : '' ?>
            class="mt-2 block w-full border px-3 py-2">
        <?php if (error('name') !== ''): ?>
            <p id="name-error" class="mt-2"><?= e(error('name')) ?></p>
        <?php endif ?>
        <button type="submit" class="mt-4 min-h-12 rounded-full border px-6">Send test form</button>
    </form>
</section>
