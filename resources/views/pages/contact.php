<?php
/** @var Core\View $this */
/** @var array<string, string> $subjects */

use App\Services\FormGuard;
use App\Services\Settings;
use App\Services\Turnstile;

$this->extend('layouts/app', ['title' => $title, 'description' => $description]);

$phone = setting('phone');
$whatsapp = Settings::digits('whatsapp');
$email = setting('contact_email');
$address = setting('address');
$social = Settings::socialLinks();
$socialNames = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'x' => 'X'];
?>
<?= $this->partial('partials/page-header', [
    'title' => 'Contact us',
    'eyebrow' => 'We would love to hear from you',
    'intro' => 'Send a message, call or WhatsApp the team. To volunteer, partner or give, use the Get involved form.',
]) ?>

<section class="container-site section-space grid gap-12 lg:grid-cols-12 lg:gap-16">
    <div id="send-message" class="lg:col-span-7" tabindex="-1">
        <h2 class="heading-section">Send a message</h2>
        <div class="mt-6"><?= $this->partial('partials/form-status') ?></div>

        <form method="post" action="<?= e(url('/contact')) ?>" class="mt-6 grid gap-6" novalidate>
            <?= csrf_field() ?>
            <?= FormGuard::fields() ?>
            <div class="grid gap-6 sm:grid-cols-2">
                <?= $this->partial('partials/field', ['name' => 'name', 'label' => 'Your name', 'required' => true, 'autocomplete' => 'name']) ?>
                <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
            </div>
            <div class="grid gap-6 sm:grid-cols-2">
                <?= $this->partial('partials/field', ['name' => 'phone', 'label' => 'Phone or WhatsApp', 'type' => 'tel', 'autocomplete' => 'tel', 'placeholder' => '+234']) ?>
                <?= $this->partial('partials/field', ['name' => 'subject', 'label' => 'What is it about?', 'type' => 'select', 'options' => $subjects, 'required' => true]) ?>
            </div>
            <?= $this->partial('partials/field', ['name' => 'message', 'label' => 'Your message', 'type' => 'textarea', 'required' => true]) ?>

            <div>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="consent" value="1" class="mt-1 size-5 shrink-0 accent-love" <?= old('consent') !== '' ? 'checked' : '' ?> <?= error('consent') !== '' ? 'aria-invalid="true" aria-describedby="f-consent-error"' : '' ?> id="f-consent">
                    <span>I agree that the foundation may store my details to reply to me, as described in the <a href="<?= e(url('/privacy')) ?>" class="text-love underline">Privacy Policy</a>.</span>
                </label>
                <?php if (error('consent') !== ''): ?><p id="f-consent-error" class="mt-2 font-semibold text-love"><?= e(error('consent')) ?></p><?php endif ?>
            </div>
            <div>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="newsletter" value="1" id="f-newsletter" class="mt-1 size-5 shrink-0 accent-love" <?= old('newsletter') !== '' ? 'checked' : '' ?>>
                    <span>Also send me news and the dates of upcoming outreaches by email. <span class="text-ink/70">Optional. We email you a link to confirm, and you can leave at any time.</span></span>
                </label>
            </div>
            <?= Turnstile::widget() ?>
            <?php if (error('turnstile') !== ''): ?><p class="font-semibold text-love"><?= e(error('turnstile')) ?></p><?php endif ?>
            <div>
                <button type="submit" class="btn btn-primary">Send message <?= icon('arrow-right', 'size-5') ?></button>
            </div>
        </form>
    </div>

    <aside class="lg:col-span-5">
        <div class="rounded-card bg-forest p-6 on-dark sm:p-8 lg:sticky lg:top-28">
            <h2 class="heading-title">Other ways to reach us</h2>
            <ul class="mt-6 space-y-5">
                <?php if ($whatsapp !== ''): ?>
                    <li>
                        <a href="https://wa.me/<?= e($whatsapp) ?>" rel="noopener" class="btn btn-amber w-full sm:w-auto"><?= icon('whatsapp', 'size-5') ?> Chat on WhatsApp</a>
                    </li>
                <?php endif ?>
                <?php if ($phone !== ''): ?>
                    <li class="flex gap-4"><?= icon('phone', 'mt-1 size-6 shrink-0 text-amber') ?>
                        <div><p class="eyebrow text-leaf">Call</p><a href="tel:+<?= e(Settings::digits('phone')) ?>" class="mt-1 block text-lg hover:underline"><?= e($phone) ?></a></div>
                    </li>
                <?php endif ?>
                <?php if ($email !== ''): ?>
                    <li class="flex gap-4"><?= icon('mail', 'mt-1 size-6 shrink-0 text-amber') ?>
                        <div class="min-w-0"><p class="eyebrow text-leaf">Email</p><a href="mailto:<?= e($email) ?>" class="mt-1 block break-all text-lg hover:underline"><?= e($email) ?></a></div>
                    </li>
                <?php endif ?>
                <?php if ($address !== ''): ?>
                    <li class="flex gap-4"><?= icon('map-pin', 'mt-1 size-6 shrink-0 text-amber') ?>
                        <div>
                            <p class="eyebrow text-leaf">Office</p>
                            <p class="mt-1 text-lg"><?= e($address) ?></p>
                            <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($address)) ?>" rel="noopener" class="link-arrow min-h-0 text-amber">Open in Google Maps <?= icon('arrow-right', 'size-5') ?></a>
                        </div>
                    </li>
                <?php endif ?>
            </ul>
            <?php if ($social !== []): ?>
                <div class="mt-8 border-t border-cream/20 pt-6">
                    <p class="eyebrow text-leaf">Follow us</p>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        <?php foreach ($social as $network => $link): ?>
                            <li><a href="<?= e($link) ?>" rel="noopener" class="btn min-h-11 bg-cream/10 px-4 hover:bg-cream/20"><?= icon($network, 'size-5') ?> <?= e($socialNames[$network] ?? $network) ?></a></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endif ?>
        </div>
    </aside>
</section>

<section class="pattern-cloths">
    <div class="container-site section-space">
        <div class="max-w-lg rounded-card bg-cream p-6 shadow-2xl sm:p-8">
            <h2 class="heading-title">Want to help?</h2>
            <p class="mt-3">Volunteer, partner with the foundation, or give food and school materials.</p>
            <a href="<?= e(url('/get-involved')) ?>" class="btn btn-primary mt-6">Get involved</a>
        </div>
    </div>
</section>
