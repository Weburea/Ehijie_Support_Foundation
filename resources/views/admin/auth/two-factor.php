<?php
/** @var Core\View $this */
/** @var array<string, mixed> $user */
$this->extend('layouts/admin', ['title' => $title, 'guest' => true]);
$admin = config('app.admin_path');
?>
<h1 class="heading-section">Check your email</h1>
<p class="mt-2 text-ink/75">We have sent a 6-digit code to <strong><?= e($user['email']) ?></strong>. It works for 10 minutes.</p>
<div class="mt-8"><?= $this->partial('admin/partials/status') ?></div>
<form method="post" action="<?= e(url($admin . '/two-factor')) ?>" class="grid gap-5" novalidate>
    <?= csrf_field() ?>
    <div>
        <label for="f-code" class="font-semibold">6-digit code</label>
        <input id="f-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required autofocus
               class="field mt-2 max-w-xs text-center font-mono text-2xl tracking-[0.4em]" <?= error('code') !== '' ? 'aria-invalid="true" aria-describedby="f-code-error"' : '' ?>>
        <?php if (error('code') !== ''): ?><p id="f-code-error" class="mt-2 font-semibold text-love"><?= e(error('code')) ?></p><?php endif ?>
    </div>
    <div><button type="submit" class="btn btn-primary">Sign in</button></div>
</form>
<div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm">
    <form method="post" action="<?= e(url($admin . '/two-factor/resend')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="font-semibold text-love underline">Send a new code</button>
    </form>
    <a href="<?= e(url($admin . '/login')) ?>" class="underline">Use a different account</a>
</div>
<p class="mt-4 text-sm text-ink/70">No email? Check your spam folder. The code comes from <?= e((string) config('mail.from.address')) ?>.</p>
