<?php
/**
 * Newsletter sign-up band. After sending, the visitor returns to this section.
 *
 * @var string $from Path of the page the form is on, such as "/".
 */
use App\Services\FormGuard;
use Core\Session;

$status = Session::get('newsletter_status');
$emailError = error('email');
$consentError = error('consent');
?>
<section id="newsletter" class="bg-ink on-dark" aria-labelledby="newsletter-heading" tabindex="-1">
    <div class="container-site grid gap-8 py-14 lg:grid-cols-12 lg:items-center lg:py-20">
        <div class="lg:col-span-5">
            <h2 id="newsletter-heading" class="heading-title text-3xl">Hear about the next outreach</h2>
            <p class="mt-3 text-cream/85">News and event dates by email. We confirm your address first, and you can leave at any time.</p>
        </div>
        <div class="lg:col-span-7">
            <?php if (is_string($status) && $status !== ''): ?>
                <div class="flex gap-4 rounded-card bg-forest p-5" role="status">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-leaf text-ink" aria-hidden="true">✓</span>
                    <p class="text-lg"><?= e($status) ?></p>
                </div>
            <?php else: ?>
                <form method="post" action="<?= e(url('/newsletter')) ?>" class="grid gap-3 sm:grid-cols-[1fr_auto]" novalidate>
                    <?= csrf_field() ?>
                    <?= FormGuard::fields() ?>
                    <input type="hidden" name="from" value="<?= e($from) ?>">
                    <div>
                        <label for="newsletter-email" class="sr-only">Email address</label>
                        <input id="newsletter-email" name="email" type="email" autocomplete="email" required placeholder="Your email address" value="<?= e(old('email')) ?>"
                               class="field border-cream/30 bg-cream text-ink" <?= $emailError !== '' ? 'aria-invalid="true" aria-describedby="newsletter-email-error"' : '' ?>>
                    </div>
                    <button type="submit" class="btn btn-amber">Sign me up</button>
                    <?php if ($emailError !== ''): ?>
                        <p id="newsletter-email-error" class="font-semibold text-amber sm:col-span-2"><?= e($emailError) ?></p>
                    <?php endif ?>
                    <label class="flex items-start gap-3 text-sm text-cream/85 sm:col-span-2">
                        <input type="checkbox" name="consent" value="1" required class="mt-0.5 size-5 shrink-0 accent-amber" <?= old('consent') !== '' ? 'checked' : '' ?> <?= $consentError !== '' ? 'aria-invalid="true" aria-describedby="newsletter-consent-error"' : '' ?>>
                        <span>I agree to receive emails from the foundation. <a href="<?= e(url('/privacy')) ?>" class="underline">Privacy Policy</a></span>
                    </label>
                    <?php if ($consentError !== ''): ?>
                        <p id="newsletter-consent-error" class="font-semibold text-amber sm:col-span-2"><?= e($consentError) ?></p>
                    <?php endif ?>
                </form>
            <?php endif ?>
        </div>
    </div>
</section>
