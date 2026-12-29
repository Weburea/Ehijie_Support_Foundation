<?php
/** @var Core\View $this */
/** @var string|null $title */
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
    <?php if ($css !== ''): ?>
        <link rel="stylesheet" href="<?= e($css) ?>">
    <?php endif ?>
    <?php if ($js !== ''): ?>
        <script type="module" src="<?= e($js) ?>"></script>
    <?php endif ?>
</head>
<body>
    <a href="#main" class="sr-only focus:not-sr-only">Skip to content</a>
    <main id="main">
        <?= $this->section('content') ?>
    </main>
</body>
</html>
