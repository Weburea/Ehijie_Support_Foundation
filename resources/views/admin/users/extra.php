<?php
/** @var array<string, mixed> $user */
$base = url(config('app.admin_path') . '/users/' . $user['id']);
?>
<div class="space-y-4">
    <div class="rounded-card bg-paper p-6 shadow-[0_0_0_1px_rgb(26_20_18/0.08)]">
        <h2 class="heading-title text-xl">Two-step sign-in</h2>
        <p class="mt-2 text-ink/75"><?= $user['two_factor_confirmed_at'] !== null ? 'On since ' . e(date('j M Y', strtotime((string) $user['two_factor_confirmed_at']) ?: time())) . '.' : 'Not set up yet. They will set it up when they first sign in.' ?></p>
        <?php if ($user['two_factor_confirmed_at'] !== null): ?>
            <form method="post" action="<?= e($base . '/reset-two-factor') ?>" class="mt-4">
                <?= csrf_field() ?>
                <button type="submit" class="btn min-h-11 bg-ink/5 px-5 hover:bg-ink/10">Reset, if they lost their phone</button>
            </form>
        <?php endif ?>
    </div>
    <div class="rounded-card bg-paper p-6 shadow-[0_0_0_1px_rgb(26_20_18/0.08)]">
        <h2 class="heading-title text-xl">Password</h2>
        <p class="mt-2 text-ink/75">Make a new temporary password if they have forgotten theirs.</p>
        <form method="post" action="<?= e($base . '/reset-password') ?>" class="mt-4">
            <?= csrf_field() ?>
            <button type="submit" class="btn min-h-11 bg-ink/5 px-5 hover:bg-ink/10">Make a temporary password</button>
        </form>
    </div>
</div>
