<?php
/**
 * A newsletter: the email as it will arrive, a test to yourself, and the send
 * button; once sent, how many emails have gone out.
 *
 * @var Core\View $this
 * @var string $title
 * @var array<string, mixed> $newsletter
 * @var int $audience Confirmed subscribers.
 * @var array{waiting: int, sent: int, failed: int}|null $counts
 * @var string $me The signed-in admin's email.
 */
$base = url(config('app.admin_path') . '/newsletters');
$this->extend('layouts/admin', ['title' => $title, 'crumbs' => [['Newsletters', $base]]]);
$id = (int) $newsletter['id'];
$sent = $newsletter['status'] === 'sent';
$people = static fn (int $n): string => $n . ' ' . ($n === 1 ? 'person' : 'people');
?>
<?= $this->partial('admin/partials/page-head', [
    'title' => $title,
    'intro' => $sent
        ? 'Sent ' . date('j F Y, g:i a', strtotime((string) $newsletter['sent_at']) ?: time()) . ' to ' . $people((int) $newsletter['recipients']) . '.'
        : 'Draft. Check it, send yourself a test, then send it to your subscribers.',
    'back' => [$base, 'All newsletters'],
    'actions' => $sent ? [] : [['Edit', $base . '/' . $id . '/edit', 'edit', 'ghost']],
]) ?>
<?= $this->partial('admin/partials/status') ?>

<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_21rem]">
    <section class="min-w-0" aria-labelledby="preview-heading">
        <h2 id="preview-heading" class="adm-subtitle">As it will arrive</h2>
        <p class="mt-1 text-sm text-ink/60">Each reader sees their own name and their own unsubscribe link.</p>
        <iframe src="<?= e($base . '/' . $id . '/preview') ?>" title="Preview of the newsletter email" loading="lazy"
                class="mt-3 h-[52rem] w-full rounded-2xl border border-ink/10 bg-[#F4EFE6] shadow-sm"></iframe>
    </section>

    <div class="space-y-6">
        <?php if ($sent && $counts !== null): ?>
            <?php $total = max(1, $counts['sent'] + $counts['waiting'] + $counts['failed']) ?>
            <section class="adm-card p-5 sm:p-6" aria-labelledby="delivery-heading">
                <h2 id="delivery-heading" class="adm-subtitle">Delivery</h2>
                <progress class="adm-progress mt-4" value="<?= e($counts['sent']) ?>" max="<?= e($total) ?>"><?= e($counts['sent'] . ' of ' . $total . ' sent') ?></progress>
                <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-xl bg-[#E6F2EA] p-3"><dt class="text-xs font-semibold text-forest">Sent</dt><dd class="font-display text-2xl font-bold text-forest"><?= e($counts['sent']) ?></dd></div>
                    <div class="rounded-xl bg-amber/15 p-3"><dt class="text-xs font-semibold text-[#8A4B00]">Waiting</dt><dd class="font-display text-2xl font-bold text-[#8A4B00]"><?= e($counts['waiting']) ?></dd></div>
                    <div class="rounded-xl bg-love/10 p-3"><dt class="text-xs font-semibold text-love">Failed</dt><dd class="font-display text-2xl font-bold text-love"><?= e($counts['failed']) ?></dd></div>
                </dl>
                <?php if ($counts['waiting'] > 0): ?>
                    <p class="mt-4 text-sm text-ink/65">The rest go out by themselves over the next few minutes. You can also send the next batch now.</p>
                    <form method="post" action="<?= e($base . '/' . $id . '/send-more') ?>" class="mt-3">
                        <?= csrf_field() ?>
                        <button type="submit" class="adm-btn adm-btn-ghost w-full"><?= icon('mail', 'size-4') ?> Send the next batch now</button>
                    </form>
                <?php endif ?>
                <?php if ($counts['failed'] > 0): ?>
                    <p class="mt-4 text-sm text-ink/65">Failed emails were tried five times. The address may be wrong or the mailbox full.</p>
                <?php endif ?>
            </section>
        <?php else: ?>
            <section class="adm-card p-5 sm:p-6" aria-labelledby="test-heading">
                <h2 id="test-heading" class="adm-subtitle">1. Send yourself a test</h2>
                <p class="mt-1 text-sm text-ink/60">See it in your own inbox first<?= $me !== '' ? ', at ' . e($me) : '' ?>.</p>
                <form method="post" action="<?= e($base . '/' . $id . '/test') ?>" class="mt-4">
                    <?= csrf_field() ?>
                    <button type="submit" class="adm-btn adm-btn-ghost w-full"><?= icon('mail-open', 'size-4') ?> Send me a test</button>
                </form>
            </section>

            <section class="adm-card border border-love/20 p-5 sm:p-6" aria-labelledby="send-heading">
                <h2 id="send-heading" class="adm-subtitle">2. Send to subscribers</h2>
                <?php if ($audience === 0): ?>
                    <p class="mt-1 text-sm text-ink/60">Nobody has confirmed a subscription yet. People join through the sign-up on the website, or by ticking the box on the contact and Get involved forms.</p>
                <?php else: ?>
                    <p class="mt-1 text-sm text-ink/60">It goes to the <?= e($people($audience)) ?> who confirmed their subscription. It cannot be changed or called back once sent.</p>
                    <form method="post" action="<?= e($base . '/' . $id . '/send') ?>" class="mt-4 grid gap-3">
                        <?= csrf_field() ?>
                        <label class="flex items-start gap-2.5 text-sm">
                            <input type="checkbox" name="confirm" value="1" class="mt-0.5 size-4 accent-love">
                            Yes, send it to <?= e($people($audience)) ?> now
                        </label>
                        <?php if (error('confirm') !== ''): ?><p class="adm-error"><?= e(error('confirm')) ?></p><?php endif ?>
                        <button type="submit" class="adm-btn adm-btn-primary w-full"><?= icon('mail', 'size-4') ?> Send to <?= e($people($audience)) ?></button>
                    </form>
                <?php endif ?>
            </section>

            <div class="adm-card p-5 sm:p-6">
                <h2 class="adm-subtitle">Delete the draft</h2>
                <form method="post" action="<?= e($base . '/' . $id . '/delete') ?>" class="mt-3 grid gap-3">
                    <?= csrf_field() ?>
                    <label class="flex items-center gap-2.5 text-sm">
                        <input type="checkbox" name="confirm" value="1" class="size-4 accent-love">
                        Yes, delete this draft
                    </label>
                    <button type="submit" class="adm-btn bg-love/10 text-love hover:bg-love hover:text-cream"><?= icon('trash', 'size-4') ?> Delete</button>
                </form>
            </div>
        <?php endif ?>
    </div>
</div>
