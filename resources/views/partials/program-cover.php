<?php
/**
 * The picture for a program that has no photo yet: an African pattern, a colour and
 * an icon for what the program is about. Each program gets its own, so cards side by
 * side never repeat. A real photo chosen in the admin (Programs > Photo) replaces it.
 *
 * @var array<string, mixed> $program
 * @var string|null $class Shape and corners, such as "aspect-[16/10]".
 */
$title = mb_strtolower((string) $program['title'] . ' ' . (string) ($program['slug'] ?? ''));
$icon = match (true) {
    (bool) preg_match('/orphan|child/', $title) => 'heart',
    (bool) preg_match('/women|widow/', $title) => 'users',
    (bool) preg_match('/rural|community|village/', $title) => 'map-pin',
    (bool) preg_match('/digital|youth|tech|skill/', $title) => 'sparkle',
    (bool) preg_match('/christmas|outreach|food/', $title) => 'calendar',
    default => 'layers',
};

// Pattern, wash and badge. Chosen by the program's number so neighbours differ.
$variants = [
    ['pattern-medallion', 'bg-forest-deep/30', 'bg-cream text-forest'],
    ['pattern-block-grid', 'bg-ink/45', 'bg-amber text-ink'],
    ['pattern-cloths', 'bg-ink/15', 'bg-love text-cream'],
    ['pattern-medallion', 'bg-ink/70', 'bg-ember text-ink'],
];
[$pattern, $wash, $badge] = $variants[(int) ($program['id'] ?? 0) % count($variants)];
?>
<div class="relative isolate overflow-hidden <?= e($pattern) ?> <?= e($class ?? 'aspect-[16/10]') ?>" aria-hidden="true">
    <div class="absolute inset-0 <?= e($wash) ?>"></div>
    <div class="absolute inset-0 flex items-center justify-center">
        <span class="flex size-20 items-center justify-center rounded-full shadow-[0_10px_30px_rgb(26_20_18/0.35)] ring-4 ring-cream/80 <?= e($badge) ?>">
            <?= icon($icon, 'size-9') ?>
        </span>
    </div>
</div>
