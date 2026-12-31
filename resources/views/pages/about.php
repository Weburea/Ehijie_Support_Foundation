<?php
/** @var Core\View $this */
/** @var array<string, mixed> $page */
/** @var array<string, mixed>|null $storyImage */
/** @var array<string, mixed>|null $faithImage */
/** @var array<string, mixed>|null $teamImage */
/** @var list<array<string, mixed>> $trustees */
/** @var list<array<string, mixed>> $timeline */

use App\Models\Milestone;

$this->extend('layouts/app', ['title' => $title, 'description' => $description]);
?>
<?= $this->partial('partials/page-header', ['title' => 'About us', 'eyebrow' => 'Who we are', 'intro' => $page['intro'] ?? '']) ?>

<?php // Story, beside a photo ?>
<section class="container-site section-space grid gap-10 lg:grid-cols-12 lg:items-start" aria-labelledby="story-heading">
    <div class="lg:col-span-7">
        <h2 id="story-heading" class="heading-section">Love is more than a feeling</h2>
        <div class="prose-site mt-6 text-lg">
            <?php foreach ($page['story'] ?? [] as $paragraph): ?>
                <p><?= e($paragraph) ?></p>
            <?php endforeach ?>
        </div>
    </div>
    <?php if ($storyImage !== null): ?>
        <figure class="lg:col-span-5 lg:sticky lg:top-28" data-motion="photo">
            <?= media_img($storyImage, '(min-width: 1024px) 40vw, 100vw', 'aspect-[4/5] w-full rounded-card object-cover') ?>
        </figure>
    <?php endif ?>
</section>

<?php
// What guides us, in two layers: the foundation's divine vision and mission in its
// own words first, then how that is put into practice for communities and partners.
$divineVision = array_values(array_filter((array) ($page['divine_vision'] ?? []), static fn ($p): bool => is_string($p) && $p !== ''));
$divineMission = array_values(array_filter((array) ($page['divine_mission'] ?? []), static fn ($p): bool => is_string($p) && $p !== ''));
$divineClosing = array_values(array_filter((array) ($page['divine_closing'] ?? []), static fn ($p): bool => is_string($p) && $p !== ''));
$statements = array_values(array_filter([
    ['Vision', 'Where we are going', $page['vision'] ?? '', (array) ($page['vision_detail'] ?? [])],
    ['Mission', 'What we do every day', $page['mission'] ?? '', (array) ($page['mission_detail'] ?? [])],
    ['Purpose', 'Why we exist', $page['purpose'] ?? '', (array) ($page['purpose_detail'] ?? [])],
], static fn (array $s): bool => $s[2] !== ''));
?>

<?php if ($divineVision !== [] || $divineMission !== []): ?>
    <?php // 1. The calling: the divine vision and mission, in the foundation's own words ?>
    <section id="calling" class="pattern-medallion on-dark" aria-labelledby="divine-heading">
        <div class="container-site section-space">
            <div class="max-w-2xl">
                <p class="eyebrow text-leaf">Our calling</p>
                <h2 id="divine-heading" class="heading-section mt-3">Our divine vision and mission</h2>
            </div>

            <div class="mt-12 grid gap-6 lg:grid-cols-12 lg:gap-8">
                <?php if ($divineVision !== []): ?>
                    <article class="rounded-card bg-forest-deep/85 p-6 backdrop-blur-sm sm:p-10 lg:col-span-5" aria-labelledby="divine-vision-heading">
                        <h3 id="divine-vision-heading" class="eyebrow text-amber">Our divine vision</h3>
                        <?php foreach ($divineVision as $i => $paragraph): ?>
                            <p class="<?= $i === 0 ? 'mt-5 font-display text-2xl font-bold leading-snug [font-stretch:108%] sm:text-[1.75rem]' : 'mt-6 text-lg leading-relaxed text-cream/85' ?>"><?= e($paragraph) ?></p>
                        <?php endforeach ?>
                    </article>
                <?php endif ?>

                <?php if ($divineMission !== []): ?>
                    <article class="rounded-card bg-forest-deep/85 p-6 backdrop-blur-sm sm:p-10 <?= $divineVision !== [] ? 'lg:col-span-7' : 'lg:col-span-12' ?>" aria-labelledby="divine-mission-heading">
                        <h3 id="divine-mission-heading" class="eyebrow text-amber">Our divine mission</h3>
                        <ol class="mt-5 divide-y divide-cream/15">
                            <?php foreach ($divineMission as $i => $item): ?>
                                <li class="flex items-start gap-4 py-4 first:pt-0 last:pb-0 sm:gap-5">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full border-2 border-amber font-display font-bold text-amber [font-stretch:125%]" aria-hidden="true"><?= e(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                                    <span class="pt-1.5 text-lg leading-snug sm:text-xl"><?= e($item) ?></span>
                                </li>
                            <?php endforeach ?>
                        </ol>
                    </article>
                <?php endif ?>
            </div>

            <?php if ($divineClosing !== []): ?>
                <div class="mx-auto mt-12 max-w-2xl text-center">
                    <div class="pattern-strip mx-auto h-3 w-40 rounded-full" aria-hidden="true"></div>
                    <?php foreach ($divineClosing as $line): ?>
                        <p class="mt-4 font-display text-xl font-bold text-amber [font-stretch:110%] sm:text-2xl"><?= e($line) ?></p>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </section>
<?php endif ?>

<?php // 2. In practice: vision, mission and purpose for communities and partners, each standing on its own ?>
<section class="bg-paper" aria-labelledby="vmp-heading">
    <div class="container-site section-space">
        <div class="max-w-2xl">
            <p class="eyebrow text-love">In practice</p>
            <h2 id="vmp-heading" class="heading-section mt-3">How we put it into practice</h2>
            <p class="mt-4 text-lg text-ink/80">Our vision, mission and purpose for the communities we serve and the partners we work with.</p>
        </div>

        <div class="mt-12 space-y-6 sm:space-y-8">
            <?php foreach ($statements as $i => [$label, $lead, $statement, $details]): ?>
                <article class="grid gap-6 rounded-card bg-white p-6 ring-1 ring-ink/10 sm:p-10 lg:grid-cols-12 lg:gap-12 lg:p-12">
                    <header class="lg:col-span-4">
                        <span class="flex size-14 items-center justify-center rounded-full border-2 border-love font-display text-xl font-bold text-love [font-stretch:125%]"><?= e(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                        <h3 class="heading-section mt-5 text-[clamp(2rem,1.5rem+1.8vw,3rem)]"><?= e($label) ?></h3>
                        <p class="mt-2 font-semibold text-forest"><?= e($lead) ?></p>
                    </header>
                    <div class="lg:col-span-8 lg:border-l lg:border-ink/10 lg:pl-12">
                        <p class="font-display text-xl font-bold leading-snug [font-stretch:108%] sm:text-2xl lg:text-[1.75rem] lg:leading-snug">
                            <span class="text-love" aria-hidden="true">“</span><?= e($statement) ?><span class="text-love" aria-hidden="true">”</span>
                        </p>
                        <?php foreach ($details as $paragraph): ?>
                            <?php if (is_string($paragraph) && $paragraph !== ''): ?>
                                <p class="mt-5 max-w-[68ch] text-lg leading-relaxed text-ink/80"><?= e($paragraph) ?></p>
                            <?php endif ?>
                        <?php endforeach ?>
                    </div>
                </article>
            <?php endforeach ?>
        </div>
    </div>
</section>

<?php // Values as a numbered list ?>
<section class="container-site section-space" aria-labelledby="values-heading">
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <h2 id="values-heading" class="heading-section">Our values</h2>
            <p class="mt-4 text-lg">Our guiding philosophy is simple: <strong class="text-love"><?= e($page['philosophy'] ?? '') ?></strong></p>
        </div>
        <ol class="grid gap-x-10 sm:grid-cols-2 lg:col-span-8">
            <?php foreach ($page['values'] ?? [] as $i => [$name, $text]): ?>
                <li class="flex gap-5 border-t border-ink/15 py-5">
                    <span class="font-display text-2xl font-bold text-love [font-stretch:125%]"><?= e(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                    <div>
                        <h3 class="font-bold"><?= e($name) ?></h3>
                        <p class="mt-1 text-ink/75"><?= e($text) ?></p>
                    </div>
                </li>
            <?php endforeach ?>
        </ol>
    </div>
</section>

<?php // Faith statement ?>
<section class="bg-paper" aria-labelledby="faith-heading">
    <div class="container-site section-space grid gap-10 lg:grid-cols-12 lg:items-center">
        <?php if ($faithImage !== null): ?>
            <div class="lg:col-span-5" data-motion="photo">
                <?= media_img($faithImage, '(min-width: 1024px) 40vw, 100vw', 'aspect-[4/3] w-full rounded-card object-cover') ?>
            </div>
        <?php endif ?>
        <div class="lg:col-span-7">
            <p class="eyebrow text-love">Our Christian foundation</p>
            <h2 id="faith-heading" class="heading-section mt-3">Inspired by faith, serving everyone</h2>
            <div class="prose-site mt-6 text-lg">
                <?php foreach ($page['faith'] ?? [] as $paragraph): ?>
                    <p><?= e($paragraph) ?></p>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</section>

<?php // Trustees ?>
<?php if ($trustees !== []): ?>
    <section class="container-site section-space" aria-labelledby="trustees-heading">
        <h2 id="trustees-heading" class="heading-section">Leadership</h2>
        <ul class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($trustees as $member): ?>
                <li class="rounded-card border-t-4 border-love bg-paper p-6">
                    <p class="heading-title"><?= e($member['name']) ?></p>
                    <p class="mt-2 font-semibold text-love"><?= e($member['role']) ?></p>
                    <?php if (! empty($member['bio'])): ?>
                        <p class="mt-3 text-ink/80"><?= e($member['bio']) ?></p>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endif ?>

<?php // Team photo, full width ?>
<?php if ($teamImage !== null): ?>
    <figure class="container-site" data-motion="photo">
        <?= media_img($teamImage, '(min-width: 1280px) 1216px, 100vw', 'aspect-[16/9] w-full rounded-card object-cover sm:aspect-[21/9]') ?>
        <figcaption class="mt-3 text-sm text-ink/70"><?= e($teamImage['alt_text']) ?></figcaption>
    </figure>
<?php endif ?>

<?php // Timeline ?>
<?php if ($timeline !== []): ?>
    <section class="container-site section-space" aria-labelledby="about-timeline-heading">
        <h2 id="about-timeline-heading" class="heading-section">Our work so far</h2>
        <ol data-motion="timeline" class="mt-10 border-l-4 border-ember">
            <?php foreach (array_reverse($timeline) as $entry): ?>
                <li class="relative py-4 pl-6">
                    <span class="absolute -left-[0.6rem] top-6 size-4 rounded-full bg-love ring-4 ring-cream" aria-hidden="true"></span>
                    <p class="text-sm font-bold uppercase tracking-wide text-ink/70"><?= e(Milestone::formatDate((string) $entry['happened_on'], (string) $entry['date_precision'])) ?></p>
                    <p class="heading-title mt-1"><?= e($entry['title']) ?></p>
                    <p class="text-ink/75"><?= e(trim(($entry['description'] ?? '') . (($entry['location'] ?? '') !== '' ? ', ' . $entry['location'] : ''), ', ')) ?></p>
                    <?php if (! empty($entry['album_slug'])): ?>
                        <a href="<?= e(url('/gallery/' . $entry['album_slug'])) ?>" class="link-arrow">See the photos <?= icon('arrow-right', 'size-5') ?></a>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ol>
    </section>
<?php endif ?>

<?php // Roadmap ?>
<section class="pattern-medallion on-dark" aria-labelledby="roadmap-heading">
    <div class="container-site section-space grid gap-12 lg:grid-cols-12 lg:gap-16">
        <div class="lg:col-span-4">
            <div class="lg:sticky lg:top-28">
                <p class="eyebrow text-leaf">The road ahead</p>
                <h2 id="roadmap-heading" class="heading-section mt-3">Five phases of growth</h2>
                <p class="mt-5 text-lg text-cream/90">From strong foundations at home to partnerships across Africa and beyond.</p>
                <p class="mt-6 border-l-4 border-amber pl-4 text-sm text-cream/80"><?= e($page['roadmap_note'] ?? '') ?></p>
            </div>
        </div>
        <ol class="lg:col-span-8">
            <?php foreach ($page['roadmap'] ?? [] as $i => [$phase, $priority]): ?>
                <li class="group relative grid grid-cols-[auto_1fr] gap-x-5 gap-y-2 pb-10 last:pb-0 sm:gap-x-8">
                    <?php // Number on a line that joins the phases ?>
                    <div class="relative flex flex-col items-center">
                        <span class="relative z-10 flex size-14 items-center justify-center rounded-full border-2 border-amber bg-forest-deep font-display text-xl font-bold text-amber [font-stretch:125%] sm:size-16 sm:text-2xl"><?= e($i + 1) ?></span>
                        <span class="absolute top-14 bottom-[-2.5rem] w-0.5 bg-amber/40 group-last:hidden sm:top-16" aria-hidden="true"></span>
                    </div>
                    <div class="rounded-card bg-forest-deep/80 p-6 backdrop-blur-sm sm:p-7">
                        <p class="eyebrow text-amber">Phase <?= e($i + 1) ?></p>
                        <h3 class="mt-2 font-display text-xl font-bold leading-snug [font-stretch:110%] sm:text-2xl"><?= e($phase) ?></h3>
                        <p class="mt-3 text-cream/85"><?= e($priority) ?></p>
                    </div>
                </li>
            <?php endforeach ?>
        </ol>
    </div>
</section>

<?php // Alignment, with the plain disclaimer the profile asks for ?>
<section class="container-site section-space grid gap-8 lg:grid-cols-12" aria-labelledby="alignment-heading">
    <h2 id="alignment-heading" class="heading-title lg:col-span-4">Alignment with global and national goals</h2>
    <div class="lg:col-span-8">
        <p class="text-lg"><?= e($page['alignment'] ?? '') ?></p>
        <p class="mt-4 border-l-4 border-amber pl-4 text-ink/80"><?= e($page['alignment_note'] ?? '') ?></p>
        <div class="mt-8 flex flex-wrap gap-4">
            <a href="<?= e(url('/programs')) ?>" class="btn btn-primary">See our programs</a>
            <a href="<?= e(url('/get-involved')) ?>" class="link-arrow">Get involved <?= icon('arrow-right', 'size-5') ?></a>
        </div>
    </div>
</section>
