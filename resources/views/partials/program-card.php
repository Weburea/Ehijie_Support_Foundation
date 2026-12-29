<?php
/** @var array<string, mixed> $program */
/** @var array<string, mixed>|null $image */

use App\Models\Program;

$statusClass = [
    'active' => 'bg-forest text-cream',
    'yearly' => 'bg-forest text-cream',
    'planned' => 'bg-amber text-ink',
    'to_confirm' => 'bg-ink/10 text-ink',
][$program['status']] ?? 'bg-amber text-ink';
?>
<article class="card h-full">
    <?php if (! empty($image)): ?>
        <?= media_img($image, '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw', 'aspect-[16/10] w-full object-cover') ?>
    <?php else: ?>
        <div class="<?= $program['status'] === 'active' || $program['status'] === 'yearly' ? 'pattern-block-grid' : 'pattern-cloths' ?> aspect-[16/10]" aria-hidden="true"></div>
    <?php endif ?>
    <div class="flex flex-1 flex-col p-6">
        <span class="pill self-start <?= e($statusClass) ?>"><?= e(Program::statusLabel((string) $program['status'])) ?></span>
        <h3 class="heading-title mt-4"><?= e($program['title']) ?></h3>
        <p class="mt-3 text-ink/80"><?= e($program['summary']) ?></p>
        <a href="<?= e(url('/programs/' . $program['slug'])) ?>" class="link-arrow mt-auto pt-5">
            About this program<span class="sr-only">: <?= e($program['title']) ?></span> <?= icon('arrow-right', 'size-5') ?>
        </a>
    </div>
</article>
