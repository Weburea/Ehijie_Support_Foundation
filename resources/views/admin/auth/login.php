<?php
/** @var Core\View $this */
$this->extend('layouts/admin', ['title' => $title, 'guest' => true]);
?>
<h1 class="heading-section">Sign in</h1>
<p class="mt-2 text-ink/75">For the foundation’s team. After your password, we email you a 6-digit code to finish signing in.</p>
<div class="mt-8"><?= $this->partial('admin/partials/status') ?></div>
<form method="post" action="<?= e(url(config('app.admin_path') . '/login')) ?>" class="grid gap-5" novalidate>
    <?= csrf_field() ?>
    <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'autocomplete' => 'username']) ?>
    <?= $this->partial('partials/field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
    <div><button type="submit" class="btn btn-primary w-full sm:w-auto">Continue <?= icon('arrow-right', 'size-5') ?></button></div>
</form>
<p class="mt-8 text-sm text-ink/70">Forgotten your password? Ask an Owner to make you a new one.</p>
