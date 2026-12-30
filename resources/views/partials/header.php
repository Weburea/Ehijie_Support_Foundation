<?php
/** @var Core\View $this */
$navigation = config('app.navigation', []);
$hasLogo = is_file(base_path('public/assets/brand/logo-96.webp'));
?>
<header class="site-header sticky top-0 z-40 bg-cream/95 backdrop-blur-sm" x-data="siteHeader" x-bind="root"<?= ! empty($overlay) ? ' data-overlay' : '' ?>>
    <div class="header-bar container-site flex items-center justify-between gap-4">
        <a href="<?= e(url('/')) ?>" class="flex min-w-0 items-center gap-3 no-underline">
            <?php if ($hasLogo): ?>
                <img src="<?= e(asset('assets/brand/logo-96.webp')) ?>"
                     srcset="<?= e(asset('assets/brand/logo-96.webp')) ?> 96w, <?= e(asset('assets/brand/logo-144.webp')) ?> 144w, <?= e(asset('assets/brand/logo-192.webp')) ?> 192w"
                     sizes="72px" width="96" height="96" alt="" class="header-logo shrink-0">
            <?php endif ?>
            <span class="flex min-w-0 flex-col leading-tight">
                <span class="font-display text-[0.95rem] font-bold [font-stretch:112%] sm:text-lg">Ehijie Ebhodaghe</span>
                <span class="header-tagline text-xs font-semibold text-love sm:text-sm">Love Support Foundation</span>
            </span>
        </a>

        <nav aria-label="Main" class="hidden lg:block">
            <ul class="flex items-center gap-1 xl:gap-2">
                <?php foreach ($navigation as $item): ?>
                    <?php $current = active_path($item['path']) ?>
                    <li>
                        <a href="<?= e(url($item['path'])) ?>"
                           class="header-link inline-flex min-h-11 items-center rounded-full px-3 font-semibold hover:bg-ink/5 <?= $current ? 'text-love underline decoration-2 underline-offset-8' : '' ?>"
                           <?= $current ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
                    </li>
                <?php endforeach ?>
            </ul>
        </nav>

        <div class="flex shrink-0 items-center gap-2">
            <a href="<?= e(url('/get-involved')) ?>" class="btn btn-primary hidden sm:inline-flex">Get involved</a>
            <a href="#site-menu" class="btn min-w-12 px-3 lg:hidden" x-data="menuToggle" x-bind="trigger" aria-controls="site-menu">
                <?= icon('menu', 'size-6') ?>
                <span class="sr-only sm:not-sr-only">Menu</span>
            </a>
        </div>
    </div>
</header>

<?php // Full-screen menu for phones and tablets. Without JavaScript the Menu link opens it with #site-menu. ?>
<div id="site-menu" class="site-menu fixed inset-0 z-50 flex-col overflow-y-auto bg-ink on-dark lg:hidden"
     x-data="siteMenu" x-bind="root" role="dialog" aria-modal="true" aria-label="Menu">
    <div class="pattern-strip shrink-0"></div>
    <div class="container-site flex h-18 shrink-0 items-center justify-between">
        <span class="font-display font-bold [font-stretch:112%]">Menu</span>
        <a href="#" class="btn min-w-12 px-3" x-bind="closer">
            <?= icon('close', 'size-6') ?>
            <span>Close</span>
        </a>
    </div>
    <nav aria-label="Main" class="container-site flex flex-1 flex-col pb-10">
        <ul class="flex flex-col">
            <li>
                <a href="<?= e(url('/')) ?>" class="flex min-h-14 items-center border-b border-cream/15 font-display text-2xl font-bold [font-stretch:118%]" <?= active_path('/') ? 'aria-current="page"' : '' ?>>Home</a>
            </li>
            <?php foreach ($navigation as $item): ?>
                <?php $current = active_path($item['path']) ?>
                <li>
                    <a href="<?= e(url($item['path'])) ?>"
                       class="flex min-h-14 items-center justify-between border-b border-cream/15 font-display text-2xl font-bold [font-stretch:118%] <?= $current ? 'text-amber' : '' ?>"
                       <?= $current ? 'aria-current="page"' : '' ?>>
                        <?= e($item['label']) ?>
                        <?= icon('arrow-right', 'size-5 opacity-60') ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
        <a href="<?= e(url('/get-involved')) ?>" class="btn btn-amber mt-8 self-start">Get involved</a>
        <p class="mt-auto pt-10 text-cream/80"><?= e(config('seo.slogan')) ?></p>
    </nav>
</div>
