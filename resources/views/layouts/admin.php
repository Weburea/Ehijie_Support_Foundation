<?php
/** @var Core\View $this */
/** @var string|null $title */
/** @var bool|null $guest Sign-in screens: no menu. */
/** @var list<array{0: string, 1: string}>|null $crumbs Parent pages: label and address. */

use App\Models\User;
use App\Services\AdminAuth;

$css = asset('resources/css/app.css');
$js = asset('resources/js/app.js');
$user = AdminAuth::user();
$admin = (string) config('app.admin_path');

// Menu groups, keeping only what this person's role may open.
$groups = [];
foreach (config('app.admin_menu', []) as $group) {
    $items = array_values(array_filter($group['items'], static fn (array $item): bool => $user !== null && in_array($user['role'], $item['roles'], true)));
    if ($items !== []) {
        $groups[] = ['heading' => $group['heading'], 'items' => $items];
    }
}
$isCurrent = static function (string $path) use ($admin): bool {
    return $path === '' ? active_path('/' . $admin) && trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/') === trim((string) parse_url(url($admin), PHP_URL_PATH), '/')
        : active_path('/' . $admin . '/' . $path);
};
// New messages, shown beside Inbox.
$badges = $user !== null && in_array($user['role'], ['owner', 'support'], true) ? ['inbox' => App\Models\Submission::countAllNew()] : [];
$initials = $user !== null ? strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string) $user['name'])) ?: [], 0, 2)))) : '';
?>
<!doctype html>
<html lang="en-NG">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e(($title ?? 'Admin') . ' · Ehijie Ebhodaghe admin') ?></title>
    <link rel="icon" href="<?= e(asset('assets/brand/logo-96.webp')) ?>" type="image/webp">
    <?php if ($css !== ''): ?><link rel="stylesheet" href="<?= e($css) ?>"><?php endif ?>
    <?php if ($js !== ''): ?><script type="module" src="<?= e($js) ?>"></script><?php endif ?>
    <?php if ($user !== null && empty($guest)): ?>
        <?php foreach (vite_css('resources/js/admin.js') as $adminCss): ?><link rel="stylesheet" href="<?= e($adminCss) ?>"><?php endforeach ?>
        <?php if (asset('resources/js/admin.js') !== ''): ?><script type="module" src="<?= e(asset('resources/js/admin.js')) ?>"></script><?php endif ?>
    <?php endif ?>
</head>
<body class="adm-canvas min-h-screen">
<?php if (! empty($guest) || $user === null): ?>
    <main id="main" class="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">
        <?php // Sign-in screens: the form in a card, centred, on a softly lit background ?>
        <div class="relative isolate flex flex-col overflow-hidden px-5 py-6 sm:px-10 lg:px-14">
            <div class="pointer-events-none absolute -left-40 -top-40 -z-10 size-[26rem] rounded-full bg-amber/20 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-48 -right-32 -z-10 size-[30rem] rounded-full bg-love/10 blur-3xl" aria-hidden="true"></div>
            <div class="flex items-center justify-between gap-4">
                <a href="<?= e(url('/')) ?>" class="flex min-w-0 items-center gap-3">
                    <img src="<?= e(asset('assets/brand/logo-96.webp')) ?>" width="44" height="44" alt="" class="size-11 shrink-0">
                    <span class="leading-tight"><span class="block text-sm font-bold">Ehijie Ebhodaghe</span><span class="text-xs font-semibold text-love">Love Support Foundation</span></span>
                </a>
                <a href="<?= e(url('/')) ?>" class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-2 text-sm font-semibold text-ink/60 hover:bg-white/70 hover:text-ink"><?= icon('arrow-left', 'size-4') ?><span class="hidden sm:inline">Back to the website</span><span class="sm:hidden">Website</span></a>
            </div>
            <div class="mx-auto my-auto w-full max-w-[27rem] py-10">
                <div class="overflow-hidden rounded-[1.5rem] bg-white shadow-[0_30px_70px_-30px_rgb(26_20_18/0.35)] ring-1 ring-ink/[0.08]">
                    <div class="pattern-strip" aria-hidden="true"></div>
                    <div class="p-7 sm:p-10">
                        <?= $this->section('content') ?>
                    </div>
                </div>
            </div>
            <p class="text-center text-xs text-ink/50">© <?= e(date('Y')) ?> Ehijie Ebhodaghe Love Support Foundation</p>
        </div>
        <div class="relative hidden overflow-hidden bg-ink lg:block" aria-hidden="true">
            <div class="pattern-block-grid absolute inset-0 opacity-90"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/40 to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 p-14 text-cream">
                <p class="font-display text-4xl font-bold leading-tight [font-stretch:115%]">Love in action.<br>Hope for humanity.</p>
                <p class="mt-4 text-amber"><?= e(config('seo.slogan')) ?></p>
            </div>
        </div>
    </main>
<?php else: ?>
    <div x-data="adminNav" class="lg:grid lg:min-h-screen lg:grid-cols-[18rem_minmax(0,1fr)]">
        <?php // Side menu ?>
        <aside id="admin-nav" class="admin-drawer fixed inset-0 z-50 lg:static lg:z-auto" x-bind="drawer" aria-label="Admin menu">
            <a href="#" class="absolute inset-0 bg-ink/50 lg:hidden" x-bind="closer" aria-label="Close the menu"></a>
            <div class="relative flex h-full w-72 max-w-[85vw] flex-col bg-ink text-cream lg:sticky lg:top-0 lg:h-screen lg:w-full lg:max-w-none">
                <div class="flex items-center justify-between gap-3 px-5 py-5 lg:px-6">
                    <a href="<?= e(url($admin)) ?>" class="flex items-center gap-3">
                        <img src="<?= e(asset('assets/brand/logo-96.webp')) ?>" width="44" height="44" alt="" class="size-11">
                        <span class="leading-tight"><span class="block text-[0.95rem] font-bold">Ehijie Ebhodaghe</span><span class="text-xs font-medium text-amber">Website admin</span></span>
                    </a>
                    <a href="#" class="inline-flex size-9 items-center justify-center rounded-lg hover:bg-cream/10 lg:hidden" x-bind="closer" aria-label="Close the menu"><?= icon('close', 'size-5') ?></a>
                </div>
                <div class="pattern-strip shrink-0" aria-hidden="true"></div>
                <nav class="adm-nav-scroll flex-1 overflow-y-auto py-5 pl-3 pr-1 lg:pl-4">
                    <?php foreach ($groups as $group): ?>
                        <?php if ($group['heading'] !== null): ?>
                            <p class="mb-1.5 mt-6 px-3 text-[0.68rem] font-bold uppercase tracking-[0.12em] text-cream/45"><?= e($group['heading']) ?></p>
                        <?php endif ?>
                        <ul class="space-y-0.5">
                            <?php foreach ($group['items'] as $item): ?>
                                <?php $current = $isCurrent($item['path']) || array_filter($item['also'] ?? [], $isCurrent) !== [] ?>
                                <?php $badge = isset($item['badge']) ? ($badges[$item['badge']] ?? 0) : 0 ?>
                                <li>
                                    <a href="<?= e(url($admin . ($item['path'] !== '' ? '/' . $item['path'] : ''))) ?>"
                                       class="relative flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors <?= $current ? 'bg-cream/10 text-cream before:absolute before:inset-y-2 before:-left-3 lg:before:-left-4 before:w-1 before:rounded-r before:bg-amber' : 'text-cream/70 hover:bg-cream/5 hover:text-cream' ?>"
                                       <?= $current ? 'aria-current="page"' : '' ?>>
                                        <?= icon($item['icon'], 'size-[1.15rem] shrink-0 ' . ($current ? 'text-amber' : 'opacity-80')) ?>
                                        <?= e($item['label']) ?>
                                        <?php if ($badge > 0): ?><span class="ml-auto rounded-full bg-love px-2 py-0.5 text-[0.7rem] font-bold leading-none text-cream"><?= e($badge) ?><span class="sr-only"> new</span></span><?php endif ?>
                                    </a>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    <?php endforeach ?>
                </nav>
                <div class="border-t border-cream/10 p-3 lg:px-4">
                    <a href="<?= e(url('/')) ?>" class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium text-cream/70 hover:bg-cream/5 hover:text-cream"><?= icon('external', 'size-[1.15rem]') ?> View website</a>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-col">
            <?php // Top bar ?>
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-ink/8 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
                <a href="#admin-nav" class="inline-flex size-10 items-center justify-center rounded-lg adm-btn-ghost lg:hidden" x-bind="opener" aria-label="Open the menu"><?= icon('menu', 'size-5') ?></a>
                <nav aria-label="Breadcrumb" class="min-w-0 flex-1">
                    <ol class="flex items-center gap-2 text-sm text-ink/55">
                        <li class="hidden sm:block"><a href="<?= e(url($admin)) ?>" class="hover:text-ink">Admin</a></li>
                        <?php foreach ($crumbs ?? [] as [$label, $href]): ?>
                            <li class="hidden items-center gap-2 sm:flex"><span aria-hidden="true">/</span><a href="<?= e($href) ?>" class="hover:text-ink"><?= e($label) ?></a></li>
                        <?php endforeach ?>
                        <li class="flex min-w-0 items-center gap-2"><span class="hidden sm:inline" aria-hidden="true">/</span><span class="truncate font-semibold text-ink" aria-current="page"><?= e($title ?? '') ?></span></li>
                    </ol>
                </nav>
                <details class="group relative">
                    <summary class="flex cursor-pointer list-none items-center gap-2.5 rounded-lg p-1 pr-2 hover:bg-ink/5">
                        <span class="flex size-9 items-center justify-center rounded-full bg-love text-sm font-bold text-cream"><?= e($initials) ?></span>
                        <span class="hidden text-left leading-tight sm:block"><span class="block text-sm font-semibold"><?= e($user['name']) ?></span><span class="block text-xs text-ink/55"><?= e(User::ROLES[$user['role']] ?? '') ?></span></span>
                        <?= icon('chevron-down', 'hidden size-4 text-ink/50 sm:block') ?>
                    </summary>
                    <div class="absolute right-0 top-full mt-2 w-60 overflow-hidden rounded-xl bg-white p-1.5 shadow-xl ring-1 ring-ink/10">
                        <p class="border-b border-ink/8 px-3 pb-2.5 pt-1.5 text-xs text-ink/55">Signed in as<br><span class="text-sm font-semibold text-ink"><?= e($user['email']) ?></span></p>
                        <a href="<?= e(url($admin . '/account')) ?>" class="mt-1 flex h-10 items-center gap-2.5 rounded-lg px-3 text-sm hover:bg-ink/5"><?= icon('user', 'size-4 text-ink/60') ?> My account</a>
                        <form method="post" action="<?= e(url($admin . '/logout')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="flex h-10 w-full items-center gap-2.5 rounded-lg px-3 text-sm text-love hover:bg-love/5"><?= icon('logout', 'size-4') ?> Sign out</button>
                        </form>
                    </div>
                </details>
            </header>

            <main id="main" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div class="mx-auto max-w-7xl">
                    <?= $this->section('content') ?>
                </div>
            </main>
        </div>
    </div>
<?php endif ?>
</body>
</html>
