<?php
/** @var Core\View $this */
/** @var array<string, array{title: string, programs: list<array<string, mixed>>}> $groups */
/** @var array<int, array<string, mixed>> $images */
$this->extend('layouts/app', ['title' => $title, 'description' => $description]);
?>
<?= $this->partial('partials/page-header', [
    'title' => 'Our programs',
    'eyebrow' => 'Programs',
    'intro' => 'Each program shows its status plainly: what is active today and what is planned for the future.',
]) ?>

<?php foreach ($groups as $slug => $group): ?>
    <section class="container-site section-space" aria-labelledby="group-<?= e($slug) ?>">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="group-<?= e($slug) ?>" class="heading-section max-w-[22ch]"><?= e($group['title']) ?></h2>
            <a href="<?= e(url('/services/' . $slug)) ?>" class="link-arrow">About this pillar <?= icon('arrow-right', 'size-5') ?></a>
        </div>
        <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($group['programs'] as $program): ?>
                <li><?= $this->partial('partials/program-card', ['program' => $program, 'image' => $images[(int) $program['image_id']] ?? null]) ?></li>
            <?php endforeach ?>
        </ul>
    </section>
    <div class="pattern-strip" aria-hidden="true"></div>
<?php endforeach ?>

<section class="container-site section-space text-center">
    <h2 class="heading-section mx-auto max-w-[24ch]">Help a planned program begin</h2>
    <p class="mx-auto mt-4 max-w-prose text-lg">Planned programs start as resources and partnerships allow. Partners, volunteers and donors of food and school materials make the difference.</p>
    <a href="<?= e(url('/get-involved')) ?>" class="btn btn-primary mt-8">Get involved</a>
</section>
