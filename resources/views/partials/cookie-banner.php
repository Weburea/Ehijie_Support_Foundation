<?php
/**
 * Shown until the visitor makes a cookie choice. Accept all, Reject all and
 * Choose carry equal weight. Without JavaScript, Choose opens the choices on
 * the Cookie Policy page; with it, they open here.
 *
 * @var string $back The current address, to return to after choosing.
 */
$button = 'btn h-full min-h-11 w-full whitespace-nowrap border-2 border-ink bg-ink px-2 text-[0.8125rem] text-cream hover:bg-ink/85 sm:px-3 sm:text-base';
?>
<section x-data="cookieBanner" aria-labelledby="cookie-banner-title" class="fixed inset-x-0 bottom-0 z-50 p-3 sm:p-5 print:hidden">
    <div class="mx-auto max-h-[85vh] max-w-3xl overflow-y-auto rounded-card bg-cream shadow-[0_20px_60px_rgb(26_20_18/0.35)] ring-1 ring-ink/10">
        <div class="pattern-strip h-2.5" aria-hidden="true"></div>
        <div class="p-5 sm:p-7">
            <h2 id="cookie-banner-title" class="font-display text-lg font-bold [font-stretch:110%] sm:text-xl">Cookies on this website</h2>
            <p class="mt-2 text-sm leading-relaxed text-ink/80 sm:text-base">
                We use necessary cookies to keep the website working and secure. With your permission, we would also use
                analytics cookies to learn how the website is used, and marketing cookies for YouTube videos and social media.
                Read our <a href="<?= e(url('/cookies')) ?>" class="font-semibold text-love underline underline-offset-2">Cookie Policy</a>.
            </p>

            <div class="mt-5 grid grid-cols-3 gap-2 sm:gap-3">
                <form method="post" action="<?= e(url('/cookies/consent')) ?>" class="h-full">
                    <?= csrf_field() ?>
                    <input type="hidden" name="choice" value="all">
                    <input type="hidden" name="back" value="<?= e($back) ?>">
                    <button type="submit" class="<?= e($button) ?>">Accept all</button>
                </form>
                <form method="post" action="<?= e(url('/cookies/consent')) ?>" class="h-full">
                    <?= csrf_field() ?>
                    <input type="hidden" name="choice" value="none">
                    <input type="hidden" name="back" value="<?= e($back) ?>">
                    <button type="submit" class="<?= e($button) ?>">Reject all</button>
                </form>
                <a href="<?= e(url('/cookies#choices')) ?>" class="<?= e($button) ?>" x-bind="chooser" aria-controls="cookie-banner-choices">Choose</a>
            </div>

            <div id="cookie-banner-choices" class="mt-5" hidden x-bind="panel">
                <?= $this->partial('partials/cookie-options', ['choice' => null, 'back' => $back, 'idPrefix' => 'banner-cookie']) ?>
            </div>
        </div>
    </div>
</section>
