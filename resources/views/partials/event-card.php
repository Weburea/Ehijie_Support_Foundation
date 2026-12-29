<?php
/** @var array<string, mixed> $event */
$time = strtotime((string) $event['starts_at']) ?: time();
$past = $event['status'] === 'completed' || $time < time();
?>
<article class="card sm:flex-row">
    <div class="flex shrink-0 flex-row items-baseline justify-center gap-2 px-6 py-4 sm:w-32 sm:flex-col sm:items-center sm:py-6 <?= $past ? 'bg-ink/5 text-ink' : 'bg-amber text-ink' ?>">
        <span class="font-display text-4xl font-bold [font-stretch:125%]"><?= e(date('j', $time)) ?></span>
        <span class="font-bold"><?= e(date('M Y', $time)) ?></span>
    </div>
    <div class="flex flex-1 flex-col p-6">
        <span class="pill self-start <?= $past ? 'bg-ink/10' : 'bg-forest text-cream' ?>">
            <?= e(match ($event['status']) { 'postponed' => 'Postponed', 'cancelled' => 'Cancelled', default => $past ? 'Past event' : 'Upcoming' }) ?>
        </span>
        <h3 class="heading-title mt-3"><?= e($event['title']) ?></h3>
        <p class="mt-2 flex items-start gap-2 text-sm text-ink/75"><?= icon('calendar', 'mt-0.5 size-4 shrink-0') ?> <?= e(event_date($event)) ?></p>
        <p class="mt-1 flex items-start gap-2 text-sm text-ink/75"><?= icon('map-pin', 'mt-0.5 size-4 shrink-0') ?> <?= e(event_place($event)) ?></p>
        <a href="<?= e(url('/events/' . $event['slug'])) ?>" class="link-arrow mt-auto pt-4">
            <?= $past ? 'See what happened' : 'See the event details' ?><span class="sr-only">: <?= e($event['title']) ?></span> <?= icon('arrow-right', 'size-5') ?>
        </a>
    </div>
</article>
