<?php
/** @var Core\View $this */
/** @var array<string, mixed> $user */
/** @var array<string, int> $counts */
/** @var array<string, mixed>|null $nextEvent */
/** @var list<array<string, mixed>> $placeholders */
/** @var list<array<string, mixed>> $drafts */

use App\Models\User;

$this->extend('layouts/admin', ['title' => $title]);
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
?>
<p class="eyebrow text-love"><?= e(User::ROLES[$user['role']] ?? '') ?></p>
<h1 class="heading-section mt-2"><?= e($greeting . ', ' . strtok((string) $user['name'], ' ')) ?></h1>
<div class="mt-6"><?= $this->partial('admin/partials/status') ?></div>

<section aria-label="Inbox" class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    <?php foreach ($counts as $label => $count): ?>
        <div class="rounded-card bg-paper p-5 shadow-[0_0_0_1px_rgb(26_20_18/0.08)]">
            <p class="font-display text-4xl font-bold [font-stretch:125%] <?= $count > 0 ? 'text-love' : 'text-ink/40' ?>"><?= e($count) ?></p>
            <p class="mt-1 text-sm font-semibold text-ink/75"><?= e($label) ?></p>
        </div>
    <?php endforeach ?>
</section>
<p class="mt-3 text-sm text-ink/70">The inbox for reading these arrives with the next admin menus.</p>

<div class="mt-10 grid gap-6 lg:grid-cols-2">
    <section class="rounded-card bg-forest p-6 on-dark sm:p-8" aria-labelledby="next-event">
        <h2 id="next-event" class="eyebrow text-leaf">Next event</h2>
        <?php if ($nextEvent !== null): ?>
            <p class="heading-title mt-3"><?= e($nextEvent['title']) ?></p>
            <p class="mt-2 text-cream/85"><?= e(event_date($nextEvent)) ?> · <?= e(event_place($nextEvent)) ?></p>
        <?php else: ?>
            <p class="heading-title mt-3">No event is scheduled</p>
            <p class="mt-2 text-cream/85">The website shows the latest outreach and invites people to hear about the next one.</p>
        <?php endif ?>
    </section>

    <?php if (in_array($user['role'], ['owner', 'editor'], true)): ?>
        <section class="rounded-card bg-paper p-6 shadow-[0_0_0_1px_rgb(26_20_18/0.08)] sm:p-8" aria-labelledby="quick">
            <h2 id="quick" class="eyebrow text-love">Quick actions</h2>
            <ul class="mt-4 space-y-2">
                <li><a href="<?= e(url(config('app.admin_path') . '/media/upload')) ?>" class="link-arrow">Upload a photo <?= icon('arrow-right', 'size-5') ?></a></li>
                <li><a href="<?= e(url('/')) ?>" class="link-arrow">View the website <?= icon('arrow-right', 'size-5') ?></a></li>
            </ul>
        </section>
    <?php endif ?>
</div>

<?php if ($placeholders !== [] || $drafts !== []): ?>
    <section class="mt-10 rounded-card border-2 border-amber bg-amber/10 p-6 sm:p-8" aria-labelledby="before-launch">
        <h2 id="before-launch" class="heading-title">Before the website goes live</h2>
        <?php if ($placeholders !== []): ?>
            <p class="mt-3">These settings still hold dummy values:</p>
            <ul class="mt-2 grid gap-x-6 sm:grid-cols-2">
                <?php foreach ($placeholders as $setting): ?>
                    <li class="flex min-h-9 items-center gap-2"><span class="size-2 rounded-full bg-love" aria-hidden="true"></span><?= e($setting['label']) ?></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
        <?php if ($drafts !== []): ?>
            <p class="mt-5">These pages need the foundation’s approval:</p>
            <ul class="mt-2">
                <?php foreach ($drafts as $draft): ?>
                    <li class="flex min-h-9 items-center gap-2"><span class="size-2 rounded-full bg-love" aria-hidden="true"></span><?= e($draft['title']) ?></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>
<?php endif ?>
