<?php
/** @var Core\View $this */
/** @var string $initialType */
/** @var array<string, string> $causes */
/** @var array<string, mixed>|null $image */

use App\Requests\GetInvolvedRequest as Form;
use App\Services\FormGuard;
use App\Services\Turnstile;

$this->extend('layouts/app', ['title' => $title, 'description' => $description]);

$type = old('type', $initialType);
$routes = [
    'volunteer' => ['Volunteer', 'Give your time and skills at outreaches, in training or behind the scenes.', 'bg-love'],
    'partner' => ['Partner with us', 'Sponsor a programme, support digital training or bring your organisation’s expertise.', 'bg-forest'],
    'give' => ['Give', 'Give food, school materials, clothing and other support for widows, children and families.', 'bg-ink'],
];
?>
<?= $this->partial('partials/page-header', [
    'title' => 'Get involved',
    'eyebrow' => 'Become part of the change',
    'intro' => 'Love must be seen in action. There are three ways to help, and every offer makes a difference.',
]) ?>

<?php // Three routes ?>
<section class="container-site pt-12 sm:pt-16" aria-label="Ways to help">
    <ul class="grid gap-4 md:grid-cols-3">
        <?php foreach ($routes as $key => [$label, $text, $bg]): ?>
            <li>
                <a href="<?= e(url('/get-involved?as=' . $key)) ?>#form" class="group flex h-full flex-col rounded-card p-6 on-dark transition-transform hover:-translate-y-1 sm:p-8 <?= e($bg) ?>">
                    <span class="heading-title text-cream"><?= e($label) ?></span>
                    <span class="mt-3 text-cream/90"><?= e($text) ?></span>
                    <span class="mt-auto inline-flex items-center gap-2 pt-6 font-bold text-cream">Start here <?= icon('arrow-right', 'size-5 text-amber transition-transform group-hover:translate-x-1') ?></span>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
</section>

<section id="form" class="container-site section-space grid gap-12 lg:grid-cols-12 lg:gap-16" aria-labelledby="form-heading">
    <div class="lg:col-span-7">
        <h2 id="form-heading" class="heading-section">Tell us how you would like to help</h2>
        <div class="mt-6"><?= $this->partial('partials/form-status') ?></div>

        <form method="post" action="<?= e(url('/get-involved')) ?>" class="mt-6 grid gap-8" novalidate x-data="involveForm" data-initial="<?= e($type) ?>">
            <?= csrf_field() ?>
            <?= FormGuard::fields() ?>

            <fieldset <?= error('type') !== '' ? 'aria-invalid="true" aria-describedby="f-type-error"' : '' ?> id="f-type">
                <legend class="font-semibold">I would like to</legend>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <?php foreach (Form::TYPES as $key => $label): ?>
                        <label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-xl border-2 border-ink/15 bg-paper px-4 py-3 font-bold has-[:checked]:border-love has-[:checked]:bg-love/5">
                            <input type="radio" name="type" value="<?= e($key) ?>" x-bind="choice" class="size-5 shrink-0 accent-love" <?= $type === $key ? 'checked' : '' ?>>
                            <?= e($label) ?>
                        </label>
                    <?php endforeach ?>
                </div>
                <?php if (error('type') !== ''): ?><p id="f-type-error" class="mt-2 font-semibold text-love"><?= e(error('type')) ?></p><?php endif ?>
            </fieldset>

            <p class="rounded-xl bg-ink/5 p-4" x-show="notChosen" x-cloak>Choose an option above to see the questions for it.</p>

            <fieldset class="grid gap-6 rounded-card border border-ink/10 p-5 sm:p-6" data-section="volunteer" x-bind="section">
                <legend class="heading-title px-2 text-xl">About your volunteering</legend>
                <?= $this->partial('partials/field', ['name' => 'skills', 'label' => 'How could you help?', 'type' => 'checkboxes', 'options' => Form::SKILLS, 'required' => true, 'hint' => 'Choose all that apply.']) ?>
                <div class="grid gap-6 sm:grid-cols-2">
                    <?= $this->partial('partials/field', ['name' => 'location', 'label' => 'Where are you based?', 'required' => true, 'placeholder' => 'Town or state', 'autocomplete' => 'address-level2']) ?>
                    <?= $this->partial('partials/field', ['name' => 'availability', 'label' => 'When are you usually free?', 'type' => 'select', 'options' => Form::AVAILABILITY, 'required' => true]) ?>
                </div>
            </fieldset>

            <fieldset class="grid gap-6 rounded-card border border-ink/10 p-5 sm:p-6" data-section="partner" x-bind="section">
                <legend class="heading-title px-2 text-xl">About your partnership</legend>
                <div class="grid gap-6 sm:grid-cols-2">
                    <?= $this->partial('partials/field', ['name' => 'organisation', 'label' => 'Organisation name', 'required' => true, 'autocomplete' => 'organization']) ?>
                    <?= $this->partial('partials/field', ['name' => 'organisation_type', 'label' => 'Kind of organisation', 'type' => 'select', 'options' => Form::ORGANISATION_TYPES, 'required' => true]) ?>
                </div>
                <?= $this->partial('partials/field', ['name' => 'support', 'label' => 'Support you could offer', 'type' => 'checkboxes', 'options' => Form::SUPPORT_TYPES, 'required' => true, 'hint' => 'Choose all that apply.']) ?>
            </fieldset>

            <fieldset class="grid gap-6 rounded-card border border-ink/10 p-5 sm:p-6" data-section="give" x-bind="section">
                <legend class="heading-title px-2 text-xl">About your gift</legend>
                <?= $this->partial('partials/field', ['name' => 'cause', 'label' => 'Where should your gift go?', 'type' => 'select', 'options' => $causes, 'required' => true, 'value' => 'any']) ?>
                <?= $this->partial('partials/field', ['name' => 'gifts', 'label' => 'What would you like to give?', 'type' => 'checkboxes', 'options' => Form::GIFTS, 'required' => true, 'hint' => 'Online giving is not open yet. Choose money if you would like us to tell you when it opens.']) ?>
                <?= $this->partial('partials/field', ['name' => 'items', 'label' => 'Describe the items', 'type' => 'textarea', 'hint' => 'For example: 20 bags of rice, or exercise books for a primary class.']) ?>
            </fieldset>

            <fieldset class="grid gap-6">
                <legend class="heading-title text-xl">Your details</legend>
                <div class="grid gap-6 sm:grid-cols-2">
                    <?= $this->partial('partials/field', ['name' => 'name', 'label' => 'Your name', 'required' => true, 'autocomplete' => 'name']) ?>
                    <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
                </div>
                <?= $this->partial('partials/field', ['name' => 'phone', 'label' => 'Phone or WhatsApp', 'type' => 'tel', 'autocomplete' => 'tel', 'placeholder' => '+234']) ?>
                <?= $this->partial('partials/field', ['name' => 'message', 'label' => 'Anything else we should know?', 'type' => 'textarea']) ?>
            </fieldset>

            <div>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="consent" value="1" id="f-consent" class="mt-1 size-5 shrink-0 accent-love" <?= old('consent') !== '' ? 'checked' : '' ?> <?= error('consent') !== '' ? 'aria-invalid="true" aria-describedby="f-consent-error"' : '' ?>>
                    <span>I agree that the foundation may store my details and contact me about helping, as described in the <a href="<?= e(url('/privacy')) ?>" class="text-love underline">Privacy Policy</a>.</span>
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
                <button type="submit" class="btn btn-primary">Send my offer <?= icon('arrow-right', 'size-5') ?></button>
            </div>
        </form>
    </div>

    <aside class="lg:col-span-5">
        <div class="lg:sticky lg:top-28" data-motion="photo">
            <?php if ($image !== null): ?>
                <?= media_img($image, '(min-width: 1024px) 40vw, 100vw', 'aspect-[4/3] w-full rounded-card object-cover') ?>
            <?php endif ?>
            <div class="mt-6 rounded-card bg-paper p-6">
                <h2 class="heading-title">What happens next</h2>
                <ol class="mt-4 space-y-4">
                    <?php foreach (['We receive your offer and send you a confirmation by email.', 'A member of the team contacts you to talk it through.', 'Together we find the best way for you to help.'] as $i => $step): ?>
                        <li class="flex gap-4"><span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-amber font-bold text-ink"><?= e($i + 1) ?></span><span class="pt-1"><?= e($step) ?></span></li>
                    <?php endforeach ?>
                </ol>
            </div>
        </div>
    </aside>
</section>
