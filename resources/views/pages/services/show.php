<?php
/** @var Core\View $this */
/** @var array<string, mixed> $service */
/** @var list<array<string, mixed>> $programs */
/** @var array<int, array<string, mixed>> $images */
$this->extend('layouts/app', ['title' => $title, 'description' => $description]);
?>
<?= $this->partial('partials/page-header', [
    'title' => $service['title'],
    'eyebrow' => 'Our services',
    'intro' => $service['summary'],
    'crumbs' => [['Services', '/services']],
]) ?>

<section class="container-site section-space grid gap-10 lg:grid-cols-12">
    <div class="lg:col-span-4">
        <?php if (! empty($service['who_we_help'])): ?>
            <h2 class="eyebrow text-love">Who we help</h2>
            <p class="mt-3 text-lg"><?= e($service['who_we_help']) ?></p>
        <?php endif ?>
    </div>
    <div class="lg:col-span-8">
        <h2 class="heading-title">What this pillar covers</h2>
        <div class="prose-site mt-5 text-lg">
            <?= rich_text($service['body']) ?>
        </div>
    </div>
</section>

<div class="pattern-strip" aria-hidden="true"></div>

<section class="bg-paper" aria-labelledby="service-programs">
    <div class="container-site section-space">
        <h2 id="service-programs" class="heading-section"><?= count($programs) === 1 ? 'Its program' : 'Its programs' ?></h2>
        <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($programs as $program): ?>
                <li><?= $this->partial('partials/program-card', ['program' => $program, 'image' => $images[(int) $program['image_id']] ?? null]) ?></li>
            <?php endforeach ?>
        </ul>
    </div>
</section>
