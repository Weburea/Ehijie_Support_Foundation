<?php
/**
 * One donor: contact details, whether they agreed to be named, and their gifts.
 *
 * @var Core\View $this
 * @var string $title
 * @var array<string, mixed> $donor
 * @var list<array<string, mixed>> $donations
 */
use App\Controllers\Admin\DonationController;

$admin = config('app.admin_path');
$base = url($admin . '/donors');
$this->extend('layouts/admin', ['title' => $title, 'crumbs' => [['Donors', $base]]]);
$when = static fn (?string $date): string => $date ? date('j M Y, g:i a', strtotime($date) ?: time()) : 'Not yet';
$tones = [
    'green' => 'bg-[#E6F2EA] text-forest',
    'amber' => 'bg-amber/20 text-[#8A4B00]',
    'red' => 'bg-love/10 text-love',
    'grey' => 'bg-ink/[0.06] text-ink/70',
    'blue' => 'bg-[#E8EEF8] text-[#28457A]',
];
?>
<?= $this->partial('admin/partials/page-head', ['title' => $title, 'back' => [$base, 'All donors']]) ?>
<?= $this->partial('admin/partials/status') ?>

<div class="grid max-w-4xl gap-6">
    <section class="adm-card p-5 sm:p-6">
        <h2 class="adm-subtitle">Details</h2>
        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="adm-label">Email</dt><dd class="mt-1 break-all"><a href="mailto:<?= e($donor['email']) ?>" class="font-semibold text-forest underline underline-offset-2"><?= e($donor['email']) ?></a></dd></div>
            <div><dt class="adm-label">Phone</dt><dd class="mt-1"><?= e($donor['phone'] ?: 'Not given') ?></dd></div>
            <div><dt class="adm-label">Country</dt><dd class="mt-1"><?= e($donor['country'] ?: 'Not given') ?></dd></div>
            <div><dt class="adm-label">Supporters list</dt><dd class="mt-1"><?= $donor['show_publicly'] ? 'Agreed to be named' : 'Private: not named anywhere' ?></dd></div>
            <div><dt class="adm-label">Agreed to the privacy policy</dt><dd class="mt-1"><?= e($when((string) $donor['consented_at'])) ?></dd></div>
        </dl>
    </section>

    <section class="adm-card overflow-hidden">
        <h2 class="adm-subtitle px-5 pt-5 sm:px-6">Gifts</h2>
        <?php if ($donations === []): ?>
            <p class="px-5 pb-5 pt-3 text-sm text-ink/60 sm:px-6">No gifts yet.</p>
        <?php else: ?>
            <div class="adm-table mt-3 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr><th scope="col">Amount</th><th scope="col">For</th><th scope="col">Status</th><th scope="col">Made</th><th scope="col" class="w-px"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <?php foreach ($donations as $gift): ?>
                            <?php $badge = DonationController::badge((string) $gift['status']) ?>
                            <tr>
                                <td data-label="Amount" class="font-semibold text-ink"><?= e(money((int) $gift['amount'], (string) $gift['currency'])) ?></td>
                                <td data-label="For" class="text-ink/75"><?= e($gift['program_title'] ?? 'Wherever it is needed most') ?></td>
                                <td data-label="Status"><span class="adm-badge <?= e($tones[$badge['tone']] ?? $tones['grey']) ?>"><?= e($badge['badge']) ?></span></td>
                                <td data-label="Made" class="text-ink/75"><?= e($when((string) $gift['created_at'])) ?></td>
                                <td class="text-right"><a href="<?= e(url($admin . '/donations/' . $gift['id'])) ?>" class="adm-btn adm-btn-ghost min-h-8 px-3 text-xs">Open</a></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
</div>
