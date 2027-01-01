<?php
/**
 * One compact admin field: label, input, hint and error.
 *
 * @var string $name
 * @var string $label
 * @var string|null $type text, email, password, number, date, datetime-local, url, textarea, select, choice, checkbox, checkboxes, radio-cards, file, richtext, media, media-multi
 * @var array<string, string>|null $tones Per option, for choice: green, amber, red, grey or blue.
 * @var string|null $hint
 * @var array<string, string>|null $options
 * @var array<string, string>|null $hints Per option, for radio-cards and checkboxes.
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
$current = in_array($type, ['password', 'file'], true) ? '' : old(str_replace('[]', '', $name), is_array($value ?? null) ? '' : (string) ($value ?? ''));
$describedBy = trim((! empty($hint) ? $id . '-hint ' : '') . ($err !== '' ? $id . '-error' : ''));
$aria = ($describedBy !== '' ? ' aria-describedby="' . e($describedBy) . '"' : '') . ($err !== '' ? ' aria-invalid="true"' : '');
$optional = empty($required) && ! in_array($type, ['checkbox', 'checkboxes', 'radio-cards', 'choice'], true) ? ' <span class="font-normal text-ink/45">optional</span>' : '';
?>
<?php if ($type === 'richtext'): ?>
    <div>
        <label for="<?= e($id) ?>-editor" class="adm-label"><?= e($label) ?><?= $optional ?></label>
        <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="adm-hint"><?= e($hint) ?></p><?php endif ?>
        <div class="mt-1.5">
            <input type="hidden" id="<?= e($id) ?>" name="<?= e($name) ?>" value="<?= e($current) ?>">
            <trix-editor id="<?= e($id) ?>-editor" input="<?= e($id) ?>" class="adm-richtext trix-content"<?= $aria ?>></trix-editor>
            <noscript><textarea name="<?= e($name) ?>" rows="10" class="adm-input"><?= e($current) ?></textarea></noscript>
        </div>
        <?php if ($err !== ''): ?><p id="<?= e($id) ?>-error" class="adm-error"><?= e($err) ?></p><?php endif ?>
    </div>
<?php elseif ($type === 'media' || $type === 'media-multi'): ?>
    <?php
    $multi = $type === 'media-multi';
    $chosen = $multi ? array_map('strval', old_list(str_replace('[]', '', $name)) ?: (array) ($value ?? [])) : [$current];
    ?>
    <fieldset id="<?= e($id) ?>"<?= $aria ?>>
        <legend class="adm-label"><?= e($label) ?><?= $optional ?></legend>
        <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="adm-hint"><?= e($hint) ?></p><?php endif ?>

        <?php // A new photo straight from the computer. It is saved to the media library too. ?>
        <?php $base = str_replace('[]', '', $name) ?>
        <div class="mt-2 grid gap-3 rounded-xl border border-ink/10 bg-white p-3.5 sm:p-4" x-data="photoUpload">
            <div class="flex flex-wrap items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-love/10 text-love" aria-hidden="true"><?= icon('upload', 'size-5') ?></span>
                <div class="min-w-0 flex-1">
                    <label for="<?= e($id) ?>-upload" class="block text-sm font-semibold">Upload <?= $multi ? 'photos' : 'a photo' ?> from your computer</label>
                    <p class="text-xs text-ink/55">JPEG, PNG or WebP, up to 15MB<?= $multi ? ' each. They are added to the photos chosen below.' : '. It is used instead of a photo chosen below.' ?></p>
                </div>
            </div>
            <input id="<?= e($id) ?>-upload" type="file" name="<?= e($base . '_upload' . ($multi ? '[]' : '')) ?>" accept="image/jpeg,image/png,image/webp" <?= $multi ? 'multiple' : '' ?> x-ref="input" @change="show"
                   class="block w-full cursor-pointer rounded-lg border border-dashed border-ink/20 bg-[#FCFAF6] p-2 text-sm text-ink/70 file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-ink file:px-3.5 file:py-2 file:text-sm file:font-semibold file:text-white hover:border-love/40">
            <div class="flex flex-wrap gap-2" x-ref="previews" aria-hidden="true"></div>
            <div>
                <label for="<?= e($id) ?>-upload-alt" class="adm-label">Describe the new photo <span class="font-normal text-ink/45">optional</span></label>
                <input id="<?= e($id) ?>-upload-alt" name="<?= e($base . '_upload_alt') ?>" type="text" maxlength="255" value="<?= e(old($base . '_upload_alt')) ?>" class="adm-input mt-1.5" placeholder="Women receiving food packs at the Opoji outreach">
                <p class="adm-hint">For people who cannot see it. Left empty, the title is used. You can change it later in the media library.</p>
            </div>
        </div>

        <p class="mt-4 text-xs font-bold uppercase tracking-wider text-ink/45">Or choose <?= $multi ? 'from' : 'one of' ?> the photos already uploaded</p>
        <div class="mt-2 grid max-h-80 grid-cols-3 gap-2 overflow-y-auto rounded-xl border border-ink/10 bg-[#FCFAF6] p-2 sm:grid-cols-5 lg:grid-cols-6">
            <?php if (! $multi): ?>
                <label class="relative flex aspect-square cursor-pointer items-center justify-center rounded-lg border-2 border-dashed border-ink/15 bg-white text-xs font-semibold text-ink/50 has-[:checked]:border-love has-[:checked]:text-love">
                    <input type="radio" name="<?= e($name) ?>" value="" class="sr-only" <?= $current === '' ? 'checked' : '' ?>>
                    No photo
                </label>
            <?php endif ?>
            <?php foreach ($options ?? [] as $media): ?>
                <label class="group relative block aspect-square cursor-pointer overflow-hidden rounded-lg ring-1 ring-ink/10 has-[:checked]:ring-[3px] has-[:checked]:ring-love" title="<?= e($media['alt_text']) ?>">
                    <input type="<?= $multi ? 'checkbox' : 'radio' ?>" name="<?= e($name) ?>" value="<?= e($media['id']) ?>" class="peer sr-only" <?= in_array((string) $media['id'], $chosen, true) ? 'checked' : '' ?>>
                    <?= media_img($media, '120px', 'h-full w-full object-cover', false, '') ?>
                    <span class="absolute right-1 top-1 hidden size-5 items-center justify-center rounded-full bg-love text-cream peer-checked:flex"><?= icon('check', 'size-3.5') ?></span>
                    <span class="sr-only"><?= e($media['alt_text']) ?></span>
                </label>
            <?php endforeach ?>
        </div>
        <?php if ($err !== ''): ?><p id="<?= e($id) ?>-error" class="adm-error"><?= e($err) ?></p><?php endif ?>
    </fieldset>
<?php elseif ($type === 'checkbox'): ?>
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
<?php elseif ($type === 'choice'): ?>
    <?php
    // A short list of options as a row of buttons, such as a status: every option is
    // in view and one click picks it. $tones gives an option a coloured dot.
    $dots = ['green' => 'bg-forest', 'amber' => 'bg-amber', 'red' => 'bg-love', 'grey' => 'bg-ink/35', 'blue' => 'bg-[#3A62A8]'];
    $choices = empty($required) ? ['' => 'None'] + ($options ?? []) : ($options ?? []);
    ?>
    <fieldset id="<?= e($id) ?>"<?= $aria ?>>
        <legend class="adm-label"><?= e($label) ?><?= $optional ?></legend>
        <div class="mt-2 flex flex-wrap gap-2">
            <?php foreach ($choices as $option => $text): ?>
                <label class="adm-choice">
                    <input type="radio" name="<?= e($name) ?>" value="<?= e($option) ?>" class="sr-only" <?= $current === (string) $option ? 'checked' : '' ?>>
                    <?php if (! empty($tones[$option])): ?><span class="size-2 shrink-0 rounded-full <?= e($dots[$tones[$option]] ?? $dots['grey']) ?>" aria-hidden="true"></span><?php endif ?>
                    <?= e($text) ?>
                </label>
            <?php endforeach ?>
        </div>
        <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="adm-hint"><?= e($hint) ?></p><?php endif ?>
        <?php if ($err !== ''): ?><p id="<?= e($id) ?>-error" class="adm-error"><?= e($err) ?></p><?php endif ?>
    </fieldset>
<?php elseif ($type === 'checkboxes'): ?>
    <?php $ticked = array_map('strval', old_list(str_replace('[]', '', $name)) ?: (array) ($value ?? [])) ?>
    <fieldset id="<?= e($id) ?>"<?= $aria ?>>
        <legend class="adm-label"><?= e($label) ?></legend>
        <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="adm-hint"><?= e($hint) ?></p><?php endif ?>
        <div class="mt-2 grid gap-2">
            <?php foreach ($options ?? [] as $option => $text): ?>
                <label class="flex cursor-pointer gap-3 rounded-xl border border-ink/12 bg-white p-3.5 transition-colors hover:border-ink/25 has-[:checked]:border-love has-[:checked]:bg-love/[0.04]">
                    <input type="checkbox" name="<?= e($name) ?>" value="<?= e($option) ?>" class="mt-0.5 size-4 shrink-0 accent-love" <?= in_array((string) $option, $ticked, true) ? 'checked' : '' ?>>
                    <span>
                        <span class="block text-sm font-semibold"><?= e($text) ?></span>
                        <?php if (! empty($hints[$option])): ?><span class="mt-0.5 block text-xs leading-snug text-ink/60"><?= e($hints[$option]) ?></span><?php endif ?>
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
