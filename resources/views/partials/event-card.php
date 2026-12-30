<?php
/** @var array<string, mixed> $event */
$time = strtotime((string) $event['starts_at']) ?: time();
$past = $event['status'] === 'completed' || $time < time();
?>
<article class="card sm:flex-row">
    <?php // Day, month and year: one line on phones, a centred column from 640px ?>
    <time datetime="<?= e(date('Y-m-d', $time)) ?>" class="flex shrink-0 flex-row items-baseline justify-center gap-2 px-6 py-4 text-center sm:w-32 sm:flex-col sm:items-center sm:justify-center sm:gap-1 sm:py-6 <?= $past ? 'bg-ink/5 text-ink' : 'bg-amber text-ink' ?>">
        <span class="font-display text-4xl font-bold leading-none [font-stretch:125%]"><?= e(date('j', $time)) ?></span>
        <span class="font-bold uppercase tracking-wide"><?= e(date('M', $time)) ?></span>
        <span class="font-semibold <?= $past ? 'text-ink/70' : 'text-ink/80' ?>"><?= e(date('Y', $time)) ?></span>
    </time>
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
