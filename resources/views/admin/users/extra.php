<?php
/** @var array<string, mixed> $user */
$base = url(config('app.admin_path') . '/users/' . $user['id']);
?>
<div class="grid gap-4 lg:grid-cols-[16rem_1fr] lg:gap-8">
    <div class="pt-1">
        <h2 class="adm-subtitle">Password</h2>
        <p class="mt-1 text-sm text-ink/60">For someone who cannot use “Forgot password”.</p>
    </div>
    <div class="adm-card flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
        <div class="flex items-start gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-cream text-ink/60"><?= icon('key', 'size-5') ?></span>
            <div>
                <p class="text-sm font-semibold">Make a temporary password</p>
                <p class="text-sm text-ink/60">It is shown to you once. Share it with them privately.</p>
            </div>
        </div>
        <form method="post" action="<?= e($base . '/reset-password') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="adm-btn adm-btn-ghost">Make password</button>
        </form>
    </div>
</div>
