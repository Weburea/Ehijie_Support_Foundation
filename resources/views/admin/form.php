<?php
/**
 * The shared form screen. Every admin menu uses it.
 *
 * @var Core\View $this
 * @var string $title
 * @var string|null $intro
 * @var array{0: string, 1: string}|null $back Address and label of the page to go back to.
 * @var string $action
 * @var string $submit
 * @var bool|null $multipart For file uploads.
 * @var list<array<string, mixed>> $fields Each: name, label, type, required, value, hint, options, hints, accept, autocomplete.
 * @var array{0: string, 1: array<string, mixed>}|null $extra A view shown under the form, with its data.
 */
$this->extend('layouts/admin', ['title' => $title]);
?>
<?php if (! empty($back)): ?>
    <a href="<?= e($back[0]) ?>" class="link-arrow"><?= icon('arrow-left', 'size-5') ?> <?= e($back[1]) ?></a>
<?php endif ?>
<h1 class="heading-section mt-4"><?= e($title) ?></h1>
<?php if (! empty($intro)): ?><p class="mt-2 max-w-prose text-ink/75"><?= e($intro) ?></p><?php endif ?>

<div class="mt-8 grid gap-8 xl:grid-cols-12">
    <div class="xl:col-span-8">
        <?= $this->partial('admin/partials/status') ?>
        <form method="post" action="<?= e($action) ?>" class="grid gap-6 rounded-card bg-paper p-5 shadow-[0_0_0_1px_rgb(26_20_18/0.08)] sm:p-8" novalidate
              <?= ! empty($multipart) ? 'enctype="multipart/form-data"' : '' ?>>
            <?= csrf_field() ?>
            <?php foreach ($fields as $field): ?>
                <?php $type = $field['type'] ?? 'text'; $id = 'f-' . str_replace('_', '-', (string) $field['name']); $err = error((string) $field['name']); ?>
                <?php if ($type === 'file'): ?>
                    <div>
                        <label for="<?= e($id) ?>" class="font-semibold"><?= e($field['label']) ?></label>
                        <input id="<?= e($id) ?>" type="file" name="<?= e($field['name']) ?>" accept="<?= e($field['accept'] ?? '') ?>"
                               class="mt-2 block w-full rounded-xl border-2 border-dashed border-ink/25 bg-cream p-4 file:mr-4 file:min-h-11 file:rounded-full file:border-0 file:bg-ink file:px-5 file:font-semibold file:text-cream"
                               <?= $err !== '' ? 'aria-invalid="true" aria-describedby="' . e($id) . '-error"' : '' ?>>
                        <?php if ($err !== ''): ?><p id="<?= e($id) ?>-error" class="mt-2 font-semibold text-love"><?= e($err) ?></p><?php endif ?>
                    </div>
                <?php elseif ($type === 'checkbox'): ?>
                    <?php $checked = old((string) $field['name'], (string) ($field['value'] ?? '')) === '1' ?>
                    <label class="flex min-h-12 items-center gap-3 rounded-xl border border-ink/15 bg-cream px-4">
                        <input type="hidden" name="<?= e($field['name']) ?>" value="0">
                        <input type="checkbox" name="<?= e($field['name']) ?>" value="1" class="size-5 accent-love" <?= $checked ? 'checked' : '' ?>>
                        <span class="font-semibold"><?= e($field['label']) ?></span>
                    </label>
                <?php elseif ($type === 'radio-cards'): ?>
                    <?php $current = old((string) $field['name'], (string) ($field['value'] ?? '')) ?>
                    <fieldset id="<?= e($id) ?>">
                        <legend class="font-semibold"><?= e($field['label']) ?></legend>
                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            <?php foreach ($field['options'] as $value => $label): ?>
                                <label class="flex cursor-pointer gap-3 rounded-xl border-2 border-ink/15 bg-cream p-4 has-[:checked]:border-love has-[:checked]:bg-love/5">
                                    <input type="radio" name="<?= e($field['name']) ?>" value="<?= e($value) ?>" class="mt-1 size-5 shrink-0 accent-love" <?= $current === (string) $value ? 'checked' : '' ?>>
                                    <span><span class="block font-bold"><?= e($label) ?></span>
                                    <?php if (! empty($field['hints'][$value])): ?><span class="mt-1 block text-sm text-ink/70"><?= e($field['hints'][$value]) ?></span><?php endif ?></span>
                                </label>
                            <?php endforeach ?>
                        </div>
                        <?php if ($err !== ''): ?><p class="mt-2 font-semibold text-love"><?= e($err) ?></p><?php endif ?>
                    </fieldset>
                <?php else: ?>
                    <?= $this->partial('partials/field', $field) ?>
                <?php endif ?>
            <?php endforeach ?>
            <div class="flex flex-wrap items-center gap-4 border-t border-ink/10 pt-6">
                <button type="submit" class="btn btn-primary"><?= e($submit) ?></button>
                <?php if (! empty($back)): ?><a href="<?= e($back[0]) ?>" class="font-semibold text-ink/70 underline">Cancel</a><?php endif ?>
            </div>
        </form>
    </div>
    <?php if (! empty($extra)): ?>
        <div class="xl:col-span-4"><?= $this->partial($extra[0], $extra[1]) ?></div>
    <?php endif ?>
</div>
