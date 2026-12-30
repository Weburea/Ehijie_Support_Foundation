<?php
/** @var Core\View $this */
/** @var string|null $title */
/** @var string|null $description */
/** @var array<string, mixed>|null $seo Search and sharing details; see App\Services\Seo. */
/** @var bool|null $noindex */

use App\Services\Consent;
use App\Services\Seo;
use Core\App;

$css = asset('resources/css/app.css');
$js = asset('resources/js/app.js');
$meta = Seo::build([
    'title' => $title ?? null,
    'description' => $description ?? null,
    'seo' => $seo ?? [],
    'noindex' => $noindex ?? false,
]);

// Cookie choice: trackers load only after consent; YouTube plays inline only with marketing consent.
$trackers = Consent::trackers();
$request = App::instance()->request();
$here = ($request?->path() ?? '/') . ($request !== null && $request->query() !== [] ? '?' . http_build_query($request->query()) : '');
?>
<!doctype html>
<html lang="en-NG"<?= Consent::allows('marketing') ? ' data-marketing="1"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
<?= $this->partial('partials/seo', ['meta' => $meta]) ?>
    <?php // The heading and body fonts, fetched with the stylesheet so text does not jump when they arrive ?>
    <?php foreach (['archivo-normal-latin', 'plus-jakarta-sans-normal-latin'] as $font): ?>
        <?php if (($fontUrl = vite_font($font)) !== ''): ?><link rel="preload" href="<?= e($fontUrl) ?>" as="font" type="font/woff2" crossorigin><?php endif ?>
    <?php endforeach ?>
    <?php if ($css !== ''): ?>
        <link rel="stylesheet" href="<?= e($css) ?>">
    <?php endif ?>
    <?php if ($js !== ''): ?>
        <script type="module" src="<?= e($js) ?>"></script>
    <?php endif ?>
    <?php if ($trackers !== []): ?>
        <?php if (isset($trackers['analytics'])): ?><meta name="ef-analytics" content="<?= e($trackers['analytics']) ?>"><?php endif ?>
        <?php if (isset($trackers['marketing'])): ?><meta name="ef-pixel" content="<?= e($trackers['marketing']) ?>"><?php endif ?>
        <script type="module" src="<?= e(asset('resources/js/tracking.js')) ?>"></script>
    <?php endif ?>
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only z-[60] rounded-full bg-ink px-5 py-3 text-cream focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to content</a>
    <?php // Early in the page so keyboard and screen reader users meet it first; it shows fixed at the bottom. ?>
    <?php if (Consent::needsAsking()): ?>
        <?= $this->partial('partials/cookie-banner', ['back' => $here]) ?>
    <?php endif ?>
    <?= $this->partial('partials/header', ['overlay' => ! empty($headerOverlay)]) ?>
    <main id="main" class="flex-1">
        <?= $this->section('content') ?>
    </main>
    <?= $this->partial('partials/footer') ?>
</body>
</html>
