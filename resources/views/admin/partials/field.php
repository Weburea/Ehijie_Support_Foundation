<?php
/**
 * One compact admin field: label, input, hint and error.
 *
 * @var string $name
 * @var string $label
 * @var string|null $type text, email, password, number, date, datetime-local, url, textarea, select, checkbox, radio-cards, file
 * @var string|null $hint
 * @var array<string, string>|null $options
 * @var array<string, string>|null $hints Per option, for radio-cards.
 * @var bool|null $required
 * @var string|null $value
 * @var string|null $autocomplete
 * @var string|null $placeholder
 * @var string|null $accept
 * @var int|null $rows
 * @var bool|null $multiple
 */
$type ??= 'text';
$id = 'f-' . str_replace(['_', '[', ']'], ['-', '', ''], $name);
$err = error(str_replace('[]', '', $name));
$current = in_array($type, ['password', 'file'], true) ? '' : old(str_replace('[]', '', $name), (string) ($value ?? ''));
$describedBy = trim((! empty($hint) ? $id . '-hint ' : '') . ($err !== '' ? $id . '-error' : ''));
$aria = ($describedBy !== '' ? ' aria-describedby="' . e($describedBy) . '"' : '') . ($err !== '' ? ' aria-invalid="true"' : '');
$optional = empty($required) && ! in_array($type, ['checkbox', 'radio-cards'], true) ? ' <span class="font-normal text-ink/45">optional</span>' : '';
?>
<?php if ($type === 'checkbox'): ?>
    <div>
        <label class="flex cursor-pointer items-start gap-3">
            <input type="hidden" name="<?= e($name) ?>" value="0">
            <input type="checkbox" id="<?= e($id) ?>" name="<?= e($name) ?>" value="1" class="mt-0.5 size-[1.1rem] shrink-0 rounded accent-love" <?= $current === '1' ? 'checked' : '' ?><?= $aria ?>>
            <span>
                <span class="block text-sm font-semibold"><?= e($label) ?></span>
                <?php if (! empty($hint)): ?><span id="<?= e($id) ?>-hint" class="adm-hint block"><?= e($hint) ?></span><?php endif ?>
            </span>
        </label>
        <?php if ($err !== ''): ?><p id="<?= e($id) ?>-error" class="adm-error"><?= e($err) ?></p><?php endif ?>
    </div>
<?php elseif ($type === 'radio-cards'): ?>
    <fieldset id="<?= e($id) ?>"<?= $aria ?>>
        <legend class="adm-label"><?= e($label) ?></legend>
        <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="adm-hint"><?= e($hint) ?></p><?php endif ?>
        <div class="mt-2 grid gap-2 sm:grid-cols-3">
            <?php foreach ($options ?? [] as $value => $text): ?>
                <label class="flex cursor-pointer gap-3 rounded-xl border border-ink/12 bg-white p-3.5 transition-colors hover:border-ink/25 has-[:checked]:border-love has-[:checked]:bg-love/[0.04] has-[:checked]:ring-1 has-[:checked]:ring-love">
                    <input type="radio" name="<?= e($name) ?>" value="<?= e($value) ?>" class="mt-0.5 size-4 shrink-0 accent-love" <?= $current === (string) $value ? 'checked' : '' ?>>
                    <span>
                        <span class="block text-sm font-semibold"><?= e($text) ?></span>
                        <?php if (! empty($hints[$value])): ?><span class="mt-0.5 block text-xs leading-snug text-ink/60"><?= e($hints[$value]) ?></span><?php endif ?>
                    </span>
                </label>
            <?php endforeach ?>
        </div>
        <?php if ($err !== ''): ?><p id="<?= e($id) ?>-error" class="adm-error"><?= e($err) ?></p><?php endif ?>
    </fieldset>
<?php else: ?>
    <div>
        <label for="<?= e($id) ?>" class="adm-label"><?= e($label) ?><?= $optional ?></label>
        <div class="mt-1.5">
            <?php if ($type === 'textarea'): ?>
                <textarea id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= e($rows ?? 4) ?>" class="adm-input"<?= $aria ?> <?= ! empty($placeholder) ? 'placeholder="' . e($placeholder) . '"' : '' ?>><?= e($current) ?></textarea>
            <?php elseif ($type === 'select'): ?>
                <select id="<?= e($id) ?>" name="<?= e($name) ?>" class="adm-input"<?= $aria ?>>
                    <?php if (empty($required)): ?><option value="">None</option><?php endif ?>
                    <?php foreach ($options ?? [] as $value => $text): ?>
                        <option value="<?= e($value) ?>" <?= $current === (string) $value ? 'selected' : '' ?>><?= e($text) ?></option>
                    <?php endforeach ?>
                </select>
            <?php elseif ($type === 'file'): ?>
                <label for="<?= e($id) ?>" class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-ink/15 bg-[#FCFAF6] px-6 py-8 text-center transition-colors hover:border-love/40 hover:bg-love/[0.03]">
                    <span class="flex size-11 items-center justify-center rounded-full bg-white shadow-sm ring-1 ring-ink/10"><?= icon('upload', 'size-5 text-love') ?></span>
                    <span class="text-sm"><span class="font-semibold text-love">Choose <?= ! empty($multiple) ? 'photos' : 'a photo' ?></span> or drop <?= ! empty($multiple) ? 'them' : 'it' ?> here</span>
                    <span class="text-xs text-ink/50">JPEG, PNG or WebP, up to 15MB each</span>
                    <input id="<?= e($id) ?>" type="file" name="<?= e($name) ?>" accept="<?= e($accept ?? '') ?>" class="sr-only" <?= ! empty($multiple) ? 'multiple' : '' ?><?= $aria ?>>
                </label>
            <?php else: ?>
                <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($current) ?>" class="adm-input"<?= $aria ?>
                    <?= ! empty($autocomplete) ? 'autocomplete="' . e($autocomplete) . '"' : '' ?> <?= ! empty($placeholder) ? 'placeholder="' . e($placeholder) . '"' : '' ?>>
            <?php endif ?>
        </div>
        <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="adm-hint"><?= e($hint) ?></p><?php endif ?>
        <?php if ($err !== ''): ?><p id="<?= e($id) ?>-error" class="adm-error"><?= e($err) ?></p><?php endif ?>
    </div>
<?php endif ?>
