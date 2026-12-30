<?php
// A saved message, a one-time secret (such as a temporary password), or a list of problems.
use Core\Session;

$status = Session::get('status');
$secret = Session::get('secret');
$errors = Session::get('errors', []);
?>
<?php if (is_string($status) && $status !== ''): ?>
    <div class="mb-6 rounded-card bg-forest p-5 text-cream on-dark" role="status">
        <p><?= e($status) ?></p>
        <?php if (is_string($secret) && $secret !== ''): ?>
            <p class="mt-3 inline-block rounded-lg bg-cream px-4 py-2 font-mono text-lg font-bold tracking-wider text-ink select-all"><?= e($secret) ?></p>
        <?php endif ?>
    </div>
<?php endif ?>
<?php if (is_array($errors) && $errors !== []): ?>
    <div class="mb-6 rounded-card border-2 border-love bg-love/5 p-5" role="alert">
        <p class="font-bold text-love">Please check <?= count($errors) === 1 ? 'one thing' : count($errors) . ' things' ?>.</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <?php foreach ($errors as $text): ?><li><?= e($text) ?></li><?php endforeach ?>
        </ul>
    </div>
<?php endif ?>
