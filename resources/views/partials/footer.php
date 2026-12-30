<?php
/** @var Core\View $this */
use App\Services\Settings;

$social = Settings::socialLinks();
$socialNames = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'x' => 'X'];
$phone = setting('phone');
$whatsapp = Settings::digits('whatsapp');
$email = setting('contact_email');
$address = setting('address');
$registration = setting('registration_number');
?>
<footer class="bg-ink on-dark">
    <div class="pattern-strip"></div>
    <div class="container-site grid gap-12 py-16 sm:grid-cols-2 lg:grid-cols-12 lg:py-20">
        <div class="lg:col-span-4">
            <p class="font-display text-2xl font-bold leading-tight [font-stretch:118%]">Ehijie Ebhodaghe<br>Love Support Foundation</p>
            <p class="mt-4 text-lg text-amber"><?= e(config('seo.slogan')) ?></p>
            <?php if ($registration !== ''): ?>
                <p class="mt-4 text-sm text-cream/80">Registration number <?= e($registration) ?></p>
            <?php endif ?>
            <?php if ($social !== []): ?>
                <ul class="mt-6 flex flex-wrap gap-2" aria-label="Social media">
                    <?php foreach ($social as $network => $link): ?>
                        <li>
                            <a href="<?= e($link) ?>" rel="noopener" class="inline-flex size-11 items-center justify-center rounded-full bg-cream/10 hover:bg-cream/20">
                                <?= icon($network, 'size-5', $socialNames[$network] ?? $network) ?>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </div>

        <nav aria-label="Explore" class="lg:col-span-2">
            <h2 class="eyebrow text-amber">Explore</h2>
            <ul class="mt-4 space-y-1">
                <?php foreach ([['About', '/about'], ['Services', '/services'], ['Programs', '/programs'], ['Events', '/events'], ['Gallery', '/gallery'], ['News', '/news']] as [$label, $path]): ?>
                    <li><a href="<?= e(url($path)) ?>" class="inline-flex min-h-11 items-center hover:text-amber hover:underline"><?= e($label) ?></a></li>
                <?php endforeach ?>
            </ul>
        </nav>

        <nav aria-label="Take part" class="lg:col-span-2">
            <h2 class="eyebrow text-amber">Take part</h2>
            <ul class="mt-4 space-y-1">
                <li><a href="<?= e(url('/get-involved')) ?>" class="inline-flex min-h-11 items-center hover:text-amber hover:underline">Volunteer</a></li>
                <li><a href="<?= e(url('/get-involved')) ?>" class="inline-flex min-h-11 items-center hover:text-amber hover:underline">Partner with us</a></li>
                <li><a href="<?= e(url('/get-involved')) ?>" class="inline-flex min-h-11 items-center hover:text-amber hover:underline">Give food or school items</a></li>
                <li><a href="<?= e(url('/contact')) ?>" class="inline-flex min-h-11 items-center hover:text-amber hover:underline">Contact</a></li>
            </ul>
        </nav>

        <div class="sm:col-span-2 lg:col-span-4">
            <h2 class="eyebrow text-amber">Contact</h2>
            <ul class="mt-4 space-y-3">
                <?php if ($phone !== ''): ?>
                    <li class="flex gap-3"><?= icon('phone', 'mt-1 size-5 shrink-0 text-amber') ?><a href="tel:+<?= e(Settings::digits('phone')) ?>" class="hover:underline"><?= e($phone) ?></a></li>
                <?php endif ?>
                <?php if ($whatsapp !== ''): ?>
                    <li class="flex gap-3"><?= icon('whatsapp', 'mt-1 size-5 shrink-0 text-amber') ?><a href="https://wa.me/<?= e($whatsapp) ?>" rel="noopener" class="hover:underline">WhatsApp <?= e(setting('whatsapp')) ?></a></li>
                <?php endif ?>
                <?php if ($email !== ''): ?>
                    <li class="flex gap-3"><?= icon('mail', 'mt-1 size-5 shrink-0 text-amber') ?><a href="mailto:<?= e($email) ?>" class="break-all hover:underline"><?= e($email) ?></a></li>
                <?php endif ?>
                <?php if ($address !== ''): ?>
                    <li class="flex gap-3"><?= icon('map-pin', 'mt-1 size-5 shrink-0 text-amber') ?><span><?= e($address) ?></span></li>
                <?php endif ?>
            </ul>
        </div>
    </div>

    <div class="border-t border-cream/15">
        <div class="container-site flex flex-col gap-4 py-6 text-sm text-cream/80 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; <?= e(date('Y')) ?> Ehijie Ebhodaghe Love Support Foundation</p>
            <ul class="flex flex-wrap gap-x-5">
                <li><a href="<?= e(url('/privacy')) ?>" class="inline-flex min-h-11 items-center hover:underline">Privacy</a></li>
                <li><a href="<?= e(url('/terms')) ?>" class="inline-flex min-h-11 items-center hover:underline">Terms</a></li>
                <li><a href="<?= e(url('/cookies')) ?>" class="inline-flex min-h-11 items-center hover:underline">Cookies</a></li>
                <li><a href="<?= e(url('/cookies#choices')) ?>" class="inline-flex min-h-11 items-center hover:underline">Cookie settings</a></li>
            </ul>
        </div>
    </div>
</footer>
