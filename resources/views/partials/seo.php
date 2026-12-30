<?php
/**
 * The <head> tags built by App\Services\Seo: search, link previews, icons and Schema.org data.
 *
 * @var array<string, mixed> $meta
 */
$og = $meta['og'];
$image = $og['image'];
?>
    <title><?= e($meta['title']) ?></title>
    <meta name="description" content="<?= e($meta['description']) ?>">
    <link rel="canonical" href="<?= e($meta['canonical']) ?>">
    <meta name="robots" content="<?= e($meta['robots']) ?>">
    <meta name="theme-color" content="#FBF5EA">
    <meta name="geo.region" content="NG">
<?php if (! empty($meta['placename'])): ?>
    <meta name="geo.placename" content="<?= e($meta['placename']) ?>">
<?php endif ?>

    <meta property="og:type" content="<?= e($og['type']) ?>">
    <meta property="og:site_name" content="<?= e($og['site_name']) ?>">
    <meta property="og:locale" content="<?= e($og['locale']) ?>">
    <meta property="og:title" content="<?= e($og['title']) ?>">
    <meta property="og:description" content="<?= e($og['description']) ?>">
    <meta property="og:url" content="<?= e($og['url']) ?>">
    <meta property="og:image" content="<?= e($image['url']) ?>">
<?php if (str_starts_with($image['url'], 'https://')): ?>
    <meta property="og:image:secure_url" content="<?= e($image['url']) ?>">
<?php endif ?>
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="<?= e($image['width']) ?>">
    <meta property="og:image:height" content="<?= e($image['height']) ?>">
    <meta property="og:image:alt" content="<?= e($image['alt']) ?>">
<?php if ($og['type'] === 'article' && $og['published'] !== null): ?>
    <meta property="article:published_time" content="<?= e($og['published']) ?>">
<?php endif ?>
<?php if ($og['type'] === 'article' && $og['modified'] !== null): ?>
    <meta property="article:modified_time" content="<?= e($og['modified']) ?>">
<?php endif ?>

    <meta name="twitter:card" content="summary_large_image">
<?php if (! empty($meta['twitter_site'])): ?>
    <meta name="twitter:site" content="<?= e($meta['twitter_site']) ?>">
<?php endif ?>
    <meta name="twitter:title" content="<?= e($og['title']) ?>">
    <meta name="twitter:description" content="<?= e($og['description']) ?>">
    <meta name="twitter:image" content="<?= e($image['url']) ?>">
    <meta name="twitter:image:alt" content="<?= e($image['alt']) ?>">

    <link rel="icon" href="<?= e(asset('assets/brand/favicon-32.png')) ?>" type="image/png" sizes="32x32">
    <link rel="icon" href="<?= e(asset('assets/brand/logo-96.webp')) ?>" type="image/webp" sizes="96x96">
    <link rel="apple-touch-icon" href="<?= e(asset('assets/brand/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(asset('site.webmanifest')) ?>">

    <script type="application/ld+json"><?= $meta['jsonld'] /* Encoded with JSON_HEX_TAG and JSON_HEX_AMP, so it cannot close the script element. */ ?></script>
