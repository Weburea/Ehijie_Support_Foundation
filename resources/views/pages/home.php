<?php
/** @var Core\View $this */
/** @var array<string, mixed> $page */
/** @var array<string, mixed>|null $heroImage */
/** @var array<string, mixed>|null $widowsHeartImage */
/** @var array<string, mixed>|null $getInvolvedImage */
/** @var list<array<string, mixed>> $pillars */
/** @var list<array<string, mixed>> $timeline */
/** @var array<int, array<string, mixed>> $timelineMedia */
/** @var list<array<string, mixed>> $impact */
/** @var array<string, mixed>|null $nextEvent */
/** @var array<string, mixed>|null $latestEvent */
/** @var array<string, mixed>|null $eventAlbum */
/** @var array<string, mixed>|null $eventImage */
/** @var list<array<string, mixed>> $photos */
/** @var array<string, mixed>|null $video */
/** @var list<array<string, mixed>> $posts */
/** @var string $calling */

use App\Models\Milestone;
use App\Models\Program;

$this->extend('layouts/app', ['description' => $description ?? '', 'headerOverlay' => true]);

$statusClass = [
    'active' => 'bg-leaf text-ink',
    'yearly' => 'bg-leaf text-ink',
    'planned' => 'bg-amber text-ink',
    'to_confirm' => 'bg-ink/10 text-ink',
];
?>

<?php // 2. Hero: full-screen video of the outreaches, with the header laid over it ?>
<?php $heroEvent = $nextEvent ?? $latestEvent ?>
<section class="hero-under-header relative isolate flex min-h-[100svh] flex-col overflow-hidden bg-ink on-dark sm:min-h-[92svh] lg:min-h-[100svh]" aria-labelledby="hero-heading" x-data="heroVideo">
    <?php // The still frame is a real image, fetched first: it is the largest thing on screen. The video plays over it. ?>
    <img src="<?= e(asset('assets/video/hero-poster-1024.webp')) ?>"
         srcset="<?= e(asset('assets/video/hero-poster-640.webp')) ?> 640w, <?= e(asset('assets/video/hero-poster-1024.webp')) ?> 1024w"
         sizes="100vw" width="1024" height="576" alt="" fetchpriority="high"
         class="absolute inset-0 -z-30 h-full w-full object-cover">
    <video x-ref="video" class="absolute inset-0 -z-20 h-full w-full object-cover"
           data-src-large="<?= e(asset('assets/video/hero-1024.mp4')) ?>" data-src-small="<?= e(asset('assets/video/hero-640.mp4')) ?>"
           muted loop playsinline preload="none" aria-hidden="true" tabindex="-1"></video>
    <?php // Dark wash so the text always reads: strongest at the bottom on phones, on the left on desktop ?>
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink via-ink/80 to-ink/60 sm:via-ink/70 sm:to-ink/40 lg:bg-gradient-to-r lg:from-ink/95 lg:via-ink/65 lg:to-ink/10" aria-hidden="true"></div>
    <div class="absolute inset-x-0 bottom-0 -z-10 h-1/3 bg-gradient-to-t from-ink to-transparent" aria-hidden="true"></div>

    <div class="container-site flex flex-1 flex-col justify-end pb-10 pt-32 sm:pb-14 lg:grid lg:grid-cols-12 lg:items-end lg:gap-10 lg:pb-20 lg:pt-40">
        <div class="lg:col-span-8">
            <p class="inline-flex items-center gap-2 rounded-full border border-cream/25 bg-ink/40 px-4 py-1.5 text-sm font-semibold backdrop-blur-sm">
                <span class="size-2 rounded-full bg-amber" aria-hidden="true"></span><?= e(config('seo.slogan')) ?>
            </p>
            <h1 id="hero-heading" class="heading-hero mt-5 max-w-[14ch] text-[clamp(2.75rem,1.6rem+5.2vw,6.25rem)] leading-[0.98]"><?= e($page['hero_heading'] ?? '') ?></h1>
            <p class="mt-5 font-display text-lg font-bold text-amber [font-stretch:112%] sm:text-2xl"><?= e($page['hero_subheading'] ?? '') ?></p>
            <p class="mt-4 max-w-[58ch] text-lg text-cream/90"><?= e($page['hero_text'] ?? '') ?></p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-4">
                <a href="<?= e(url('/programs')) ?>" class="btn btn-amber">See our work <?= icon('arrow-right', 'size-5') ?></a>
                <a href="<?= e(url('/get-involved')) ?>" class="btn border-2 border-cream/60 text-cream hover:bg-cream hover:text-ink">Get involved <?= icon('arrow-right', 'size-5') ?></a>
            </div>
        </div>

        <div class="mt-10 flex flex-col gap-4 lg:col-span-4 lg:mt-0 lg:items-end">
            <?php if ($heroEvent !== null): ?>
                <a href="<?= e(url('/events/' . $heroEvent['slug'])) ?>" class="group block w-full max-w-sm rounded-card border border-cream/20 bg-ink/55 p-5 backdrop-blur-md transition-colors hover:bg-ink/75">
                    <span class="eyebrow text-leaf"><?= $nextEvent !== null ? 'Next event' : 'Latest outreach' ?></span>
                    <span class="mt-2 block font-display text-lg font-bold leading-snug [font-stretch:112%]"><?= e($heroEvent['title']) ?></span>
                    <span class="mt-2 flex items-center gap-2 text-sm text-cream/85"><?= icon('calendar', 'size-4 shrink-0 text-amber') ?> <?= e(event_date($heroEvent, false)) ?></span>
                    <span class="mt-1 flex items-center gap-2 text-sm text-cream/85"><?= icon('map-pin', 'size-4 shrink-0 text-amber') ?> <?= e(event_place($heroEvent)) ?></span>
                    <span class="mt-3 inline-flex items-center gap-2 font-semibold text-amber"><?= $nextEvent !== null ? 'See the details' : 'See what happened' ?> <?= icon('arrow-right', 'size-4 transition-transform group-hover:translate-x-1') ?></span>
                </a>
            <?php endif ?>
            <button type="button" class="inline-flex min-h-11 items-center gap-2 self-start rounded-full border border-cream/30 bg-ink/40 px-4 text-sm font-semibold backdrop-blur-sm hover:bg-ink/70 lg:self-end" @click="toggle" x-cloak>
                <span x-show="playing" class="flex gap-1" aria-hidden="true"><span class="h-3 w-1 rounded-sm bg-cream"></span><span class="h-3 w-1 rounded-sm bg-cream"></span></span>
                <span x-show="notPlaying" class="size-0 border-y-[6px] border-l-[10px] border-y-transparent border-l-cream" aria-hidden="true"></span>
                <span x-text="label">Play video</span>
            </button>
        </div>
    </div>
    <div class="pattern-strip" aria-hidden="true"></div>
</section>

<?php // 3. Who we are: two photos, the story in short, the pillars and values ?>
<section class="relative overflow-hidden bg-paper" aria-labelledby="who-heading">
    <div class="container-site section-space grid gap-12 lg:grid-cols-12 lg:items-center lg:gap-16">
        <div class="relative order-2 lg:order-1 lg:col-span-6">
            <div class="pattern-block-grid absolute -left-4 top-8 h-3/4 w-1/3 rounded-r-card sm:-left-6 lg:-left-8" aria-hidden="true"></div>
            <div class="relative ml-8 grid grid-cols-5 gap-3 sm:ml-14 sm:gap-4">
                <div class="col-span-3 overflow-hidden rounded-card shadow-xl" data-motion="photo">
                    <?= media_img($whoImages[0] ?? null, '(min-width: 1024px) 28vw, 55vw', 'aspect-[3/4] h-full w-full object-cover') ?>
                </div>
                <div class="col-span-2 mt-16 flex flex-col gap-3 sm:mt-24 sm:gap-4">
                    <div class="overflow-hidden rounded-card shadow-xl" data-motion="photo">
                        <?= media_img($whoImages[1] ?? null, '(min-width: 1024px) 18vw, 35vw', 'aspect-square w-full object-cover') ?>
                    </div>
                    <div class="rounded-card bg-love p-4 text-cream on-dark sm:p-5">
                        <p class="font-display text-sm font-bold leading-snug [font-stretch:112%] sm:text-base"><?= e(config('seo.slogan')) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="order-1 lg:order-2 lg:col-span-6">
            <p class="eyebrow text-love">Who we are</p>
            <h2 id="who-heading" class="heading-section mt-3">Love must be seen in action</h2>
            <p class="mt-6 text-lg leading-relaxed text-ink/85 sm:text-xl"><?= e($page['intro'] ?? '') ?></p>

            <?php if ($calling !== ''): ?>
                <figure class="mt-8 border-l-4 border-love pl-5">
                    <blockquote class="font-display text-lg font-bold leading-snug text-forest [font-stretch:112%]">
                        <p><?= e($calling) ?></p>
                    </blockquote>
                    <figcaption class="mt-3">
                        <a href="<?= e(url('/about#calling')) ?>" class="link-arrow">Our divine vision and mission <?= icon('arrow-right', 'size-5') ?></a>
                    </figcaption>
                </figure>
            <?php endif ?>

            <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                <?php foreach ($pillars as $i => $pillar): ?>
                    <li class="flex items-start gap-3 rounded-xl border border-ink/10 bg-cream p-4">
                        <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full font-bold <?= $i === 0 ? 'bg-love text-cream' : 'bg-forest text-cream' ?>"><?= e($i + 1) ?></span>
                        <span class="font-semibold leading-snug"><?= e($pillar['title']) ?></span>
                    </li>
                <?php endforeach ?>
            </ul>

            <?php if ($values !== []): ?>
                <ul class="mt-6 flex flex-wrap gap-2" aria-label="Our values">
                    <?php foreach ($values as $value): ?>
                        <li class="pill bg-amber/25 px-4 py-1.5 text-ink"><?= e($value) ?></li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>

            <a href="<?= e(url('/about')) ?>" class="btn btn-primary mt-8">Our story <?= icon('arrow-right', 'size-5') ?></a>
        </div>
    </div>
</section>

<div class="pattern-strip" aria-hidden="true"></div>

<?php // 4. What we do: each pillar with its programs shown in full ?>
<section class="render-later container-site section-space" aria-labelledby="pillars-heading">
    <div class="grid gap-6 lg:grid-cols-12 lg:items-end">
        <div class="lg:col-span-7">
            <p class="eyebrow text-love">What we do</p>
            <h2 id="pillars-heading" class="heading-section mt-3">Two pillars, one purpose</h2>
        </div>
        <p class="text-lg text-ink/80 lg:col-span-5">Care for people today, while helping them build a better tomorrow. Every program shows its status, so you can see what is running and what is planned.</p>
    </div>

    <div class="mt-12 grid gap-6 lg:grid-cols-2">
        <?php foreach ($pillars as $i => $pillar): ?>
            <article class="flex flex-col overflow-hidden rounded-card bg-paper shadow-[0_0_0_1px_rgb(26_20_18/0.08)]">
                <div class="p-6 on-dark sm:p-8 <?= $i === 0 ? 'bg-love' : 'bg-forest' ?>">
                    <p class="eyebrow <?= $i === 0 ? 'text-cream/85' : 'text-leaf' ?>">Pillar <?= e($i + 1) ?></p>
                    <h3 class="heading-title mt-3 text-2xl sm:text-3xl"><?= e($pillar['title']) ?></h3>
                    <p class="mt-4 text-cream/90"><?= e($pillar['summary']) ?></p>
                </div>
                <ul class="divide-y divide-ink/10">
                    <?php foreach ($pillar['programs'] as $program): ?>
                        <li>
                            <a href="<?= e(url('/programs/' . $program['slug'])) ?>" class="group flex gap-4 p-5 transition-colors hover:bg-cream sm:p-6">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                        <h4 class="font-display text-lg font-bold leading-snug [font-stretch:110%] group-hover:text-love"><?= e($program['title']) ?></h4>
                                        <span class="pill <?= e($statusClass[$program['status']] ?? 'bg-amber text-ink') ?>"><?= e(Program::statusLabel((string) $program['status'])) ?></span>
                                    </div>
                                    <p class="mt-2 line-clamp-2 text-ink/75"><?= e($program['summary']) ?></p>
                                </div>
                                <?= icon('arrow-right', 'mt-1 size-5 shrink-0 text-love transition-transform group-hover:translate-x-1') ?>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ul>
                <?php // A pillar with few programs also lists what it covers, from the profile ?>
                <?php if (count($pillar['programs']) < 3 && ! empty($pillar['body'])): ?>
                    <div class="border-t border-ink/10 bg-cream/60 p-5 sm:p-6">
                        <h4 class="eyebrow text-ink/70">Focus areas</h4>
                        <div class="focus-list mt-3 text-ink/80"><?= rich_text($pillar['body']) ?></div>
                    </div>
                <?php endif ?>
                <div class="mt-auto border-t border-ink/10 p-5 sm:px-6">
                    <a href="<?= e(url('/services/' . $pillar['slug'])) ?>" class="link-arrow">More about this pillar <?= icon('arrow-right', 'size-5') ?></a>
                </div>
            </article>
        <?php endforeach ?>
    </div>
</section>

<?php // 5. The Widows' Heart: photos that slowly change behind the text ?>
<section class="render-later relative isolate overflow-hidden bg-ink on-dark" aria-labelledby="widows-heading">
    <div class="slideshow absolute inset-0 -z-10" aria-hidden="true">
        <?php foreach (($widowsSlides !== [] ? $widowsSlides : array_filter([$widowsHeartImage])) as $slide): ?>
            <?= media_img($slide, '100vw', 'slide absolute inset-0 h-full w-full object-cover', false, '') ?>
        <?php endforeach ?>
    </div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink via-ink/80 to-ink/50 lg:bg-gradient-to-r lg:from-ink lg:via-ink/80 lg:to-ink/15" aria-hidden="true"></div>
    <div class="container-site section-space">
        <div class="max-w-xl">
            <p class="eyebrow text-amber">Our signature program</p>
            <h2 id="widows-heading" class="heading-section mt-3"><?= e($page['widows_heart_heading'] ?? '') ?></h2>
            <p class="mt-4 font-display text-xl font-bold [font-stretch:108%] text-amber"><?= e($page['widows_heart_tagline'] ?? '') ?></p>
            <p class="mt-5 text-lg text-cream/90"><?= e($page['widows_heart_text'] ?? '') ?></p>
            <p class="mt-6 border-l-4 border-amber pl-4 text-cream/85">Inspired by <?= e($page['widows_heart_scripture'] ?? '') ?></p>
            <a href="<?= e(url('/programs/widows-heart')) ?>" class="btn btn-amber mt-8">About this program <?= icon('arrow-right', 'size-5') ?></a>
        </div>
    </div>
</section>

<?php // 6. Recent work: the years on a line, and one outreach at a time below, changing by itself ?>
<?php if ($timeline !== []): ?>
    <?php $latest = array_key_last($timeline) ?>
    <section class="render-later section-space overflow-hidden" aria-labelledby="timeline-heading" x-data="outreaches" data-start="<?= e($latest) ?>">
        <div class="container-site">
            <p class="eyebrow text-love">Recent work</p>
            <h2 id="timeline-heading" class="heading-section mt-3">Our outreaches, year by year</h2>

            <?php // The years, joined by a line that fills up to the outreach on show ?>
            <ol data-motion="timeline" x-ref="years" class="mt-12 flex" aria-label="Outreaches by year">
                <?php foreach ($timeline as $i => $entry): ?>
                    <li class="relative flex min-w-0 flex-1 flex-col items-center text-center">
                        <a href="#outreach-<?= e($i + 1) ?>" id="outreach-year-<?= e($i + 1) ?>" class="outreach-year" data-year
                           <?= $i === $latest ? 'data-active' : 'data-passed' ?>>
                            <?php if ($i !== $latest): // A line on to the next year ?>
                                <span class="outreach-segment" aria-hidden="true"><span class="outreach-segment-fill"></span></span>
                            <?php endif ?>
                            <span class="timeline-dot outreach-dot" aria-hidden="true"></span>
                            <span class="outreach-year-number" data-timeline-text><?= e(date('Y', strtotime((string) $entry['happened_on']) ?: time())) ?></span>
                            <span class="outreach-year-title" data-timeline-text><?= e($entry['title']) ?></span>
                            <span class="outreach-progress" aria-hidden="true"></span>
                        </a>
                    </li>
                <?php endforeach ?>
            </ol>

            <?php // One outreach at a time: a large photo beside its story ?>
            <div class="outreach-slides mt-10 sm:mt-12">
                <?php foreach ($timeline as $i => $entry): ?>
                    <?php $cover = $timelineMedia[(int) ($entry['album_cover_id'] ?? 0)] ?? null ?>
                    <?php $year = date('Y', strtotime((string) $entry['happened_on']) ?: time()) ?>
                    <article id="outreach-<?= e($i + 1) ?>" class="outreach-slide" data-slide <?= $i === $latest ? 'data-active' : '' ?>>
                        <div class="grid overflow-hidden rounded-card bg-paper shadow-xl ring-1 ring-ink/10 lg:grid-cols-12">
                            <div class="relative overflow-hidden lg:col-span-7 lg:min-h-[30rem]">
                                <?php if ($cover !== null): ?>
                                    <?= media_img($cover, '(min-width: 1024px) 46rem, 100vw', 'outreach-photo aspect-[4/3] w-full object-cover sm:aspect-[16/10] lg:absolute lg:inset-0 lg:aspect-auto lg:h-full') ?>
                                <?php else: ?>
                                    <div class="pattern-block-grid aspect-[4/3] sm:aspect-[16/10] lg:absolute lg:inset-0 lg:aspect-auto"></div>
                                <?php endif ?>
                                <?php if ($i === $latest): ?>
                                    <span class="pill absolute left-4 top-4 bg-amber text-ink">Latest</span>
                                <?php endif ?>
                            </div>
                            <div class="relative flex flex-col justify-center overflow-hidden p-6 sm:p-10 lg:col-span-5 lg:p-12">
                                <span class="pointer-events-none absolute -bottom-5 -right-2 select-none font-display text-[6.5rem] font-bold leading-none text-ink/[0.05] [font-stretch:125%] sm:text-[9rem]" aria-hidden="true"><?= e($year) ?></span>
                                <p class="relative flex flex-wrap items-center gap-x-3 gap-y-1 text-sm font-bold uppercase tracking-wide text-love">
                                    <span class="inline-flex items-center gap-1.5"><?= icon('calendar', 'size-4') ?><?= e(Milestone::formatDate((string) $entry['happened_on'], (string) $entry['date_precision'])) ?></span>
                                    <?php if (($entry['location'] ?? '') !== ''): ?>
                                        <span class="inline-flex items-center gap-1.5 text-ink/60"><?= icon('map-pin', 'size-4') ?><?= e($entry['location']) ?></span>
                                    <?php endif ?>
                                </p>
                                <h3 class="relative mt-4 font-display text-[clamp(1.625rem,1.3rem+1.1vw,2.25rem)] font-bold leading-[1.08] tracking-[-0.015em] [font-stretch:125%]"><?= e($entry['title']) ?></h3>
                                <?php if (($entry['description'] ?? '') !== ''): ?>
                                    <p class="relative mt-3 text-lg text-ink/75"><?= e($entry['description']) ?></p>
                                <?php endif ?>
                                <?php if (! empty($entry['album_slug'])): ?>
                                    <a href="<?= e(url('/gallery/' . $entry['album_slug'])) ?>" class="btn btn-primary relative mt-8 self-start">See the photos <?= icon('arrow-right', 'size-5') ?></a>
                                <?php endif ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach ?>
            </div>
        </div>
    </section>
<?php endif ?>

<?php // 7. Impact numbers: hidden until the foundation supplies verified figures ?>
<?php if ($impact !== []): ?>
    <section class="render-later pattern-medallion on-dark" aria-labelledby="impact-heading">
        <div class="container-site section-space">
            <h2 id="impact-heading" class="heading-section">Our impact so far</h2>
            <dl class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($impact as $stat): ?>
                    <div class="flex flex-col-reverse">
                        <dt class="mt-2 text-cream/90"><?= e($stat['label']) ?></dt>
                        <dd class="font-display text-5xl font-bold text-amber [font-stretch:125%]">
                            <span class="sr-only"><?= e(number_format((int) $stat['value']) . ($stat['suffix'] ?? '')) ?></span>
                            <span aria-hidden="true" data-motion="count" data-value="<?= e((int) $stat['value']) ?>" data-suffix="<?= e($stat['suffix'] ?? '') ?>"><?= e(number_format((int) $stat['value']) . ($stat['suffix'] ?? '')) ?></span>
                        </dd>
                    </div>
                <?php endforeach ?>
            </dl>
        </div>
    </section>
<?php endif ?>

<?php // 8. Events: the next one with a countdown, or the latest outreach ?>
<?php $event = $nextEvent ?? $latestEvent ?>
<?php if ($event !== null): ?>
    <section class="render-later pattern-medallion on-dark" aria-labelledby="events-heading">
        <div class="container-site section-space grid gap-10 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-5 lg:order-2">
                <div class="overflow-hidden rounded-card" data-motion="photo">
                    <?= media_img($eventImage, '(min-width: 1024px) 40vw, 100vw', 'aspect-[4/3] w-full object-cover') ?>
                </div>
            </div>
            <div class="lg:col-span-7">
                <p class="eyebrow text-leaf"><?= $nextEvent !== null ? 'Next event' : 'Latest outreach' ?></p>
                <h2 id="events-heading" class="heading-section mt-3"><?= e($event['title']) ?></h2>
                <p class="mt-5 flex items-start gap-3 text-lg">
                    <?= icon('calendar', 'mt-1 size-5 shrink-0 text-amber') ?>
                    <span><?= e(event_date($event)) ?></span>
                </p>
                <p class="mt-2 flex items-start gap-3 text-lg">
                    <?= icon('map-pin', 'mt-1 size-5 shrink-0 text-amber') ?>
                    <span><?= e(event_place($event)) ?></span>
                </p>

                <?php if ($nextEvent !== null): ?>
                    <div class="mt-8 inline-flex gap-3 rounded-card bg-ink/30 p-5" x-data="countdown" data-target="<?= e(date(DATE_ATOM, strtotime((string) $nextEvent['starts_at']) ?: time())) ?>" x-cloak>
                        <template x-if="running">
                            <div class="flex gap-2 sm:gap-3" role="timer" aria-live="off">
                                <div class="min-w-14 text-center sm:min-w-16"><span class="block font-display text-4xl font-bold text-amber [font-stretch:125%]" x-text="days"></span><span class="text-sm">days</span></div>
                                <div class="min-w-14 text-center sm:min-w-16"><span class="block font-display text-4xl font-bold text-amber [font-stretch:125%]" x-text="hours"></span><span class="text-sm">hours</span></div>
                                <div class="min-w-14 text-center sm:min-w-16"><span class="block font-display text-4xl font-bold text-amber [font-stretch:125%]" x-text="minutes"></span><span class="text-sm">min</span></div>
                            </div>
                        </template>
                    </div>
                    <div class="mt-8">
                        <a href="<?= e(url('/events/' . $nextEvent['slug'])) ?>" class="btn btn-amber">See the event details <?= icon('arrow-right', 'size-5') ?></a>
                    </div>
                <?php else: ?>
                    <p class="mt-6 max-w-prose text-cream/90">No new event is scheduled yet. Leave your email and we will tell you when the next outreach is announced.</p>
                    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
                        <a href="#newsletter" class="btn btn-amber">Tell me about the next one</a>
                        <?php if ($eventAlbum !== null): ?>
                            <a href="<?= e(url('/gallery/' . $eventAlbum['slug'])) ?>" class="link-arrow text-amber">See the photos <?= icon('arrow-right', 'size-5') ?></a>
                        <?php endif ?>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </section>
<?php endif ?>

<?php // 9. Gallery strip: six photos, and one video once a YouTube link is added ?>
<?php if ($photos !== []): ?>
    <section class="render-later section-space" aria-labelledby="gallery-heading" x-data="lightbox">
        <div class="container-site flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow text-love">Gallery</p>
                <h2 id="gallery-heading" class="heading-section mt-3">Moments from the outreaches</h2>
            </div>
            <a href="<?= e(url('/gallery')) ?>" class="link-arrow">Open the gallery <?= icon('arrow-right', 'size-5') ?></a>
        </div>
        <ul class="container-site mt-10 grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-6 lg:grid-rows-[repeat(2,14rem)]">
            <?php foreach ($photos as $i => $photo): ?>
                <li class="<?= ['col-span-2 lg:col-span-3 lg:row-span-2', 'lg:col-span-2', '', '', '', 'hidden lg:block'][$i] ?? '' ?>">
                    <a href="<?= e(media_url($photo, 1600)) ?>" data-lightbox-item data-caption="<?= e($photo['alt_text']) ?>" x-bind="item" class="block h-full overflow-hidden rounded-xl">
                        <?= media_img($photo, $i === 0 ? '(min-width: 1024px) 50vw, 100vw' : '(min-width: 1024px) 17vw, 50vw', 'h-full w-full object-cover transition-transform duration-500 hover:scale-105 lg:aspect-auto ' . ($i === 0 ? 'aspect-[4/3]' : 'aspect-square')) ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
        <?php if ($video !== null): ?>
            <div class="container-site mt-6">
                <a href="<?= e($video['video_url']) ?>" rel="noopener" class="link-arrow">Watch: <?= e($video['title']) ?> <?= icon('arrow-right', 'size-5') ?></a>
            </div>
        <?php endif ?>
        <dialog x-ref="dialog" x-bind="dialog" class="lightbox m-auto max-h-[92vh] w-[min(64rem,94vw)] bg-transparent p-0 text-cream" aria-label="Photo viewer">
            <figure class="flex flex-col items-center gap-3">
                <img x-bind:src="src" x-bind:alt="alt" class="h-auto max-h-[78vh] w-auto rounded-lg">
                <figcaption class="text-center"><span x-text="caption"></span> · <span x-text="counter"></span></figcaption>
            </figure>
            <div class="mt-4 flex justify-center gap-3">
                <button type="button" class="btn bg-cream/15 px-4" @click="previous"><?= icon('chevron-left', 'size-5') ?> Previous</button>
                <button type="button" class="btn btn-amber px-4" @click="close"><?= icon('close', 'size-5') ?> Close</button>
                <button type="button" class="btn bg-cream/15 px-4" @click="next">Next <?= icon('chevron-right', 'size-5') ?></button>
            </div>
        </dialog>
    </section>
<?php endif ?>

<?php // 10. Latest news: one lead story and two smaller ones. Hidden until a story is published. ?>
<?php if ($posts !== []): ?>
    <section class="render-later bg-paper" aria-labelledby="news-heading">
        <div class="container-site section-space">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="news-heading" class="heading-section">Latest news</h2>
                <a href="<?= e(url('/news')) ?>" class="link-arrow">All news <?= icon('arrow-right', 'size-5') ?></a>
            </div>
            <div class="mt-10 grid gap-6 lg:grid-cols-2">
                <?php foreach ($posts as $i => $post): ?>
                    <article class="card <?= $i === 0 ? 'lg:row-span-2' : '' ?>">
                        <div class="pattern-cloths <?= $i === 0 ? 'aspect-[16/9]' : 'aspect-[16/6]' ?>" aria-hidden="true"></div>
                        <div class="p-6">
                            <p class="eyebrow text-love"><?= e($post['category_name'] ?? 'News') ?></p>
                            <h3 class="heading-title mt-3"><a href="<?= e(url('/news/' . $post['slug'])) ?>" class="hover:underline"><?= e($post['title']) ?></a></h3>
                            <?php if (! empty($post['excerpt'])): ?>
                                <p class="mt-2 text-ink/75"><?= e($post['excerpt']) ?></p>
                            <?php endif ?>
                        </div>
                    </article>
                <?php endforeach ?>
            </div>
        </div>
    </section>
<?php endif ?>

<?php // 11. Get involved banner, then newsletter sign-up ?>
<section class="render-later pattern-cloths" aria-labelledby="involved-heading">
    <div class="container-site section-space">
        <div class="max-w-xl rounded-card bg-cream p-6 shadow-2xl sm:p-10">
            <p class="eyebrow text-love">Get involved</p>
            <h2 id="involved-heading" class="heading-section mt-3"><?= e($page['get_involved_heading'] ?? 'Get involved') ?></h2>
            <p class="mt-4 text-lg"><?= e($page['get_involved_text'] ?? '') ?></p>
            <ul class="mt-6 divide-y divide-ink/10 border-y border-ink/10">
                <li><a href="<?= e(url('/get-involved?as=volunteer')) ?>" class="flex min-h-14 items-center justify-between font-bold hover:text-love">Volunteer your time and skills <?= icon('arrow-right', 'size-5 text-love') ?></a></li>
                <li><a href="<?= e(url('/get-involved?as=partner')) ?>" class="flex min-h-14 items-center justify-between font-bold hover:text-love">Partner with the foundation <?= icon('arrow-right', 'size-5 text-love') ?></a></li>
                <li><a href="<?= e(url('/get-involved?as=give')) ?>" class="flex min-h-14 items-center justify-between font-bold hover:text-love">Give food or school materials <?= icon('arrow-right', 'size-5 text-love') ?></a></li>
            </ul>
        </div>
    </div>
</section>

<?= $this->partial('partials/newsletter', ['from' => '/']) ?>
