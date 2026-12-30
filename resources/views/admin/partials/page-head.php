<?php
/**
 * Top of an admin page: title, a line of description, and action buttons.
 *
 * @var string $title
 * @var string|null $intro
 * @var list<array{0: string, 1: string, 2?: string, 3?: string}>|null $actions Label, address, icon, style (primary or ghost).
 * @var array{0: string, 1: string}|null $back
 */
?>
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        <?php if (! empty($back)): ?>
            <a href="<?= e($back[0]) ?>" class="mb-2 inline-flex items-center gap-1.5 text-sm font-medium text-ink/60 hover:text-ink"><?= icon('arrow-left', 'size-4') ?> <?= e($back[1]) ?></a>
        <?php endif ?>
        <h1 class="adm-title"><?= e($title) ?></h1>
        <?php if (! empty($intro)): ?><p class="mt-1 max-w-2xl text-sm text-ink/60"><?= e($intro) ?></p><?php endif ?>
    </div>
    <?php if (! empty($actions)): ?>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($actions as $i => $action): ?>
                <a href="<?= e($action[1]) ?>" class="adm-btn <?= ($action[3] ?? ($i === 0 ? 'primary' : 'ghost')) === 'primary' ? 'adm-btn-primary' : 'adm-btn-ghost' ?>" <?= str_starts_with($action[1], url('/') . config('app.admin_path')) ? '' : 'target="_blank" rel="noopener"' ?>><?= icon($action[2] ?? 'plus', 'size-4') ?> <?= e($action[0]) ?></a>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>
