<?php
/** @var string $heading */
/** @var string $message */
/** @var int $status */
$links = [
    ['About us', '/about', 'Our story, vision and values'],
    ['Programs', '/programs', 'The Widows’ Heart and more'],
    ['Events', '/events', 'Outreaches, past and upcoming'],
    ['Gallery', '/gallery', 'Photos from each outreach'],
];
?>
<section class="relative overflow-hidden">
    <div class="container-site grid gap-12 py-12 sm:py-16 lg:grid-cols-12 lg:items-center lg:gap-16 lg:py-24">
        <div class="lg:col-span-7">
            <p class="pill bg-love text-cream">Error <?= e($status) ?></p>
            <p class="text-pattern mt-4 select-none font-display font-extrabold leading-[0.82] tracking-[-0.04em] [font-stretch:125%] text-[clamp(7.5rem,4rem+18vw,17rem)]" aria-hidden="true"><?= e($status) ?></p>
            <h1 class="heading-section mt-6 max-w-[18ch]"><?= e($heading) ?></h1>
            <p class="mt-4 max-w-[52ch] text-lg text-ink/80"><?= e($message) ?></p>
            <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
                <a href="<?= e(url('/')) ?>" class="btn btn-primary"><?= icon('arrow-left', 'size-5') ?> Go to the home page</a>
                <a href="<?= e(url('/contact')) ?>" class="link-arrow">Contact the team <?= icon('arrow-right', 'size-5') ?></a>
            </div>
        </div>

        <div class="relative lg:col-span-5">
            <div class="pattern-block-grid absolute -right-4 -top-6 bottom-10 w-3/4 rounded-card sm:-right-6 lg:-right-8" aria-hidden="true"></div>
            <nav aria-label="Useful pages" class="relative mr-8 mt-6 rounded-card bg-paper p-6 shadow-2xl sm:mr-16 sm:p-8">
                <h2 class="eyebrow text-love">Try one of these</h2>
                <ul class="mt-4 divide-y divide-ink/10">
                    <?php foreach ($links as [$label, $path, $hint]): ?>
                        <li>
                            <a href="<?= e(url($path)) ?>" class="group flex min-h-16 items-center justify-between gap-4 py-3">
                                <span>
                                    <span class="block font-display text-lg font-bold [font-stretch:112%] group-hover:text-love"><?= e($label) ?></span>
                                    <span class="block text-sm text-ink/70"><?= e($hint) ?></span>
                                </span>
                                <?= icon('arrow-right', 'size-5 shrink-0 text-love transition-transform group-hover:translate-x-1') ?>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ul>
            </nav>
        </div>
    </div>
    <div class="pattern-strip" aria-hidden="true"></div>
</section>
