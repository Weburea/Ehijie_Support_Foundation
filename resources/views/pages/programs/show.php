<?php
/** @var Core\View $this */
/** @var array<string, mixed> $program */
/** @var array<string, mixed>|null $image */
/** @var list<array<string, mixed>> $events */
/** @var list<array<string, mixed>> $photos */

use App\Models\Program;

$this->extend('layouts/app', ['title' => $title, 'description' => $description]);

$statusNote = [
    'active' => 'This program is running.',
    'yearly' => 'This program runs every year.',
    'planned' => 'This program is planned. It begins as resources and partnerships allow.',
    'to_confirm' => 'Details of what this program has delivered so far are being confirmed.',
][$program['status']] ?? '';
?>
<?= $this->partial('partials/page-header', [
    'title' => $program['title'],
    'eyebrow' => $program['service_title'],
    'intro' => $program['tagline'] ?: $program['summary'],
    'crumbs' => [['Programs', '/programs']],
]) ?>

<section class="container-site section-space grid gap-10 lg:grid-cols-12">
    <div class="lg:col-span-7">
        <div class="flex flex-wrap items-center gap-3 rounded-card border border-ink/10 bg-paper p-5">
            <span class="pill <?= in_array($program['status'], ['active', 'yearly'], true) ? 'bg-forest text-cream' : ($program['status'] === 'planned' ? 'bg-amber text-ink' : 'bg-ink/10') ?>">
                <?= e(Program::statusLabel((string) $program['status'])) ?>
            </span>
            <p><?= e($statusNote) ?></p>
        </div>
        <?php if ($program['tagline']): ?>
            <p class="mt-8 text-lg"><?= e($program['summary']) ?></p>
        <?php endif ?>
        <div class="prose-site mt-8 text-lg">
            <?= rich_text($program['body']) ?>
        </div>
    </div>
    <aside class="lg:col-span-5" data-motion="photo">
        <?php if ($image !== null): ?>
            <?= media_img($image, '(min-width: 1024px) 40vw, 100vw', 'aspect-[4/3] w-full rounded-card object-cover') ?>
        <?php else: ?>
            <?= $this->partial('partials/program-cover', ['program' => $program, 'class' => 'aspect-[4/3] rounded-card']) ?>
        <?php endif ?>
        <div class="mt-6 rounded-card bg-forest p-6 on-dark">
            <h2 class="heading-title">Support this program</h2>
            <p class="mt-3 text-cream/90">Volunteer, partner with the foundation, or give food and school materials.</p>
            <a href="<?= e(url('/get-involved')) ?>" class="btn btn-amber mt-5">Get involved</a>
        </div>
        <div class="mt-6">
            <?= $this->partial('partials/share', ['shareUrl' => url('/programs/' . $program['slug']), 'shareTitle' => $program['title']]) ?>
        </div>
    </aside>
</section>

<?php if ($events !== []): ?>
    <section class="bg-paper" aria-labelledby="program-events">
        <div class="container-site section-space">
            <h2 id="program-events" class="heading-section">Events</h2>
            <ul class="mt-8 grid gap-5 lg:grid-cols-2">
                <?php foreach ($events as $event): ?>
                    <li><?= $this->partial('partials/event-card', ['event' => $event]) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    </section>
<?php endif ?>

<?php if ($photos !== []): ?>
    <section class="container-site section-space" aria-labelledby="program-photos">
        <h2 id="program-photos" class="heading-section">Photos</h2>
        <ul class="mt-8 grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
            <?php foreach ($photos as $photo): ?>
                <li><?= media_img($photo, '(min-width: 640px) 25vw, 50vw', 'aspect-square w-full rounded-xl object-cover') ?></li>
            <?php endforeach ?>
        </ul>
        <a href="<?= e(url('/gallery')) ?>" class="link-arrow mt-6">Open the gallery <?= icon('arrow-right', 'size-5') ?></a>
    </section>
<?php endif ?>
