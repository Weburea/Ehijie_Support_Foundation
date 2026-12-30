<?php
/**
 * One entry from the website's forms: who sent it, what they said, and the
 * team's status and notes for follow-up.
 *
 * @var Core\View $this
 * @var string $title
 * @var array<string, mixed> $entry
 * @var string $typeLabel
 * @var array<string, string> $answers
 */
$base = url(config('app.admin_path') . '/inbox');
$this->extend('layouts/admin', ['title' => $title, 'crumbs' => [['Inbox', $base]]]);
$received = strtotime((string) $entry['created_at']) ?: time();
$message = $answers['Message'] ?? null;
unset($answers['Message']);
?>
<?= $this->partial('admin/partials/page-head', [
    'title' => $title,
    'intro' => $typeLabel . ' · received ' . date('j F Y, g:i a', $received),
    'back' => [$base . '?type=' . $entry['type'], 'Back to the inbox'],
]) ?>
<?= $this->partial('admin/partials/status') ?>

<div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
    <div class="space-y-6">
        <section class="adm-card p-5 sm:p-6" aria-labelledby="contact-heading">
            <h2 id="contact-heading" class="adm-subtitle">Contact</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="adm-label">Name</dt>
                    <dd class="mt-1 font-semibold"><?= e($entry['name']) ?></dd>
                </div>
                <?php if (! empty($entry['email'])): ?>
                    <div>
                        <dt class="adm-label">Email</dt>
                        <dd class="mt-1"><a href="mailto:<?= e($entry['email']) ?>" class="break-all font-semibold text-forest underline underline-offset-2"><?= e($entry['email']) ?></a></dd>
                    </div>
                <?php endif ?>
                <?php if (! empty($entry['phone'])): ?>
                    <div>
                        <dt class="adm-label">Phone</dt>
                        <dd class="mt-1"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $entry['phone'])) ?>" class="font-semibold text-forest underline underline-offset-2"><?= e($entry['phone']) ?></a></dd>
                    </div>
                <?php endif ?>
                <div>
                    <dt class="adm-label">Agreed to be contacted</dt>
                    <dd class="mt-1"><?= e(date('j M Y, g:i a', strtotime((string) $entry['consented_at']) ?: $received)) ?></dd>
                </div>
            </dl>
            <?php if (! empty($entry['email'])): ?>
                <a href="mailto:<?= e($entry['email']) ?>?subject=<?= rawurlencode('Re: your ' . mb_strtolower($typeLabel) . ' to the Ehijie Ebhodaghe Love Support Foundation') ?>" class="adm-btn adm-btn-primary mt-5"><?= icon('mail', 'size-4') ?> Reply by email</a>
            <?php endif ?>
        </section>

        <section class="adm-card p-5 sm:p-6" aria-labelledby="answers-heading">
            <h2 id="answers-heading" class="adm-subtitle">What they sent</h2>
            <?php if ($answers !== []): ?>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                    <?php foreach ($answers as $question => $answer): ?>
                        <div>
                            <dt class="adm-label"><?= e($question) ?></dt>
                            <dd class="mt-1 font-medium"><?= e($answer !== '' ? $answer : 'Not given') ?></dd>
                        </div>
                    <?php endforeach ?>
                </dl>
            <?php endif ?>
            <?php if ($message !== null): ?>
                <div class="mt-5 rounded-xl bg-cream/70 p-4 text-[0.9375rem] leading-relaxed whitespace-pre-line"><?= e($message) ?></div>
            <?php elseif ($answers === []): ?>
                <p class="mt-3 text-sm text-ink/60">No other details.</p>
            <?php endif ?>
        </section>
    </div>

    <div class="space-y-6">
        <form method="post" action="<?= e($base . '/' . $entry['id']) ?>" class="adm-card grid gap-5 p-5 sm:p-6">
            <?= csrf_field() ?>
            <h2 class="adm-subtitle">Follow-up</h2>
            <?= $this->partial('admin/partials/field', [
                'name' => 'status',
                'label' => 'Status',
                'type' => 'select',
                'required' => true,
                'options' => App\Models\Submission::STATUSES,
                'value' => (string) $entry['status'],
            ]) ?>
            <?= $this->partial('admin/partials/field', [
                'name' => 'notes',
                'label' => 'Notes for the team',
                'type' => 'textarea',
                'rows' => 5,
                'value' => (string) ($entry['notes'] ?? ''),
                'hint' => 'Only the team sees these.',
            ]) ?>
            <button type="submit" class="adm-btn adm-btn-primary"><?= icon('check', 'size-4') ?> Save</button>
        </form>

        <div class="adm-card border border-love/15 p-5 sm:p-6">
            <h2 class="adm-subtitle text-love">Delete</h2>
            <p class="mt-1 text-sm text-ink/60">For example when the person asks for their details to be removed. This cannot be undone.</p>
            <form method="post" action="<?= e($base . '/' . $entry['id'] . '/delete') ?>" class="mt-4 grid gap-3">
                <?= csrf_field() ?>
                <label class="flex items-center gap-2.5 text-sm">
                    <input type="checkbox" name="confirm" value="1" class="size-4 accent-love">
                    Yes, delete this entry for good
                </label>
                <?php if (error('confirm') !== ''): ?><p class="adm-error"><?= e(error('confirm')) ?></p><?php endif ?>
                <button type="submit" class="adm-btn bg-love/10 text-love hover:bg-love hover:text-cream"><?= icon('trash', 'size-4') ?> Delete</button>
            </form>
        </div>
    </div>
</div>
