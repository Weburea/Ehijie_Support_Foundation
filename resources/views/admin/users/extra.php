<?php
/** @var array<string, mixed> $user */
$base = url(config('app.admin_path') . '/users/' . $user['id']);
?>
<div class="space-y-4">
    <div class="rounded-card bg-paper p-6 shadow-[0_0_0_1px_rgb(26_20_18/0.08)]">
        <h2 class="heading-title text-xl">Password</h2>
        <p class="mt-2 text-ink/75">Make a new temporary password if they have forgotten theirs.</p>
        <form method="post" action="<?= e($base . '/reset-password') ?>" class="mt-4">
            <?= csrf_field() ?>
            <button type="submit" class="btn min-h-11 bg-ink/5 px-5 hover:bg-ink/10">Make a temporary password</button>
        </form>
    </div>
</div>
