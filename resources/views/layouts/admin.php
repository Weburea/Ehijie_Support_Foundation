<?php
/** @var Core\View $this */
/** @var string|null $title */
/** @var bool|null $guest Sign-in screens: no menu. */

use App\Models\User;
use App\Services\AdminAuth;

$css = asset('resources/css/app.css');
$js = asset('resources/js/app.js');
$user = AdminAuth::user();
$admin = (string) config('app.admin_path');
$menu = array_filter(
    config('app.admin_menu', []),
    static fn (array $item): bool => $user !== null && in_array($user['role'], $item['roles'], true),
);
$isCurrent = static fn (string $path): bool => $path === ''
    ? active_path('/' . $admin) && ! array_filter(config('app.admin_menu', []), static fn ($i) => $i['path'] !== '' && active_path('/' . $admin . '/' . $i['path']))
    : active_path('/' . $admin . '/' . $path);
?>
<!doctype html>
<html lang="en-NG">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e(($title ?? 'Admin') . ' | Website admin') ?></title>
    <link rel="icon" href="<?= e(asset('assets/brand/logo-96.webp')) ?>" type="image/webp">
    <?php if ($css !== ''): ?><link rel="stylesheet" href="<?= e($css) ?>"><?php endif ?>
    <?php if ($js !== ''): ?><script type="module" src="<?= e($js) ?>"></script><?php endif ?>
</head>
<body class="min-h-screen bg-cream">
<?php if (! empty($guest) || $user === null): ?>
    <main id="main" class="grid min-h-screen lg:grid-cols-2">
        <div class="flex flex-col justify-center px-4 py-12 sm:px-10 lg:px-16">
            <a href="<?= e(url('/')) ?>" class="mb-10 flex items-center gap-3">
                <img src="<?= e(asset('assets/brand/logo-96.webp')) ?>" width="56" height="56" alt="" class="size-14">
                <span class="leading-tight"><span class="block font-display font-bold [font-stretch:112%]">Ehijie Ebhodaghe</span><span class="text-sm font-semibold text-love">Website admin</span></span>
            </a>
            <div class="w-full max-w-md"><?= $this->section('content') ?></div>
        </div>
        <div class="pattern-block-grid hidden lg:block" aria-hidden="true"></div>
    </main>
<?php else: ?>
    <a href="#main" class="sr-only z-[60] rounded-full bg-ink px-5 py-3 text-cream focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to content</a>
    <div class="lg:grid lg:min-h-screen lg:grid-cols-[17rem_1fr]">
        <?php // Menu: a bar with a list that opens on phones, a sidebar on desktop ?>
        <aside class="bg-ink on-dark lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto">
            <details class="group lg:hidden">
                <summary class="flex min-h-16 cursor-pointer list-none items-center justify-between gap-3 px-4">
                    <span class="flex items-center gap-3">
                        <img src="<?= e(asset('assets/brand/logo-96.webp')) ?>" width="40" height="40" alt="" class="size-10">
                        <span class="font-display font-bold [font-stretch:112%]">Website admin</span>
                    </span>
                    <span class="inline-flex min-h-11 items-center gap-2 rounded-full bg-cream/10 px-4 font-semibold"><?= icon('menu', 'size-5') ?> Menu</span>
                </summary>
                <?= $this->partial('admin/partials/menu', ['menu' => $menu, 'admin' => $admin, 'isCurrent' => $isCurrent, 'user' => $user]) ?>
            </details>
            <div class="hidden lg:flex lg:h-full lg:flex-col">
                <a href="<?= e(url($admin)) ?>" class="flex items-center gap-3 px-6 py-6">
                    <img src="<?= e(asset('assets/brand/logo-96.webp')) ?>" width="48" height="48" alt="" class="size-12">
                    <span class="leading-tight"><span class="block font-display font-bold [font-stretch:112%]">Ehijie Ebhodaghe</span><span class="text-sm text-amber">Website admin</span></span>
                </a>
                <div class="pattern-strip"></div>
                <?= $this->partial('admin/partials/menu', ['menu' => $menu, 'admin' => $admin, 'isCurrent' => $isCurrent, 'user' => $user]) ?>
            </div>
        </aside>

        <main id="main" class="min-w-0 px-4 py-8 sm:px-8 lg:px-12 lg:py-12">
            <div class="mx-auto max-w-6xl">
                <?= $this->section('content') ?>
            </div>
        </main>
    </div>
<?php endif ?>
</body>
</html>
