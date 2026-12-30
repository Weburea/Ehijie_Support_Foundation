<?php
/** @var Core\View $this */
/** @var array<string, mixed> $user */
/** @var list<array{0: string, 1: int, 2: string, 3: string}> $stats */
/** @var list<array<string, mixed>> $recent */
/** @var array<string, mixed>|null $nextEvent */
/** @var array<string, mixed>|null $latestEvent */
/** @var list<array<string, mixed>> $placeholders */
/** @var list<array<string, mixed>> $drafts */
/** @var int $launchTotal */

$this->extend('layouts/admin', ['title' => $title]);
$admin = config('app.admin_path');
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$first = strtok((string) $user['name'], ' ');
$types = ['contact' => ['Message', 'blue'], 'volunteer' => ['Volunteer', 'green'], 'partner' => ['Partner', 'amber'], 'give' => ['Gift', 'red']];
$tones = ['green' => 'bg-[#E6F2EA] text-forest', 'amber' => 'bg-amber/20 text-[#8A4B00]', 'red' => 'bg-love/10 text-love', 'blue' => 'bg-[#E8EEF8] text-[#28457A]'];
$left = count($placeholders) + count($drafts);
$done = max(0, $launchTotal - $left);
$percent = $launchTotal > 0 ? (int) round($done / $launchTotal * 100) : 100;
$event = $nextEvent ?? $latestEvent;
?>
<?= $this->partial('admin/partials/status') ?>

<?php // Welcome band ?>
<section class="relative overflow-hidden rounded-2xl bg-ink text-cream">
    <div class="pattern-block-grid absolute inset-y-0 right-0 hidden w-1/3 opacity-80 md:block" aria-hidden="true"></div>
    <div class="absolute inset-y-0 right-0 hidden w-1/2 bg-gradient-to-r from-ink to-transparent md:block" aria-hidden="true"></div>
    <div class="relative p-6 sm:p-8 md:max-w-[65%]">
        <p class="text-sm text-cream/60"><?= e(date('l, j F Y')) ?></p>
        <h1 class="mt-1 font-display text-2xl font-bold [font-stretch:108%] sm:text-3xl"><?= e($greeting . ', ' . $first) ?></h1>
        <p class="mt-2 text-sm text-cream/75">Here is what is happening on the foundation’s website today.</p>
        <div class="mt-5 flex flex-wrap gap-2">
            <?php if (in_array($user['role'], ['owner', 'editor'], true)): ?>
                <a href="<?= e(url($admin . '/media/upload')) ?>" class="adm-btn bg-amber text-ink hover:bg-[#FFB54D]"><?= icon('upload', 'size-4') ?> Upload a photo</a>
            <?php endif ?>
            <a href="<?= e(url('/')) ?>" class="adm-btn bg-cream/10 text-cream hover:bg-cream/20"><?= icon('external', 'size-4') ?> View website</a>
        </div>
    </div>
</section>

<?php // Numbers ?>
<section aria-label="At a glance" class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <?php foreach ($stats as [$label, $count, $iconName, $note]): ?>
        <div class="adm-card flex items-start gap-4 p-5">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-cream text-love"><?= icon($iconName, 'size-5') ?></span>
            <div class="min-w-0">
                <p class="text-sm font-medium text-ink/60"><?= e($label) ?></p>
                <p class="mt-0.5 font-display text-3xl font-bold leading-none [font-stretch:112%]"><?= e(number_format($count)) ?></p>
                <p class="mt-1.5 text-xs text-ink/50"><?= e($note) ?></p>
            </div>
        </div>
    <?php endforeach ?>
</section>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <?php // Recent form entries ?>
    <section class="adm-card overflow-hidden xl:col-span-2" aria-labelledby="recent-heading">
        <div class="flex items-center justify-between border-b border-ink/[0.07] px-5 py-4">
            <h2 id="recent-heading" class="adm-subtitle">Recent messages and offers</h2>
        </div>
        <?php if ($recent === []): ?>
            <div class="flex flex-col items-center px-6 py-12 text-center">
                <span class="flex size-11 items-center justify-center rounded-full bg-cream text-ink/40"><?= icon('inbox', 'size-5') ?></span>
                <p class="mt-3 text-sm font-semibold">No messages yet</p>
                <p class="mt-1 text-sm text-ink/55">Messages from the contact and get involved forms appear here.</p>
            </div>
        <?php else: ?>
            <ul class="divide-y divide-ink/[0.06]">
                <?php foreach ($recent as $item): ?>
                    <?php [$typeLabel, $tone] = $types[$item['type']] ?? ['Entry', 'blue'] ?>
                    <li class="flex items-center gap-4 px-5 py-3.5">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-cream text-xs font-bold text-ink/70"><?= e(strtoupper(mb_substr((string) $item['name'], 0, 1))) ?></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold"><?= e($item['name']) ?></p>
                            <p class="truncate text-xs text-ink/55"><?= e($item['email'] ?? '') ?></p>
                        </div>
                        <span class="adm-badge <?= e($tones[$tone]) ?>"><?= e($typeLabel) ?></span>
                        <span class="hidden w-24 text-right text-xs text-ink/50 sm:block"><?= e(date('j M, g:i a', strtotime((string) $item['created_at']) ?: time())) ?></span>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>

    <?php // Event ?>
    <section class="relative overflow-hidden rounded-[0.875rem] bg-forest text-cream" aria-labelledby="event-heading">
        <div class="pattern-medallion absolute inset-0" aria-hidden="true"></div>
        <div class="relative flex h-full flex-col p-5 sm:p-6">
            <h2 id="event-heading" class="text-xs font-bold uppercase tracking-[0.1em] text-leaf"><?= $nextEvent !== null ? 'Next event' : 'Latest outreach' ?></h2>
            <?php if ($event !== null): ?>
                <p class="mt-3 font-display text-lg font-bold leading-snug [font-stretch:108%]"><?= e($event['title']) ?></p>
                <p class="mt-3 flex items-center gap-2 text-sm text-cream/80"><?= icon('calendar', 'size-4 text-amber') ?> <?= e(event_date($event)) ?></p>
                <p class="mt-1.5 flex items-center gap-2 text-sm text-cream/80"><?= icon('map-pin', 'size-4 text-amber') ?> <?= e(event_place($event)) ?></p>
                <?php if ($nextEvent === null): ?>
                    <p class="mt-auto pt-5 text-xs text-cream/60">No new event is scheduled. The website invites visitors to hear about the next one.</p>
                <?php endif ?>
            <?php else: ?>
                <p class="mt-3 text-sm text-cream/80">No events yet.</p>
            <?php endif ?>
        </div>
    </section>
</div>

<?php if ($user['role'] === 'owner' && $launchTotal > 0): ?>
    <?php // Launch checklist ?>
    <section class="adm-card mt-6 p-5 sm:p-6" aria-labelledby="launch-heading">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="launch-heading" class="adm-subtitle">Ready for launch</h2>
                <p class="mt-1 text-sm text-ink/60"><?= $left === 0 ? 'Everything is in place.' : e($left) . ' things to finish before the website goes live.' ?></p>
            </div>
            <p class="font-display text-2xl font-bold [font-stretch:112%]"><?= e($percent) ?>%</p>
        </div>
        <progress class="adm-progress mt-4" value="<?= e($percent) ?>" max="100" aria-label="Launch progress"><?= e($percent) ?>%</progress>
        <?php if ($left > 0): ?>
            <div class="mt-5 grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($placeholders as $setting): ?>
                    <p class="flex items-center gap-2.5"><span class="size-4 shrink-0 rounded-full border-2 border-ink/20" aria-hidden="true"></span><?= e($setting['label']) ?></p>
                <?php endforeach ?>
                <?php foreach ($drafts as $draft): ?>
                    <p class="flex items-center gap-2.5"><span class="size-4 shrink-0 rounded-full border-2 border-ink/20" aria-hidden="true"></span>Approve: <?= e($draft['title']) ?></p>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </section>
<?php endif ?>
