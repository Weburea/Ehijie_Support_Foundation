<?php
/**
 * One subscriber: when they signed up, confirmed or left, and delete.
 *
 * @var Core\View $this
 * @var string $title
 * @var array<string, mixed> $subscriber
 * @var array{badge: string, tone: string} $badge
 */
$base = url(config('app.admin_path') . '/subscribers');
$this->extend('layouts/admin', ['title' => $title, 'crumbs' => [['Subscribers', $base]]]);
$when = static fn (?string $date): string => $date ? date('j M Y, g:i a', strtotime($date) ?: time()) : 'Not yet';
$tones = ['green' => 'bg-[#E6F2EA] text-forest', 'amber' => 'bg-amber/20 text-[#8A4B00]', 'grey' => 'bg-ink/[0.06] text-ink/70'];
?>
<?= $this->partial('admin/partials/page-head', [
    'title' => $title,
    'back' => [$base, 'All subscribers'],
]) ?>
<?= $this->partial('admin/partials/status') ?>

<div class="grid max-w-3xl gap-6">
    <section class="adm-card p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="adm-subtitle">Details</h2>
            <span class="adm-badge <?= e($tones[$badge['tone']] ?? $tones['grey']) ?>"><?= e($badge['badge']) ?></span>
        </div>
        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="adm-label">Email</dt><dd class="mt-1 break-all font-semibold"><?= e($subscriber['email']) ?></dd></div>
            <div><dt class="adm-label">Name</dt><dd class="mt-1"><?= e($subscriber['name'] ?: 'Not given') ?></dd></div>
            <div><dt class="adm-label">Signed up</dt><dd class="mt-1"><?= e($when((string) $subscriber['consented_at'])) ?></dd></div>
            <div><dt class="adm-label">Confirmed</dt><dd class="mt-1"><?= e($when($subscriber['confirmed_at'])) ?></dd></div>
            <?php if ($subscriber['unsubscribed_at'] !== null): ?>
                <div><dt class="adm-label">Left</dt><dd class="mt-1"><?= e($when($subscriber['unsubscribed_at'])) ?></dd></div>
            <?php endif ?>
            <div><dt class="adm-label">Signed up on</dt><dd class="mt-1"><?= e(ucfirst(str_replace(['-', '_'], ' ', (string) ($subscriber['source'] ?? '')))) ?: 'Website' ?></dd></div>
        </dl>
    </section>

    <section class="adm-card border border-love/15 p-5 sm:p-6">
        <h2 class="adm-subtitle text-love">Delete</h2>
        <p class="mt-1 text-sm text-ink/60">Removes their email address completely, for example when they ask. This cannot be undone.</p>
        <form method="post" action="<?= e($base . '/' . $subscriber['id'] . '/delete') ?>" class="mt-4 flex flex-wrap items-center justify-between gap-4">
            <?= csrf_field() ?>
            <label class="flex items-center gap-2.5 text-sm">
                <input type="checkbox" name="confirm" value="1" class="size-4 accent-love">
                Yes, delete this subscriber for good
            </label>
            <button type="submit" class="adm-btn bg-love/10 text-love hover:bg-love hover:text-cream"><?= icon('trash', 'size-4') ?> Delete</button>
        </form>
        <?php if (error('confirm') !== ''): ?><p class="adm-error"><?= e(error('confirm')) ?></p><?php endif ?>
    </section>
</div>
