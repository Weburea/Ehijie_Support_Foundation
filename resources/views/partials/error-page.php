<?php
/** @var string $heading */
/** @var string $message */
/** @var int $status */
$links = [['Home', '/'], ['About us', '/about'], ['Programs', '/programs'], ['Events', '/events'], ['Gallery', '/gallery']];
?>
<section class="container-site grid gap-10 py-14 lg:grid-cols-12 lg:items-center lg:py-24">
    <div class="lg:col-span-7">
        <p class="eyebrow text-love">Error <?= e($status) ?></p>
        <h1 class="heading-hero mt-3 text-[clamp(2.25rem,1.5rem+3vw,4rem)]"><?= e($heading) ?></h1>
        <p class="mt-5 max-w-prose text-lg"><?= e($message) ?></p>
        <h2 class="eyebrow mt-10 text-ink/70">Useful pages</h2>
        <ul class="mt-3 flex flex-wrap gap-2">
            <?php foreach ($links as [$label, $path]): ?>
                <li><a href="<?= e(url($path)) ?>" class="btn min-h-11 bg-ink/5 px-5 hover:bg-ink/10"><?= e($label) ?></a></li>
            <?php endforeach ?>
        </ul>
    </div>
    <?php if ($status === 404): ?>
        <div class="pattern-block-grid aspect-square rounded-card lg:col-span-5" aria-hidden="true"></div>
    <?php endif ?>
</section>
