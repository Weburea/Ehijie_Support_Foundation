<?php
/** @var Core\View $this */
/** @var array<string, mixed> $event */
/** @var array<string, mixed>|null $image */
/** @var array<string, mixed>|null $album */
/** @var list<array<string, mixed>> $photos */
/** @var bool $isPast */
$this->extend('layouts/app', ['title' => $title, 'description' => $description]);

$place = event_place($event);
$start = strtotime((string) $event['starts_at']) ?: time();
$googleCalendar = 'https://calendar.google.com/calendar/render?' . http_build_query([
    'action' => 'TEMPLATE',
    'text' => $event['title'],
    'dates' => (int) $event['time_confirmed'] === 1
        ? gmdate('Ymd\THis\Z', $start) . '/' . gmdate('Ymd\THis\Z', $start + 7200)
        : date('Ymd', $start) . '/' . date('Ymd', $start + 86400),
    'location' => $place,
    'details' => url('/events/' . $event['slug']),
]);
?>
<?= $this->partial('partials/page-header', [
    'title' => $event['title'],
    'eyebrow' => $isPast ? 'Past event' : 'Upcoming event',
    'intro' => $event['summary'] ?? '',
    'crumbs' => [['Events', '/events']],
]) ?>

<section class="container-site section-space grid gap-10 lg:grid-cols-12">
    <div class="lg:col-span-7">
        <?php if ($image !== null): ?>
            <?= media_img($image, '(min-width: 1024px) 55vw, 100vw', 'aspect-[16/10] w-full rounded-card object-cover', true) ?>
        <?php endif ?>
        <?php if (! empty($event['body'])): ?>
            <div class="prose-site mt-8 text-lg"><?= rich_text($event['body']) ?></div>
        <?php endif ?>
        <?php if ($event['program_slug']): ?>
            <p class="mt-8 text-lg">Part of <a href="<?= e(url('/programs/' . $event['program_slug'])) ?>" class="font-semibold text-love underline"><?= e($event['program_title']) ?></a>.</p>
        <?php endif ?>
    </div>

    <aside class="lg:col-span-5">
        <div class="rounded-card bg-forest p-6 on-dark sm:p-8">
            <?php // Each term and its details sit directly in a div, as a description list needs. The icon is part of the term. ?>
            <dl class="grid gap-6">
                <div class="relative pl-10">
                    <dt class="eyebrow text-leaf"><?= icon('calendar', 'absolute left-0 top-1 size-6 text-amber') ?>When</dt>
                    <dd class="mt-1 text-lg"><?= e(event_date($event)) ?></dd>
                </div>
                <div class="relative pl-10">
                    <dt class="eyebrow text-leaf"><?= icon('map-pin', 'absolute left-0 top-1 size-6 text-amber') ?>Where</dt>
                    <dd class="mt-1 text-lg"><?= e($place) ?></dd>
                    <?php if ($place !== 'Venue to be confirmed'): ?>
                        <dd class="mt-2"><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($place . ', Nigeria')) ?>" rel="noopener" class="link-arrow min-h-0 text-amber">Open in Google Maps <?= icon('arrow-right', 'size-5') ?></a></dd>
                    <?php endif ?>
                </div>
            </dl>
            <?php if (! $isPast): ?>
                <div class="mt-8 flex flex-wrap gap-3 border-t border-cream/20 pt-6">
                    <a href="<?= e(url('/events/' . $event['slug'] . '/calendar.ics')) ?>" class="btn btn-amber">Add to my calendar</a>
                    <a href="<?= e($googleCalendar) ?>" rel="noopener" class="btn bg-cream/15">Google Calendar</a>
                </div>
            <?php endif ?>
        </div>
        <?php if (! empty($registrationOpen)): ?>
            <div id="register" class="mt-6 rounded-card border border-ink/10 bg-paper p-6 sm:p-8" tabindex="-1">
                <h2 class="heading-title">Register for this event</h2>
                <div class="mt-4"><?= $this->partial('partials/form-status') ?></div>
                <form method="post" action="<?= e(url('/events/' . $event['slug'] . '/register')) ?>" class="mt-4 grid gap-5" novalidate>
                    <?= csrf_field() ?>
                    <?= App\Services\FormGuard::fields() ?>
                    <?= $this->partial('partials/field', ['name' => 'name', 'label' => 'Your name', 'required' => true, 'autocomplete' => 'name']) ?>
                    <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
                    <?= $this->partial('partials/field', ['name' => 'phone', 'label' => 'Phone or WhatsApp', 'type' => 'tel', 'autocomplete' => 'tel']) ?>
                    <?= $this->partial('partials/field', ['name' => 'guests', 'label' => 'Number of people, including you', 'type' => 'number', 'required' => true, 'value' => '1']) ?>
                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="consent" value="1" id="f-consent" class="mt-1 size-5 shrink-0 accent-love">
                        <span>I agree that the foundation may store my details for this event, as described in the <a href="<?= e(url('/privacy')) ?>" class="text-love underline">Privacy Policy</a>.</span>
                    </label>
                    <?php if (error('consent') !== ''): ?><p class="font-semibold text-love"><?= e(error('consent')) ?></p><?php endif ?>
                    <div><button type="submit" class="btn btn-primary">Register for this event</button></div>
                </form>
            </div>
        <?php endif ?>
        <div class="mt-6">
            <?= $this->partial('partials/share', ['shareUrl' => url('/events/' . $event['slug']), 'shareTitle' => $event['title']]) ?>
        </div>
    </aside>
</section>

<?php if ($photos !== []): ?>
    <section class="bg-paper" aria-labelledby="event-photos">
        <div class="container-site section-space">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="event-photos" class="heading-section">Photos</h2>
                <a href="<?= e(url('/gallery/' . $album['slug'])) ?>" class="link-arrow">See all the photos <?= icon('arrow-right', 'size-5') ?></a>
            </div>
            <ul class="mt-8 grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3">
                <?php foreach ($photos as $photo): ?>
                    <li><?= media_img($photo, '(min-width: 640px) 33vw, 50vw', 'aspect-[4/3] w-full rounded-xl object-cover') ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    </section>
<?php endif ?>
