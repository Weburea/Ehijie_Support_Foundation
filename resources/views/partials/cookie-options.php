<?php
/**
 * The cookie groups with a save button. Used in the banner and on the Cookie Policy page.
 *
 * @var array{analytics: bool, marketing: bool, at: int}|null $choice The current choice, if any.
 * @var string $back Where to return after saving.
 * @var string $idPrefix Keeps ids unique when the form appears twice on a page.
 */
$groups = [
    'necessary' => ['Necessary', 'Keep the website working and secure: your session, form protection and this choice. Always on.'],
    'analytics' => ['Analytics', 'Help us understand how the website is used, such as which pages are read. Off unless you turn it on.'],
    'marketing' => ['Marketing', 'Used by YouTube when you play a video here, and by social media to measure visits. Off unless you turn it on.'],
];
?>
<form method="post" action="<?= e(url('/cookies/consent')) ?>" class="grid gap-3">
    <?= csrf_field() ?>
    <input type="hidden" name="choice" value="custom">
    <input type="hidden" name="back" value="<?= e($back) ?>">
    <?php foreach ($groups as $key => [$label, $text]): ?>
        <label for="<?= e($idPrefix . '-' . $key) ?>" class="flex cursor-pointer items-start gap-3 rounded-2xl bg-white p-4 ring-1 ring-ink/10 has-[:checked]:ring-forest/40">
            <input
                type="checkbox"
                id="<?= e($idPrefix . '-' . $key) ?>"
                name="<?= e($key) ?>"
                value="1"
                class="mt-1 size-5 shrink-0 accent-forest"
                <?= $key === 'necessary' || ! empty($choice[$key]) ? 'checked' : '' ?>
                <?= $key === 'necessary' ? 'disabled' : '' ?>>
            <span>
                <span class="block font-semibold"><?= e($label) ?></span>
                <span class="mt-0.5 block text-sm text-ink/70"><?= e($text) ?></span>
            </span>
        </label>
    <?php endforeach ?>
    <button type="submit" class="btn btn-primary mt-1 justify-self-start">Save my choices</button>
</form>
