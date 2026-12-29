<?php
/** @var string $heading */
/** @var string $message */
/** @var int $status */
?>
<section class="mx-auto max-w-3xl px-4 py-16">
    <p class="font-semibold">Error <?= e($status) ?></p>
    <h1 class="mt-2 text-3xl font-bold"><?= e($heading) ?></h1>
    <p class="mt-4 text-lg"><?= e($message) ?></p>
    <p class="mt-8"><a href="<?= e(url('/')) ?>" class="underline">Go to the home page</a></p>
</section>
