<?php
/** @var Core\View $this */
$this->extend('layouts/admin', ['title' => $title, 'guest' => true]);
$admin = config('app.admin_path');
?>
<h1 class="font-display text-2xl font-bold [font-stretch:108%]">Welcome back</h1>
<p class="mt-1.5 text-sm text-ink/60">Sign in to manage the foundation’s website.</p>
<div class="mt-7"><?= $this->partial('admin/partials/status') ?></div>
<form method="post" action="<?= e(url($admin . '/login')) ?>" class="grid gap-4" novalidate>
    <?= csrf_field() ?>
    <?= $this->partial('admin/partials/field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'autocomplete' => 'username']) ?>
    <div>
        <div class="flex items-center justify-between">
            <label for="f-password" class="adm-label">Password</label>
            <a href="<?= e(url($admin . '/forgot-password')) ?>" class="text-xs font-semibold text-love hover:underline">Forgot password?</a>
        </div>
        <input id="f-password" name="password" type="password" autocomplete="current-password" class="adm-input mt-1.5" required>
    </div>
    <button type="submit" class="adm-btn adm-btn-primary mt-2 min-h-11 w-full">Continue <?= icon('arrow-right', 'size-4') ?></button>
</form>
<p class="mt-6 flex items-center gap-2 text-xs text-ink/50"><?= icon('lock', 'size-3.5') ?> After your password, we email you a 6-digit code.</p>
