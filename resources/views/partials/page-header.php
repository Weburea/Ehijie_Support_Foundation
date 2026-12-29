<?php
/** @var string $title */
/** @var string|null $eyebrow */
/** @var string|null $intro */
/** @var list<array{0: string, 1: string}> $crumbs Label and path of each parent page. */
$crumbs ??= [];
?>
<header class="relative overflow-hidden border-b border-ink/10 bg-paper">
    <div class="container-site pb-12 pt-6 sm:pb-16 lg:pb-20">
        <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-x-2 text-sm text-ink/70">
                <li><a href="<?= e(url('/')) ?>" class="inline-flex min-h-11 items-center hover:underline">Home</a></li>
                <?php foreach ($crumbs as [$label, $path]): ?>
                    <li class="flex items-center gap-2"><span aria-hidden="true">/</span><a href="<?= e(url($path)) ?>" class="inline-flex min-h-11 items-center hover:underline"><?= e($label) ?></a></li>
                <?php endforeach ?>
                <li class="flex items-center gap-2"><span aria-hidden="true">/</span><span aria-current="page" class="font-semibold text-ink"><?= e($title) ?></span></li>
            </ol>
        </nav>
        <?php if (! empty($eyebrow)): ?>
            <p class="eyebrow mt-6 text-love"><?= e($eyebrow) ?></p>
        <?php endif ?>
        <h1 class="heading-hero mt-3 max-w-[20ch] text-[clamp(2.25rem,1.5rem+3vw,4.25rem)]"><?= e($title) ?></h1>
        <?php if (! empty($intro)): ?>
            <p class="mt-6 max-w-[60ch] text-lg sm:text-xl"><?= e($intro) ?></p>
        <?php endif ?>
    </div>
    <div class="pattern-strip" aria-hidden="true"></div>
</header>
