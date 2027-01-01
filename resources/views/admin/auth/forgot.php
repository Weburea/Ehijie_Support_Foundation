<?php
/** @var Core\View $this */
$this->extend('layouts/admin', ['title' => $title, 'guest' => true]);
$admin = config('app.admin_path');
?>
<span class="flex size-12 items-center justify-center rounded-xl bg-love/10 text-love"><?= icon('key', 'size-6') ?></span>
<h1 class="mt-5 font-display text-[1.75rem] font-bold leading-tight [font-stretch:110%]">Forgot your password?</h1>
<p class="mt-1.5 text-sm text-ink/60">Enter the email you sign in with. We will send you a link to choose a new password.</p>
<div class="mt-7"><?= $this->partial('admin/partials/status') ?></div>
<form method="post" action="<?= e(url($admin . '/forgot-password')) ?>" class="grid gap-4" novalidate>
    <?= csrf_field() ?>
    <div>
        <label for="f-email" class="adm-label">Email address</label>
        <div class="relative mt-1.5">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-ink/40"><?= icon('mail', 'size-[1.125rem]') ?></span>
            <input id="f-email" name="email" type="email" autocomplete="username" required value="<?= e(old('email')) ?>" placeholder="you@example.org"
                   class="adm-input min-h-12 pl-11" <?= error('email') !== '' ? 'aria-invalid="true" aria-describedby="f-email-error"' : '' ?>>
        </div>
        <?php if (error('email') !== ''): ?><p id="f-email-error" class="adm-error"><?= e(error('email')) ?></p><?php endif ?>
    </div>
    <button type="submit" class="adm-btn adm-btn-primary min-h-12 w-full text-[0.9375rem]">Send the reset link</button>
</form>
<a href="<?= e(url($admin . '/login')) ?>" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-ink/60 hover:text-ink"><?= icon('arrow-left', 'size-4') ?> Back to sign in</a>
