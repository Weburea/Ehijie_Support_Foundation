<?php
/** @var Core\View $this */
$this->extend('layouts/admin', ['title' => $title, 'guest' => true]);
$admin = config('app.admin_path');
$emailError = error('email');
?>
<span class="inline-flex items-center gap-1.5 rounded-full bg-love/[0.07] px-3 py-1 text-xs font-bold uppercase tracking-wider text-love"><?= icon('lock', 'size-3.5') ?> Website admin</span>
<h1 class="mt-4 font-display text-[1.75rem] font-bold leading-tight [font-stretch:110%]">Welcome back</h1>
<p class="mt-1.5 text-[0.9375rem] text-ink/60">Sign in to manage the foundation’s website.</p>

<div class="mt-6"><?= $this->partial('admin/partials/status') ?></div>

<form method="post" action="<?= e(url($admin . '/login')) ?>" class="mt-1 grid gap-5" novalidate>
    <?= csrf_field() ?>
    <div>
        <label for="f-email" class="adm-label">Email address</label>
        <div class="relative mt-1.5">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-ink/40"><?= icon('mail', 'size-[1.125rem]') ?></span>
            <input id="f-email" name="email" type="email" autocomplete="username" required value="<?= e(old('email')) ?>" placeholder="you@example.org"
                   class="adm-input min-h-12 pl-11" <?= $emailError !== '' ? 'aria-invalid="true"' : '' ?>>
        </div>
        <?php // The message itself is in the box above the form. ?>
    </div>

    <div>
        <div class="flex items-center justify-between gap-3">
            <label for="f-password" class="adm-label">Password</label>
            <a href="<?= e(url($admin . '/forgot-password')) ?>" class="text-xs font-semibold text-love hover:underline">Forgot password?</a>
        </div>
        <div class="relative mt-1.5" x-data="passwordToggle">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-ink/40"><?= icon('key', 'size-[1.125rem]') ?></span>
            <input id="f-password" name="password" type="password" autocomplete="current-password" required x-ref="input" class="adm-input min-h-12 pl-11 pr-12">
            <?php // Hidden until JavaScript runs; without it the box works as usual. ?>
            <button type="button" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-[0.6rem] text-ink/45 hover:text-ink" @click="toggle" aria-label="Show password" :aria-label="label" :aria-pressed="pressed" x-cloak>
                <span x-show="hidden" class="flex"><?= icon('eye', 'size-5') ?></span>
                <span x-show="shown" class="flex"><?= icon('eye-off', 'size-5') ?></span>
            </button>
        </div>
    </div>

    <button type="submit" class="adm-btn adm-btn-primary mt-1 min-h-12 w-full text-[0.9375rem]">Sign in <?= icon('arrow-right', 'size-4') ?></button>
</form>

<div class="mt-6 flex items-start gap-3 rounded-xl bg-cream/80 p-3.5 text-sm text-ink/70 ring-1 ring-ink/[0.06]">
    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-white text-forest ring-1 ring-ink/10"><?= icon('mail-open', 'size-4') ?></span>
    <p><strong class="font-semibold text-ink">Two-step sign-in.</strong> After your password, we email you a 6-digit code to finish signing in.</p>
</div>
