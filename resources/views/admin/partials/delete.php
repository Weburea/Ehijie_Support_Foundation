<?php
/**
 * The delete panel under an edit form. It needs a tick to confirm, so nothing is
 * deleted by one stray tap.
 *
 * @var string $action
 * @var string $singular
 * @var string|null $blocked Why it cannot be deleted.
 */
?>
<div class="grid gap-4 lg:grid-cols-[16rem_1fr] lg:gap-8">
    <div class="pt-1">
        <h2 class="adm-subtitle text-love">Delete</h2>
        <p class="mt-1 text-sm text-ink/60">This cannot be undone.</p>
    </div>
    <div class="adm-card border border-love/15 p-5 sm:p-6">
        <?php if (! empty($blocked)): ?>
            <p class="flex items-start gap-2.5 text-sm text-ink/70"><?= icon('lock', 'mt-0.5 size-4 shrink-0 text-ink/45') ?> <?= e($blocked) ?></p>
        <?php else: ?>
            <form method="post" action="<?= e($action) ?>" class="flex flex-wrap items-center justify-between gap-4">
                <?= csrf_field() ?>
                <label class="flex items-center gap-2.5 text-sm">
                    <input type="checkbox" name="confirm" value="1" class="size-4 accent-love">
                    Yes, delete this <?= e($singular) ?> for good
                </label>
                <button type="submit" class="adm-btn bg-love/10 text-love hover:bg-love hover:text-cream"><?= icon('trash', 'size-4') ?> Delete</button>
            </form>
            <?php if (error('confirm') !== ''): ?><p class="adm-error"><?= e(error('confirm')) ?></p><?php endif ?>
        <?php endif ?>
    </div>
</div>
