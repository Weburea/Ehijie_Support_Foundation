<?php
/**
 * One form field with its label, hint and error.
 *
 * @var string $name
 * @var string $label
 * @var string|null $type text, email, tel, textarea, select, checkboxes
 * @var string|null $hint
 * @var array<string, string>|null $options For select and checkboxes.
 * @var bool|null $required
 * @var string|null $autocomplete
 * @var string|null $placeholder
 * @var string|null $value Value when the form first loads.
 */
$type ??= 'text';
$id = 'f-' . str_replace('_', '-', $name);
$errorText = error($name);
$described = trim((! empty($hint) ? $id . '-hint ' : '') . ($errorText !== '' ? $id . '-error' : ''));
$aria = ($described !== '' ? ' aria-describedby="' . e($described) . '"' : '') . ($errorText !== '' ? ' aria-invalid="true"' : '');
$requiredMark = ! empty($required) ? '' : ' <span class="font-normal text-ink/60">(optional)</span>';
$current = old($name, (string) ($value ?? ''));
?>
<?php if ($type === 'checkboxes'): ?>
    <fieldset class="min-w-0" <?= $aria ?>>
        <legend class="font-semibold"><?= e($label) ?><?= $requiredMark ?></legend>
        <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="mt-1 text-sm text-ink/70"><?= e($hint) ?></p><?php endif ?>
        <?php $ticked = old_list($name) ?>
        <div class="mt-3 grid gap-2 sm:grid-cols-2">
            <?php foreach ($options ?? [] as $key => $text): ?>
                <label class="flex min-h-12 cursor-pointer items-start gap-3 rounded-xl border border-ink/15 bg-paper px-4 py-3 has-[:checked]:border-love has-[:checked]:bg-love/5">
                    <input type="checkbox" name="<?= e($name) ?>[]" value="<?= e($key) ?>" class="mt-0.5 size-5 shrink-0 accent-love" <?= in_array((string) $key, $ticked, true) ? 'checked' : '' ?>>
                    <span><?= e($text) ?></span>
                </label>
            <?php endforeach ?>
        </div>
        <?php if ($errorText !== ''): ?><p id="<?= e($id) ?>-error" class="mt-2 font-semibold text-love"><?= e($errorText) ?></p><?php endif ?>
    </fieldset>
<?php else: ?>
    <div>
        <label for="<?= e($id) ?>" class="font-semibold"><?= e($label) ?><?= $requiredMark ?></label>
        <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="mt-1 text-sm text-ink/70"><?= e($hint) ?></p><?php endif ?>
        <?php if ($type === 'textarea'): ?>
            <textarea id="<?= e($id) ?>" name="<?= e($name) ?>" rows="5" class="field mt-2"<?= $aria ?><?= ! empty($required) ? ' required' : '' ?>><?= e($current) ?></textarea>
        <?php elseif ($type === 'select'): ?>
            <select id="<?= e($id) ?>" name="<?= e($name) ?>" class="field mt-2"<?= $aria ?><?= ! empty($required) ? ' required' : '' ?>>
                <option value="">Please choose</option>
                <?php foreach ($options ?? [] as $key => $text): ?>
                    <option value="<?= e($key) ?>" <?= $current === (string) $key ? 'selected' : '' ?>><?= e($text) ?></option>
                <?php endforeach ?>
            </select>
        <?php else: ?>
            <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($current) ?>" class="field mt-2"<?= $aria ?>
                <?= ! empty($required) ? 'required' : '' ?> <?= ! empty($autocomplete) ? 'autocomplete="' . e($autocomplete) . '"' : '' ?> <?= ! empty($placeholder) ? 'placeholder="' . e($placeholder) . '"' : '' ?>>
        <?php endif ?>
        <?php if ($errorText !== ''): ?><p id="<?= e($id) ?>-error" class="mt-2 font-semibold text-love"><?= e($errorText) ?></p><?php endif ?>
    </div>
<?php endif ?>
