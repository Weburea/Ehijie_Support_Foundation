<?php
/** @var Core\View $this */
/** @var list<array<string, mixed>> $upcoming */
/** @var list<array<string, mixed>> $past */
/** @var string $initialTab */
$this->extend('layouts/app', ['title' => $title, 'description' => $description]);
?>
<?= $this->partial('partials/page-header', [
    'title' => 'Events',
    'eyebrow' => 'Outreaches and gatherings',
    'intro' => 'Where the foundation meets the communities it serves.',
]) ?>

<section class="container-site section-space" x-data="tabs" data-initial="<?= e($initialTab) ?>">
    <div role="tablist" aria-label="Events" class="inline-flex gap-1 rounded-full bg-ink/5 p-1" x-cloak>
        <button type="button" role="tab" data-tab="upcoming" x-bind="tab" class="min-h-11 rounded-full px-5 font-semibold aria-selected:bg-ink aria-selected:text-cream">Upcoming (<?= e(count($upcoming)) ?>)</button>
        <button type="button" role="tab" data-tab="past" x-bind="tab" class="min-h-11 rounded-full px-5 font-semibold aria-selected:bg-ink aria-selected:text-cream">Past (<?= e(count($past)) ?>)</button>
    </div>

    <section role="tabpanel" data-panel="upcoming" x-bind="panel" class="mt-8">
        <h2 class="no-js-heading heading-title mb-5">Upcoming</h2>
        <?php if ($upcoming === []): ?>
            <div class="grid gap-6 rounded-card bg-forest p-6 on-dark sm:p-10 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-8">
                    <p class="heading-title">No event is scheduled yet</p>
                    <p class="mt-3 text-cream/90">The foundation holds a Christmas outreach every year. Leave your email and we will tell you as soon as the next one is announced.</p>
                </div>
                <div class="lg:col-span-4 lg:text-right">
                    <a href="<?= e('#newsletter') ?>" class="btn btn-amber">Tell me about the next one</a>
                </div>
            </div>
        <?php else: ?>
            <ul class="grid gap-5 lg:grid-cols-2">
                <?php foreach ($upcoming as $event): ?>
                    <li><?= $this->partial('partials/event-card', ['event' => $event]) ?></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>

    <section role="tabpanel" data-panel="past" x-bind="panel" class="mt-8">
        <h2 class="no-js-heading heading-title mb-5">Past</h2>
        <?php if ($past === []): ?>
            <p>No past events yet.</p>
        <?php else: ?>
            <ul class="grid gap-5 lg:grid-cols-2">
                <?php foreach ($past as $event): ?>
                    <li><?= $this->partial('partials/event-card', ['event' => $event]) ?></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>
</section>

<?= $this->partial('partials/newsletter', ['from' => '/events']) ?>
