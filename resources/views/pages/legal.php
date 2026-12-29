<?php
/** @var Core\View $this */
/** @var array<string, mixed> $page */
$this->extend('layouts/app', ['title' => $title, 'description' => $description ?? '']);
$body = (string) ($page['fields']['body'] ?? '');
?>
<?= $this->partial('partials/page-header', ['title' => $page['title'], 'eyebrow' => 'Policies']) ?>

<section class="container-site section-space">
    <?php if ((int) $page['needs_review'] === 1): ?>
        <p class="mb-8 max-w-prose rounded-card border-l-4 border-amber bg-paper p-5" role="note">
            <strong>Draft.</strong> This text is being reviewed by the foundation and may change before the site launches.
        </p>
    <?php endif ?>
    <?php if ($body !== ''): ?>
        <div class="prose-site text-lg"><?= rich_text($body) ?></div>
    <?php else: ?>
        <p class="text-lg">This page is being prepared.</p>
    <?php endif ?>
    <?php if (! empty($page['updated_at'])): ?>
        <p class="mt-10 text-sm text-ink/70">Last updated <?= e(date('j F Y', strtotime((string) $page['updated_at']) ?: time())) ?></p>
    <?php endif ?>
</section>
