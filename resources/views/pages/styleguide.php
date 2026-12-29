<?php
/** @var Core\View $this */
$this->extend('layouts/app', ['title' => 'Styleguide', 'noindex' => true]);

$colours = [
    ['Love red', 'bg-love', '#B3261E', 'Main buttons, key headings, links', 'text-cream'],
    ['Ember orange', 'bg-ember', '#F87437', 'Shapes, pattern, buttons with dark text', 'text-ink'],
    ['Amber', 'bg-amber', '#F7A12E', 'Buttons on dark sections, dates, small marks', 'text-ink'],
    ['Forest', 'bg-forest', '#0F4A33', 'Full-width impact and closing sections', 'text-cream'],
    ['Leaf', 'bg-leaf', '#A9D86E', 'Accents on forest or ink only', 'text-ink'],
    ['Ink', 'bg-ink', '#1A1412', 'Body text, footer background', 'text-cream'],
    ['Cream', 'bg-cream', '#FBF5EA', 'Page background', 'text-ink'],
];

$programs = [
    ['The Widows’ Heart', 'Humanitarian Love and Social Support', 'Active', 'bg-forest text-cream'],
    ['Christmas Love and Hope Community Outreach', 'Humanitarian Love and Social Support', 'Active, yearly', 'bg-forest text-cream'],
    ['Orphans and Vulnerable Children’s Development', 'Humanitarian Love and Social Support', 'Planned', 'bg-amber text-ink'],
];

$img = fn (string $name): string => asset('resources/images/patterns/' . $name . '.webp');
$shareUrl = rawurlencode(url('/styleguide'));
$shareText = rawurlencode('Ehijie Ebhodaghe Love Support Foundation');
?>

<?php // Hero composition: heading, two buttons, block grid on one edge ?>
<section class="relative overflow-hidden">
    <div class="container-site grid items-center gap-10 py-12 lg:grid-cols-12 lg:py-20">
        <div class="lg:col-span-7">
            <p class="eyebrow text-love">Private styleguide</p>
            <h1 class="heading-hero mt-4">Love in action. Hope for humanity.</h1>
            <p class="mt-6 max-w-[60ch] text-lg">
                The design system for the site: colours, type, buttons, patterns, cards and the
                interactive parts. Check it at 360, 768 and 1440 pixels wide.
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-4">
                <a href="#colours" class="btn btn-primary">See our work <?= icon('arrow-right', 'size-5') ?></a>
                <a href="#components" class="link-arrow">Get involved <?= icon('arrow-right', 'size-5') ?></a>
            </div>
        </div>
        <div class="lg:col-span-5">
            <div class="pattern-block-grid aspect-[4/3] rounded-card lg:aspect-[4/5]" role="img" aria-label="Block grid pattern"></div>
        </div>
    </div>
</section>

<div class="pattern-strip" aria-hidden="true"></div>

<nav aria-label="Styleguide sections" class="container-site py-6">
    <ul class="flex flex-wrap gap-x-6 gap-y-1 text-sm font-semibold">
        <?php foreach (['colours' => 'Colour', 'type' => 'Type', 'buttons' => 'Buttons', 'patterns' => 'Patterns', 'cards' => 'Cards', 'components' => 'Components', 'forms' => 'Forms'] as $id => $label): ?>
            <li><a href="#<?= e($id) ?>" class="inline-flex min-h-11 items-center underline"><?= e($label) ?></a></li>
        <?php endforeach ?>
    </ul>
</nav>

<?php // Colour ?>
<section id="colours" class="container-site section-space pt-8">
    <h2 class="heading-section">Colour</h2>
    <p class="mt-4 max-w-prose">Red from the profile, orange and amber from the logo ring, and two greens.</p>
    <ul class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7">
        <?php foreach ($colours as [$name, $bg, $hex, $use, $textClass]): ?>
            <li class="card">
                <div class="flex h-28 items-end <?= e($bg) ?> p-3 <?= e($textClass) ?> <?= $bg === 'bg-cream' ? 'shadow-[inset_0_-1px_0_rgb(26_20_18/0.1)]' : '' ?>">
                    <span class="font-mono text-sm font-semibold"><?= e($hex) ?></span>
                </div>
                <div class="p-4">
                    <p class="font-bold"><?= e($name) ?></p>
                    <p class="mt-1 text-sm leading-snug text-ink/75"><?= e($use) ?></p>
                </div>
            </li>
        <?php endforeach ?>
    </ul>

    <h3 class="heading-title mt-14">Safe pairs for text</h3>
    <ul class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <li class="rounded-card border border-ink/10 bg-cream p-5 text-love"><strong>Love red on cream</strong><br>6.0 : 1</li>
        <li class="rounded-card bg-forest p-5 text-cream"><strong>Cream on forest</strong><br>9.5 : 1</li>
        <li class="rounded-card bg-amber p-5 text-ink"><strong>Ink on amber</strong><br>8.8 : 1</li>
        <li class="rounded-card bg-ember p-5 text-ink"><strong>Ink on orange</strong><br>6.6 : 1</li>
    </ul>
    <p class="mt-4 text-sm text-ink/75">Never orange text on cream (2.6 : 1) or white text on orange (2.8 : 1).</p>
</section>

<?php // Type ?>
<section id="type" class="bg-paper">
    <div class="container-site section-space">
        <p class="eyebrow text-love">Archivo Expanded · Plus Jakarta Sans</p>
        <h2 class="heading-section mt-3">Type</h2>
        <div class="mt-10 space-y-10">
            <div>
                <p class="text-sm text-ink/70">Hero, 40px to 80px</p>
                <p class="heading-hero mt-2">Think Big, Act Positive</p>
            </div>
            <div>
                <p class="text-sm text-ink/70">Section heading, 30px to 52px</p>
                <p class="heading-section mt-2">The Widows’ Heart</p>
            </div>
            <div>
                <p class="text-sm text-ink/70">Title, 22px to 30px</p>
                <p class="heading-title mt-2">Jeffwise African Youth Digital Initiative</p>
            </div>
            <div class="prose-site">
                <p class="text-sm text-ink/70">Body, 17px to 18px, line height 1.6, up to 68 characters a line</p>
                <p>The foundation supports widows, orphans, vulnerable children and low-income families, and trains young Africans in digital skills.</p>
                <p>Names with Nigerian letters display correctly: Ọṣun, Ẹdo, Ṣade.</p>
            </div>
        </div>
    </div>
</section>

<?php // Buttons ?>
<section id="buttons" class="container-site section-space">
    <h2 class="heading-section">Buttons</h2>
    <p class="mt-4 max-w-prose">Two styles only: a solid pill, and text with an arrow. At least 48px tall, with labels that say what happens.</p>
    <div class="mt-10 grid gap-4 lg:grid-cols-3">
        <div class="rounded-card border border-ink/10 bg-cream p-6">
            <p class="eyebrow">On cream</p>
            <div class="mt-5 flex flex-wrap items-center gap-4">
                <a href="#buttons" class="btn btn-primary">Register for this event</a>
                <a href="#buttons" class="link-arrow">Read the story <?= icon('arrow-right', 'size-5') ?></a>
            </div>
            <div class="mt-4">
                <a href="#buttons" class="btn btn-ember">Give food or school items</a>
            </div>
        </div>
        <div class="rounded-card bg-forest p-6 on-dark">
            <p class="eyebrow text-leaf">On forest</p>
            <div class="mt-5 flex flex-wrap items-center gap-4">
                <a href="#buttons" class="btn btn-amber">Volunteer with us</a>
                <a href="#buttons" class="link-arrow text-amber">See every program <?= icon('arrow-right', 'size-5') ?></a>
            </div>
        </div>
        <div class="rounded-card bg-ink p-6 on-dark">
            <p class="eyebrow text-amber">On ink</p>
            <div class="mt-5 flex flex-wrap items-center gap-4">
                <a href="#buttons" class="btn btn-amber">Get involved</a>
                <a href="#buttons" class="link-arrow text-cream">Contact the team <?= icon('arrow-right', 'size-5') ?></a>
            </div>
        </div>
    </div>
</section>

<?php // Patterns ?>
<section id="patterns">
    <div class="container-site pb-10">
        <h2 class="heading-section">Patterns</h2>
        <p class="mt-4 max-w-prose">Four patterns, each with its own job. Full strength where they appear, never faint behind text.</p>
    </div>

    <div class="container-site">
        <h3 class="heading-title">Strip weave</h3>
        <p class="mt-2 text-ink/75">Thin band between major sections and above the footer.</p>
    </div>
    <div class="pattern-strip mt-6" aria-hidden="true"></div>

    <div class="container-site mt-16 grid gap-8 lg:grid-cols-12 lg:items-center">
        <div class="lg:col-span-5">
            <h3 class="heading-title">Block grid</h3>
            <p class="mt-2 text-ink/75">Hero edge panel and the 404 page.</p>
        </div>
        <div class="pattern-block-grid h-64 rounded-card lg:col-span-7 lg:h-80" role="img" aria-label="Block grid pattern"></div>
    </div>

    <div class="pattern-medallion on-dark mt-16">
        <div class="container-site section-space">
            <p class="eyebrow text-leaf">Medallion</p>
            <h3 class="heading-section mt-3 max-w-[18ch]">Impact numbers sit here, on forest</h3>
            <p class="mt-5 max-w-prose text-cream/90">
                This section stays hidden until the foundation supplies verified figures.
                The styleguide shows the background only.
            </p>
        </div>
    </div>

    <div class="pattern-cloths">
        <div class="container-site section-space">
            <div class="max-w-md rounded-card bg-cream p-6 shadow-xl sm:p-8">
                <p class="eyebrow text-love">Diagonal cloths</p>
                <h3 class="heading-title mt-3">Get involved</h3>
                <p class="mt-3">Volunteer your time, partner with the foundation, or give food and school materials.</p>
                <ul class="mt-6 space-y-1">
                    <li><a href="#patterns" class="link-arrow">Volunteer <?= icon('arrow-right', 'size-5') ?></a></li>
                    <li><a href="#patterns" class="link-arrow">Partner with us <?= icon('arrow-right', 'size-5') ?></a></li>
                    <li><a href="#patterns" class="link-arrow">Give <?= icon('arrow-right', 'size-5') ?></a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="pattern-strip" aria-hidden="true"></div>
</section>

<?php // Cards ?>
<section id="cards" class="container-site section-space">
    <h2 class="heading-section">Cards</h2>
    <p class="mt-4 max-w-prose">For programs, events and news. Each program shows an honest status, so planned work is never presented as done.</p>

    <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($programs as $i => [$name, $pillar, $status, $statusClass]): ?>
            <li class="card">
                <img src="<?= e($img(['block-grid-480', 'medallion-480', 'diagonal-cloths-800'][$i])) ?>" alt="" width="480" height="300" loading="lazy" class="aspect-[16/10] w-full object-cover">
                <div class="flex flex-1 flex-col p-6">
                    <span class="pill self-start <?= e($statusClass) ?>"><?= e($status) ?></span>
                    <h3 class="heading-title mt-4"><?= e($name) ?></h3>
                    <p class="mt-2 text-sm text-ink/75"><?= e($pillar) ?></p>
                    <a href="#cards" class="link-arrow mt-auto pt-4">About this program <?= icon('arrow-right', 'size-5') ?></a>
                </div>
            </li>
        <?php endforeach ?>
    </ul>

    <div class="mt-10 grid gap-6 lg:grid-cols-2">
        <article class="card sm:flex-row">
            <div class="flex shrink-0 flex-col items-center justify-center bg-amber px-6 py-5 text-ink sm:w-36">
                <span class="font-display text-4xl font-bold [font-stretch:125%]">18</span>
                <span class="font-bold">Dec 2026</span>
            </div>
            <div class="flex flex-1 flex-col p-6">
                <span class="pill self-start bg-ink/10">Past event</span>
                <h3 class="heading-title mt-3">Opoji Community Christmas Outreach</h3>
                <p class="mt-2 flex items-center gap-2 text-sm text-ink/75"><?= icon('map-pin', 'size-4') ?> Opoji, venue to be confirmed</p>
                <a href="#cards" class="link-arrow mt-auto pt-4">See the photos <?= icon('arrow-right', 'size-5') ?></a>
            </div>
        </article>

        <article class="card">
            <div class="pattern-cloths aspect-[16/7]" role="img" aria-label="News fallback image: folded cloths"></div>
            <div class="p-6">
                <p class="eyebrow text-love">Sample news card</p>
                <h3 class="heading-title mt-3">Headline of a news story goes here</h3>
                <p class="mt-2 text-sm text-ink/75">When a story has no photo, the diagonal cloths image fills this space.</p>
            </div>
        </article>
    </div>
</section>

<?php // Components ?>
<section id="components" class="bg-paper">
    <div class="container-site section-space">
        <h2 class="heading-section">Components</h2>
        <p class="mt-4 max-w-prose">Each one works without JavaScript and improves when it loads.</p>

        <?php // Tabs, with the empty state for no upcoming event ?>
        <div class="mt-12" x-data="tabs" data-initial="upcoming">
            <h3 class="heading-title">Tabs: events</h3>
            <div role="tablist" aria-label="Events" class="mt-5 inline-flex gap-1 rounded-full bg-ink/5 p-1" x-cloak>
                <button type="button" role="tab" data-tab="upcoming" x-bind="tab" class="min-h-11 rounded-full px-5 font-semibold aria-selected:bg-ink aria-selected:text-cream">Upcoming</button>
                <button type="button" role="tab" data-tab="past" x-bind="tab" class="min-h-11 rounded-full px-5 font-semibold aria-selected:bg-ink aria-selected:text-cream">Past</button>
            </div>
            <section role="tabpanel" data-panel="upcoming" x-bind="panel" class="mt-6 rounded-card border border-ink/10 bg-cream p-6">
                <h4 class="no-js-only heading-title mb-3">Upcoming</h4>
                <p class="font-semibold">No event is scheduled yet.</p>
                <p class="mt-2 text-ink/75">The latest outreach was in Opoji on 18 December 2026.</p>
                <a href="#forms" class="btn btn-primary mt-5">Tell me about the next one</a>
            </section>
            <section role="tabpanel" data-panel="past" x-bind="panel" class="mt-6 rounded-card border border-ink/10 bg-cream p-6">
                <h4 class="no-js-only heading-title mb-3">Past</h4>
                <ul class="space-y-2">
                    <li><strong>18 December 2026</strong>, Opoji Community Christmas Outreach</li>
                    <li><strong>20 December 2025</strong>, Christmas Outreach, The Widows’ Heart</li>
                    <li><strong>December 2024</strong>, Christmas Outreach, The Widows’ Heart</li>
                </ul>
            </section>
        </div>

        <?php // Countdown, with a sample date clearly marked ?>
        <div class="mt-16">
            <h3 class="heading-title">Countdown</h3>
            <p class="mt-2 text-ink/75">Sample date for the styleguide only: 18 December 2027, 10:00.</p>
            <div class="mt-5 inline-flex flex-wrap items-end gap-3 rounded-card bg-forest p-5 on-dark" x-data="countdown" data-target="2027-12-18T10:00:00+01:00">
                <p class="no-js-only font-semibold">Saturday 18 December 2027, 10:00</p>
                <template x-if="running">
                    <div class="flex gap-2 sm:gap-3" role="timer" aria-live="off">
                        <div class="min-w-14 text-center sm:min-w-16"><span class="block font-display text-4xl font-bold text-amber [font-stretch:125%]" x-text="days"></span><span class="text-sm">days</span></div>
                        <div class="min-w-14 text-center sm:min-w-16"><span class="block font-display text-4xl font-bold text-amber [font-stretch:125%]" x-text="hours"></span><span class="text-sm">hours</span></div>
                        <div class="min-w-14 text-center sm:min-w-16"><span class="block font-display text-4xl font-bold text-amber [font-stretch:125%]" x-text="minutes"></span><span class="text-sm">min</span></div>
                        <div class="min-w-14 text-center sm:min-w-16"><span class="block font-display text-4xl font-bold text-amber [font-stretch:125%]" x-text="seconds"></span><span class="text-sm">sec</span></div>
                    </div>
                </template>
                <template x-if="started">
                    <p class="font-semibold">This event has started.</p>
                </template>
            </div>
        </div>

        <?php // Pillar panels open on tap, using <details> so no script is needed ?>
        <div class="mt-16">
            <h3 class="heading-title">Pillars: tap to open</h3>
            <div class="mt-5 grid gap-4 lg:grid-cols-2">
                <details class="group rounded-card bg-love p-6 text-cream on-dark" open>
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 font-display text-xl font-bold [font-stretch:118%]">
                        Humanitarian Love and Social Support
                        <?= icon('chevron-down', 'size-6 shrink-0 transition-transform group-open:rotate-180') ?>
                    </summary>
                    <ul class="mt-4 space-y-2 text-cream/90">
                        <li>The Widows’ Heart</li>
                        <li>Christmas Love and Hope Community Outreach</li>
                        <li>Orphans and Vulnerable Children’s Development</li>
                        <li>Women and Widows’ Economic Empowerment</li>
                        <li>Rural Community Development</li>
                    </ul>
                </details>
                <details class="group rounded-card bg-ink p-6 text-cream on-dark">
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 font-display text-xl font-bold [font-stretch:118%]">
                        Digital Innovation and Youth Empowerment
                        <?= icon('chevron-down', 'size-6 shrink-0 transition-transform group-open:rotate-180') ?>
                    </summary>
                    <ul class="mt-4 space-y-2 text-cream/90">
                        <li>Jeffwise African Youth Digital Initiative (JAYDI)</li>
                    </ul>
                </details>
            </div>
        </div>

        <?php // Photo viewer ?>
        <div class="mt-16" x-data="lightbox">
            <h3 class="heading-title">Photo viewer</h3>
            <p class="mt-2 text-ink/75">Shown with pattern images. Real albums use the foundation’s photos once consent is confirmed.</p>
            <ul class="mt-5 grid grid-cols-3 gap-2 sm:gap-4">
                <?php foreach ([['block-grid', 'block-grid-480', 'Block grid pattern'], ['medallion', 'medallion-480', 'Medallion pattern'], ['diagonal-cloths', 'diagonal-cloths-800', 'Folded cloths']] as [$large, $small, $alt]): ?>
                    <li>
                        <a href="<?= e($img($large)) ?>" data-lightbox-item data-caption="<?= e($alt) ?>" x-bind="item" class="block overflow-hidden rounded-xl">
                            <img src="<?= e($img($small)) ?>" alt="<?= e($alt) ?>" width="480" height="480" loading="lazy" class="aspect-square w-full object-cover transition-transform duration-300 hover:scale-105">
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
            <dialog x-ref="dialog" x-bind="dialog" class="lightbox m-auto max-h-[92vh] w-[min(64rem,94vw)] bg-transparent p-0 text-cream" aria-label="Photo viewer">
                <figure class="flex flex-col items-center gap-3">
                    <img x-bind:src="src" x-bind:alt="alt" class="max-h-[75vh] w-auto rounded-lg" width="932" height="919">
                    <figcaption class="text-center"><span x-text="caption"></span> · <span x-text="counter"></span></figcaption>
                </figure>
                <div class="mt-4 flex justify-center gap-3">
                    <button type="button" class="btn bg-cream/15 px-4" @click="previous" x-show="several"><?= icon('chevron-left', 'size-5') ?> Previous</button>
                    <button type="button" class="btn btn-amber px-4" @click="close"><?= icon('close', 'size-5') ?> Close</button>
                    <button type="button" class="btn bg-cream/15 px-4" @click="next" x-show="several">Next <?= icon('chevron-right', 'size-5') ?></button>
                </div>
            </dialog>
        </div>

        <?php // Share ?>
        <div class="mt-16" x-data="share" data-url="<?= e(url('/styleguide')) ?>" data-title="Ehijie Ebhodaghe Love Support Foundation">
            <h3 class="heading-title">Share</h3>
            <ul class="mt-5 flex flex-wrap gap-2">
                <li><a href="https://wa.me/?text=<?= e($shareText . '%20' . $shareUrl) ?>" rel="noopener" class="btn bg-ink/5 hover:bg-ink/10"><?= icon('whatsapp', 'size-5') ?> WhatsApp</a></li>
                <li><a href="https://www.facebook.com/sharer/sharer.php?u=<?= e($shareUrl) ?>" rel="noopener" class="btn bg-ink/5 hover:bg-ink/10"><?= icon('facebook', 'size-5') ?> Facebook</a></li>
                <li><a href="https://x.com/intent/post?url=<?= e($shareUrl) ?>&amp;text=<?= e($shareText) ?>" rel="noopener" class="btn bg-ink/5 hover:bg-ink/10"><?= icon('x', 'size-5') ?> X</a></li>
                <li><a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= e($shareUrl) ?>" rel="noopener" class="btn bg-ink/5 hover:bg-ink/10"><?= icon('linkedin', 'size-5') ?> LinkedIn</a></li>
                <li x-cloak><button type="button" class="btn bg-ink/5 hover:bg-ink/10" @click="copy"><?= icon('link', 'size-5') ?> <span x-text="copyLabel">Copy link</span></button></li>
                <li x-cloak x-show="canShare"><button type="button" class="btn bg-ink/5 hover:bg-ink/10" @click="shareNative"><?= icon('share', 'size-5') ?> More</button></li>
            </ul>
        </div>
    </div>
</section>

<?php // Forms ?>
<section id="forms" class="container-site section-space">
    <h2 class="heading-section">Forms</h2>
    <p class="mt-4 max-w-prose">Fields, an error and the consent box. The working forms come in step 8.</p>
    <div class="mt-10 grid max-w-xl gap-6">
        <div>
            <label for="sg-name" class="font-semibold">Your name</label>
            <input id="sg-name" type="text" class="field mt-2" autocomplete="name">
        </div>
        <div>
            <label for="sg-email" class="font-semibold">Email address</label>
            <input id="sg-email" type="email" class="field mt-2" value="not-an-email" aria-invalid="true" aria-describedby="sg-email-error">
            <p id="sg-email-error" class="mt-2 font-semibold text-love">Please enter a valid email address.</p>
        </div>
        <div>
            <label for="sg-message" class="font-semibold">Message</label>
            <textarea id="sg-message" rows="4" class="field mt-2"></textarea>
        </div>
        <label class="flex items-start gap-3">
            <input type="checkbox" class="mt-1 size-5 shrink-0 accent-love">
            <span>I agree that the foundation may store these details to reply to me. <a href="<?= e(url('/privacy')) ?>" class="text-love underline">Privacy notice</a></span>
        </label>
        <div>
            <button type="button" class="btn btn-primary">Send message</button>
        </div>
    </div>
</section>
