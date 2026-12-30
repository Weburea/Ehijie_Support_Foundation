<?php
/**
 * A box at the top of a screen that explains its state, such as a switched-off feature.
 *
 * @var string $title
 * @var string $text
 * @var string|null $tone amber or green.
 * @var string|null $icon
 */
$tone ??= 'amber';
$classes = $tone === 'green'
    ? 'border-forest/15 bg-[#EEF5EF] text-forest'
    : 'border-amber/40 bg-amber/10 text-[#8A4B00]';
?>
<div class="mb-5 flex gap-3 rounded-xl border p-4 text-sm <?= e($classes) ?>">
    <?= icon($icon ?? 'lock', 'mt-0.5 size-5 shrink-0') ?>
    <div class="min-w-0">
        <p class="font-semibold"><?= e($title) ?></p>
        <p class="mt-0.5 text-ink/70"><?= e($text) ?></p>
    </div>
</div>
