<?php
/**
 * The thank-you message after a form is sent, or a summary of what to fix.
 *
 * @var string|null $key Session key of the message. Defaults to "status".
 */
use Core\Session;

$status = Session::get($key ?? 'status');
$errors = Session::get('errors', []);
?>
<div id="form-status" tabindex="-1">
    <?php if (is_string($status) && $status !== ''): ?>
        <div class="flex gap-4 rounded-card bg-forest p-5 text-cream on-dark sm:p-6" role="status">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-leaf text-ink" aria-hidden="true">✓</span>
            <p class="text-lg"><?= e($status) ?></p>
        </div>
    <?php elseif (is_array($errors) && $errors !== [] && ! isset($key)): ?>
        <div class="rounded-card border-2 border-love bg-love/5 p-5 sm:p-6" role="alert">
            <p class="font-bold text-love">Please check <?= count($errors) === 1 ? 'one thing' : count($errors) . ' things' ?> below.</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <?php foreach ($errors as $field => $text): ?>
                    <li><a href="#f-<?= e(str_replace('_', '-', (string) $field)) ?>" class="underline"><?= e($text) ?></a></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>
</div>
