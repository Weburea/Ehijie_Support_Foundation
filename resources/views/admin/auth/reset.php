<?php
/** @var Core\View $this */
/** @var string $token */
/** @var array<string, mixed> $user */
$this->extend('layouts/admin', ['title' => $title, 'guest' => true]);
?>
<span class="flex size-12 items-center justify-center rounded-xl bg-love/10 text-love"><?= icon('lock', 'size-6') ?></span>
<h1 class="mt-5 font-display text-[1.75rem] font-bold leading-tight [font-stretch:110%]">Choose a new password</h1>
<p class="mt-1.5 text-sm text-ink/60">For <strong class="text-ink"><?= e($user['email']) ?></strong>.</p>
<div class="mt-7"><?= $this->partial('admin/partials/status') ?></div>
<form method="post" action="<?= e(url(config('app.admin_path') . '/reset-password/' . $token)) ?>" class="grid gap-4" novalidate>
    <?= csrf_field() ?>
    <?= $this->partial('admin/partials/field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'hint' => 'At least 10 characters. A short sentence is easy to remember and hard to guess.']) ?>
    <?= $this->partial('admin/partials/field', ['name' => 'password_confirmation', 'label' => 'New password again', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
    <button type="submit" class="adm-btn adm-btn-primary min-h-12 w-full text-[0.9375rem]">Save new password</button>
</form>
