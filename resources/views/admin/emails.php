<?php
/** @var Core\View $this */
/** @var array<string, array{0: string, 1: string, 2: string, 3: array<string, mixed>}> $emails */
$this->extend('layouts/admin', ['title' => $title]);
$admin = config('app.admin_path');
?>
<?= $this->partial('admin/partials/page-head', [
    'title' => 'Email design',
    'intro' => 'Every email the website sends shares one branded design: the logo, the cloth patterns and the foundation’s colours. Open one to see it as people receive it.',
]) ?>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <?php foreach ($emails as $key => [$subject, $who]): ?>
        <a href="<?= e(url($admin . '/email-preview/' . $key)) ?>" target="_blank" rel="noopener" class="adm-card group flex items-start gap-4 p-5 transition-shadow hover:shadow-md">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-cream text-love"><?= icon('mail-open', 'size-5') ?></span>
            <span class="min-w-0 flex-1">
                <span class="block font-semibold group-hover:text-love"><?= e($subject) ?></span>
                <span class="mt-0.5 block text-sm text-ink/55">Sent to <?= e(lcfirst($who)) ?></span>
            </span>
            <?= icon('external', 'mt-1 size-4 shrink-0 text-ink/35 group-hover:text-love') ?>
        </a>
    <?php endforeach ?>
</div>

<div class="adm-card mt-6 flex items-start gap-3 p-5 text-sm text-ink/70">
    <?= icon('mail-open', 'mt-0.5 size-5 shrink-0 text-ink/40') ?>
    <p>Emails are sent from <strong class="text-ink"><?= e((string) config('mail.from.address')) ?></strong>. The logo and patterns travel inside each email, so they show even when the website is not public yet.</p>
</div>
