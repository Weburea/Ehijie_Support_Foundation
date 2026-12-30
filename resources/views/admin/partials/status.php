<?php
// A saved message, a one-time secret (such as a temporary password), or a list of problems.
use Core\Session;

$status = Session::get('status');
$secret = Session::get('secret');
$errors = Session::get('errors', []);
?>
<?php if (is_string($status) && $status !== ''): ?>
    <div class="mb-5 flex gap-3 rounded-xl border border-forest/15 bg-[#EEF5EF] p-4 text-sm" role="status">
        <?= icon('check-circle', 'mt-0.5 size-5 shrink-0 text-forest') ?>
        <div class="min-w-0">
            <p class="font-medium text-forest"><?= e($status) ?></p>
            <?php if (is_string($secret) && $secret !== ''): ?>
                <p class="mt-2 inline-flex max-w-full items-center gap-2 break-all rounded-lg bg-white px-3 py-1.5 font-mono text-base font-bold tracking-wider text-ink ring-1 ring-ink/10 select-all"><?= icon('key', 'size-4 shrink-0 text-ink/50') ?><?= e($secret) ?></p>
            <?php endif ?>
        </div>
    </div>
<?php endif ?>
<?php if (is_array($errors) && $errors !== []): ?>
    <div class="mb-5 flex gap-3 rounded-xl border border-love/20 bg-love/5 p-4 text-sm" role="alert">
        <?= icon('alert', 'mt-0.5 size-5 shrink-0 text-love') ?>
        <div>
            <p class="font-semibold text-love">Please check <?= count($errors) === 1 ? 'one thing' : count($errors) . ' things' ?>.</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4 text-ink/80">
                <?php foreach ($errors as $text): ?><li><?= e($text) ?></li><?php endforeach ?>
            </ul>
        </div>
    </div>
<?php endif ?>
