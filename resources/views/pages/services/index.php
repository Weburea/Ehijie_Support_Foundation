<?php
/** @var Core\View $this */
/** @var list<array<string, mixed>> $services */

use App\Models\Program;

$this->extend('layouts/app', ['title' => $title, 'description' => $description]);
?>
<?= $this->partial('partials/page-header', [
    'title' => 'Our services',
    'eyebrow' => 'What we do',
    'intro' => 'Our work is organised around two complementary pillars that connect practical compassion with sustainable social and economic development.',
]) ?>

<?php foreach ($services as $i => $service): ?>
    <section class="<?= $i === 0 ? '' : 'bg-paper' ?>" aria-labelledby="service-<?= e($service['slug']) ?>">
        <div class="container-site section-space grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <p class="eyebrow text-love">Pillar <?= e($i + 1) ?></p>
                <h2 id="service-<?= e($service['slug']) ?>" class="heading-section mt-3"><?= e($service['title']) ?></h2>
                <p class="mt-5 text-lg"><?= e($service['summary']) ?></p>
                <?php if (! empty($service['who_we_help'])): ?>
                    <p class="mt-5 border-l-4 border-ember pl-4"><strong>Who we help:</strong> <?= e($service['who_we_help']) ?></p>
                <?php endif ?>
                <a href="<?= e(url('/services/' . $service['slug'])) ?>" class="btn btn-primary mt-8">More about this pillar <?= icon('arrow-right', 'size-5') ?></a>
            </div>
            <div class="lg:col-span-7">
                <h3 class="eyebrow text-ink/70">Programs</h3>
                <ul class="mt-4 divide-y divide-ink/10 border-y border-ink/10">
                    <?php foreach ($service['programs'] as $program): ?>
                        <li>
                            <a href="<?= e(url('/programs/' . $program['slug'])) ?>" class="group flex min-h-16 flex-wrap items-center justify-between gap-x-4 gap-y-2 py-4">
                                <span class="heading-title text-xl group-hover:text-love group-hover:underline"><?= e($program['title']) ?></span>
                                <span class="pill <?= in_array($program['status'], ['active', 'yearly'], true) ? 'bg-forest text-cream' : ($program['status'] === 'planned' ? 'bg-amber text-ink' : 'bg-ink/10') ?>">
                                    <?= e(Program::statusLabel((string) $program['status'])) ?>
                                </span>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
    </section>
<?php endforeach ?>
