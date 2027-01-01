<?php
/** @var Core\View $this */
/** @var array<string, mixed> $user */
$this->extend('layouts/admin', ['title' => $title, 'guest' => true]);
$admin = config('app.admin_path');
?>
<span class="flex size-12 items-center justify-center rounded-xl bg-love/10 text-love"><?= icon('mail-open', 'size-6') ?></span>
<h1 class="mt-5 font-display text-[1.75rem] font-bold leading-tight [font-stretch:110%]">Check your email</h1>
<p class="mt-1.5 text-sm text-ink/60">We sent a 6-digit code to <strong class="text-ink"><?= e($user['email']) ?></strong>. It works for 10 minutes.</p>
<div class="mt-7"><?= $this->partial('admin/partials/status') ?></div>
<form method="post" action="<?= e(url($admin . '/two-factor')) ?>" class="grid gap-4" novalidate>
    <?= csrf_field() ?>
    <div>
        <label for="f-code" class="adm-label">6-digit code</label>
        <input id="f-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required autofocus
               class="adm-input mt-1.5 min-h-14 text-center font-mono text-2xl font-bold tracking-[0.5em]" <?= error('code') !== '' ? 'aria-invalid="true" aria-describedby="f-code-error"' : '' ?>>
        <?php if (error('code') !== ''): ?><p id="f-code-error" class="adm-error"><?= e(error('code')) ?></p><?php endif ?>
    </div>
    <button type="submit" class="adm-btn adm-btn-primary min-h-12 w-full text-[0.9375rem]">Sign in</button>
</form>
<div class="mt-6 flex items-center justify-between gap-4 text-sm">
    <form method="post" action="<?= e(url($admin . '/two-factor/resend')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="font-semibold text-love hover:underline">Send a new code</button>
    </form>
    <a href="<?= e(url($admin . '/login')) ?>" class="text-ink/60 hover:text-ink">Use another account</a>
</div>
<p class="mt-6 text-xs text-ink/50">No email? Check your spam folder. Codes come from <?= e((string) config('mail.from.address')) ?>.</p>
