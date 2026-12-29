<?php
/** @var Core\View $this */
/** @var string|null $title */
/** @var bool|null $noindex */
$css = asset('resources/css/app.css');
$js = asset('resources/js/app.js');
$siteName = (string) config('seo.site_name');
$pageTitle = isset($title) && $title !== $siteName ? $title . config('seo.title_separator') . $siteName : $siteName;
?>
<!doctype html>
<html lang="en-NG">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <?php if (! empty($description)): ?>
        <meta name="description" content="<?= e($description) ?>">
    <?php endif ?>
    <meta name="theme-color" content="#FBF5EA">
    <link rel="icon" href="<?= e(asset('assets/brand/logo-96.webp')) ?>" type="image/webp">
    <?php if (! empty($noindex)): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif ?>
    <?php if ($css !== ''): ?>
        <link rel="stylesheet" href="<?= e($css) ?>">
    <?php endif ?>
    <?php if ($js !== ''): ?>
        <script type="module" src="<?= e($js) ?>"></script>
    <?php endif ?>
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only z-[60] rounded-full bg-ink px-5 py-3 text-cream focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to content</a>
    <?= $this->partial('partials/header', ['overlay' => ! empty($headerOverlay)]) ?>
    <main id="main" class="flex-1">
        <?= $this->section('content') ?>
    </main>
    <?= $this->partial('partials/footer') ?>
</body>
</html>
