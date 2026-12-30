<?php
/** @var Core\View $this */
/** @var array<string, mixed> $user */
/** @var string $secret */
/** @var string $uri */
$this->extend('layouts/admin', ['title' => $title, 'guest' => true]);
?>
<h1 class="heading-section">Set up two-step sign-in</h1>
<p class="mt-2 text-ink/75">This keeps the website safe even if someone learns your password. It takes about a minute.</p>
<div class="mt-8"><?= $this->partial('admin/partials/status') ?></div>

<ol class="space-y-6">
    <li class="flex gap-4">
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-amber font-bold">1</span>
        <p class="pt-1">Install an authenticator app on your phone, such as <strong>Google Authenticator</strong> or <strong>Microsoft Authenticator</strong>.</p>
    </li>
    <li class="flex gap-4">
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-amber font-bold">2</span>
        <div class="min-w-0 pt-1">
            <p>On this phone, tap the button to add the account. On a computer, choose “Enter a setup key” in the app and type this key:</p>
            <a href="<?= e($uri) ?>" class="btn btn-ember mt-3 sm:hidden">Add to my authenticator app</a>
            <p class="mt-3 select-all break-all rounded-xl bg-ink px-4 py-3 font-mono text-lg font-bold tracking-wider text-cream"><?= e(trim(chunk_split($secret, 4, ' '))) ?></p>
            <p class="mt-2 text-sm text-ink/70">Account: <?= e($user['email']) ?> · Time-based</p>
        </div>
    </li>
    <li class="flex gap-4">
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-amber font-bold">3</span>
        <form method="post" action="<?= e(url(config('app.admin_path') . '/two-factor/setup')) ?>" class="grid flex-1 gap-4 pt-1" novalidate>
            <?= csrf_field() ?>
            <div>
                <label for="f-code" class="font-semibold">Enter the 6-digit code the app shows</label>
                <input id="f-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required
                       class="field mt-2 max-w-xs text-center font-mono text-2xl tracking-[0.4em]" <?= error('code') !== '' ? 'aria-invalid="true" aria-describedby="f-code-error"' : '' ?>>
                <?php if (error('code') !== ''): ?><p id="f-code-error" class="mt-2 font-semibold text-love"><?= e(error('code')) ?></p><?php endif ?>
            </div>
            <div><button type="submit" class="btn btn-primary">Turn on and sign in</button></div>
        </form>
    </li>
</ol>
