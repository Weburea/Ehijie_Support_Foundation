<?php
/** @var Core\View $this */
$this->extend('layouts/admin', ['title' => $title, 'guest' => true]);
$admin = config('app.admin_path');
?>
<span class="flex size-12 items-center justify-center rounded-xl bg-love/10 text-love"><?= icon('key', 'size-6') ?></span>
<h1 class="mt-5 font-display text-2xl font-bold [font-stretch:108%]">Forgot your password?</h1>
<p class="mt-1.5 text-sm text-ink/60">Enter the email you sign in with. We will send you a link to choose a new password.</p>
<div class="mt-7"><?= $this->partial('admin/partials/status') ?></div>
<form method="post" action="<?= e(url($admin . '/forgot-password')) ?>" class="grid gap-4" novalidate>
    <?= csrf_field() ?>
    <?= $this->partial('admin/partials/field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'autocomplete' => 'username']) ?>
    <button type="submit" class="adm-btn adm-btn-primary min-h-11 w-full">Send the reset link</button>
</form>
<a href="<?= e(url($admin . '/login')) ?>" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-ink/60 hover:text-ink"><?= icon('arrow-left', 'size-4') ?> Back to sign in</a>
