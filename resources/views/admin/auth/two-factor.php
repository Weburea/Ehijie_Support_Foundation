<?php
/** @var Core\View $this */
/** @var array<string, mixed> $user */
$this->extend('layouts/admin', ['title' => $title, 'guest' => true]);
?>
<h1 class="heading-section">Enter your code</h1>
<p class="mt-2 text-ink/75">Open your authenticator app and enter the 6-digit code for <strong><?= e($user['email']) ?></strong>.</p>
<div class="mt-8"><?= $this->partial('admin/partials/status') ?></div>
<form method="post" action="<?= e(url(config('app.admin_path') . '/two-factor')) ?>" class="grid gap-5" novalidate>
    <?= csrf_field() ?>
    <div>
        <label for="f-code" class="font-semibold">6-digit code</label>
        <input id="f-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required autofocus
               class="field mt-2 max-w-xs text-center font-mono text-2xl tracking-[0.4em]" <?= error('code') !== '' ? 'aria-invalid="true" aria-describedby="f-code-error"' : '' ?>>
        <?php if (error('code') !== ''): ?><p id="f-code-error" class="mt-2 font-semibold text-love"><?= e(error('code')) ?></p><?php endif ?>
    </div>
    <div><button type="submit" class="btn btn-primary">Sign in</button></div>
</form>
<p class="mt-8 text-sm"><a href="<?= e(url(config('app.admin_path') . '/login')) ?>" class="underline">Use a different account</a></p>
