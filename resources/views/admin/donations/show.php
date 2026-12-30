<?php
/**
 * One donation: amount, status, cause, donor and the provider's reference.
 *
 * @var Core\View $this
 * @var string $title
 * @var array<string, mixed> $donation
 * @var array{badge: string, tone: string} $badge
 * @var array{title: string, text: string, tone: string, icon: string} $notice
 */
$admin = config('app.admin_path');
$base = url($admin . '/donations');
$this->extend('layouts/admin', ['title' => $title, 'crumbs' => [['Donations', $base]]]);
$when = static fn (?string $date): string => $date ? date('j M Y, g:i a', strtotime($date) ?: time()) : 'Not yet';
$tones = [
    'green' => 'bg-[#E6F2EA] text-forest',
    'amber' => 'bg-amber/20 text-[#8A4B00]',
    'red' => 'bg-love/10 text-love',
    'grey' => 'bg-ink/[0.06] text-ink/70',
    'blue' => 'bg-[#E8EEF8] text-[#28457A]',
];
?>
<?= $this->partial('admin/partials/page-head', ['title' => $title, 'back' => [$base, 'All donations']]) ?>
<?= $this->partial('admin/partials/status') ?>
<?= $this->partial('admin/partials/notice', $notice) ?>

<div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
    <section class="adm-card p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="adm-subtitle">Gift</h2>
            <span class="adm-badge <?= e($tones[$badge['tone']] ?? $tones['grey']) ?>"><?= e($badge['badge']) ?></span>
        </div>
        <p class="mt-4 font-display text-3xl font-bold [font-stretch:110%]"><?= e(money((int) $donation['amount'], (string) $donation['currency'])) ?></p>
        <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="adm-label">For</dt><dd class="mt-1 font-medium"><?= e($donation['program_title'] ?? 'Wherever it is needed most') ?></dd></div>
            <div><dt class="adm-label">How often</dt><dd class="mt-1"><?= $donation['frequency'] === 'monthly' ? 'Every month' : 'Once' ?></dd></div>
            <div><dt class="adm-label">Started</dt><dd class="mt-1"><?= e($when((string) $donation['created_at'])) ?></dd></div>
            <div><dt class="adm-label">Paid</dt><dd class="mt-1"><?= e($when($donation['paid_at'])) ?></dd></div>
            <div><dt class="adm-label">Reference</dt><dd class="mt-1 break-all font-mono text-xs font-semibold"><?= e($donation['reference']) ?></dd></div>
            <div><dt class="adm-label">Payment provider</dt><dd class="mt-1"><?= e($donation['gateway'] === 'fake' ? 'Test provider (no real money)' : ucfirst((string) $donation['gateway'])) ?></dd></div>
        </dl>

        <?php if ($donation['status'] === 'pending'): ?>
            <form method="post" action="<?= e($base . '/' . $donation['id'] . '/check') ?>" class="mt-6 flex flex-wrap items-center gap-3 border-t border-ink/[0.07] pt-5">
                <?= csrf_field() ?>
                <button type="submit" class="adm-btn adm-btn-ghost"><?= icon('search', 'size-4') ?> Check with the provider</button>
                <p class="text-sm text-ink/60">A gift is marked paid only when the provider confirms it.</p>
            </form>
        <?php endif ?>
    </section>

    <section class="adm-card h-fit p-5 sm:p-6">
        <h2 class="adm-subtitle">Donor</h2>
        <p class="mt-4 font-semibold"><?= e($donation['donor_name']) ?></p>
        <p class="break-all text-sm text-ink/65"><?= e($donation['donor_email']) ?></p>
        <a href="<?= e(url($admin . '/donors/' . $donation['donor_id'])) ?>" class="adm-btn adm-btn-ghost mt-4"><?= icon('user', 'size-4') ?> Open donor</a>
    </section>
</div>
