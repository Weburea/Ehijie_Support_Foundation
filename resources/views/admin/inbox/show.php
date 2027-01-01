<?php
/**
 * One entry from the website's forms: who sent it, what they said, the team's
 * replies (sent by email from here), and the status and notes for follow-up.
 *
 * @var Core\View $this
 * @var string $title
 * @var array<string, mixed> $entry
 * @var string $typeLabel
 * @var array<string, string> $answers
 * @var list<array<string, mixed>> $replies
 * @var string $replySubject
 * @var string|null $newsletter confirmed, pending, left, or null.
 */
use App\Models\Submission;

$base = url(config('app.admin_path') . '/inbox');
$this->extend('layouts/admin', ['title' => $title, 'crumbs' => [['Inbox', $base]]]);
$received = strtotime((string) $entry['created_at']) ?: time();
$message = $answers['Message'] ?? null;
unset($answers['Message']);
$firstName = explode(' ', trim((string) $entry['name']))[0];
$newsletterText = [
    'confirmed' => ['Subscribed to the newsletter', 'bg-[#E6F2EA] text-forest'],
    'pending' => ['Asked for the newsletter, not confirmed yet', 'bg-amber/20 text-[#8A4B00]'],
    'left' => ['Unsubscribed from the newsletter', 'bg-ink/[0.06] text-ink/70'],
];
?>
<?= $this->partial('admin/partials/page-head', [
    'title' => $title,
    'intro' => $typeLabel . ' · received ' . date('j F Y, g:i a', $received),
    'back' => [$base . '?type=' . $entry['type'], 'Back to the inbox'],
]) ?>
<?= $this->partial('admin/partials/status') ?>

<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
    <div class="min-w-0 space-y-6">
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
                <p class="mt-4">
                    <span class="adm-badge <?= e($newsletterText[$newsletter][1] ?? 'bg-ink/[0.06] text-ink/70') ?>"><?= icon('mail', 'size-3.5') ?> <?= e($newsletterText[$newsletter][0] ?? 'Not on the newsletter') ?></span>
                </p>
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

        <?php // The conversation so far: each reply the team sent from here ?>
        <?php if ($replies !== []): ?>
            <section class="space-y-3" aria-labelledby="replies-heading">
                <h2 id="replies-heading" class="adm-subtitle">Your replies</h2>
                <?php foreach ($replies as $reply): ?>
                    <?php
                    $sent = $reply['email_status'] === 'sent';
                    $gaveUp = ! $sent && (int) $reply['email_attempts'] >= App\Models\EmailQueue::MAX_ATTEMPTS;
                    ?>
                    <article class="adm-card border-l-4 border-forest p-5 sm:ml-10">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <p><span class="font-semibold"><?= e($reply['user_name'] ?? 'The team') ?></span> <span class="text-ink/55">· <?= e(date('j M Y, g:i a', strtotime((string) $reply['created_at']) ?: time())) ?></span></p>
                            <span class="adm-badge <?= $sent ? 'bg-[#E6F2EA] text-forest' : ($gaveUp ? 'bg-love/10 text-love' : 'bg-amber/20 text-[#8A4B00]') ?>">
                                <?= $sent ? icon('check', 'size-3.5') . ' Sent' : ($gaveUp ? 'Could not be sent' : 'Waiting to send') ?>
                            </span>
                        </div>
                        <p class="mt-2 text-sm font-semibold"><?= e($reply['subject']) ?></p>
                        <div class="mt-2 text-[0.9375rem] leading-relaxed whitespace-pre-line"><?= e($reply['body']) ?></div>
                    </article>
                <?php endforeach ?>
            </section>
        <?php endif ?>

        <?php // Reply by email, from the dashboard ?>
        <section class="adm-card p-5 sm:p-6" aria-labelledby="reply-heading" id="reply">
            <div class="flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-full bg-love/10 text-love" aria-hidden="true"><?= icon('mail', 'size-5') ?></span>
                <div>
                    <h2 id="reply-heading" class="adm-subtitle"><?= $replies === [] ? 'Reply to ' . e($firstName) : 'Send another reply' ?></h2>
                    <p class="text-sm text-ink/60">
                        <?= ! empty($entry['email']) ? 'Sent by email to ' . e($entry['email']) . ', with their message quoted below yours.' : 'This person did not give an email address. Call or message them instead.' ?>
                    </p>
                </div>
            </div>
            <?php if (! empty($entry['email'])): ?>
                <form method="post" action="<?= e($base . '/' . $entry['id'] . '/reply') ?>" class="mt-5 grid gap-5" novalidate>
                    <?= csrf_field() ?>
                    <?= $this->partial('admin/partials/field', ['name' => 'subject', 'label' => 'Subject', 'required' => true, 'value' => $replySubject]) ?>
                    <?= $this->partial('admin/partials/field', [
                        'name' => 'reply',
                        'label' => 'Your reply',
                        'type' => 'textarea',
                        'rows' => 7,
                        'required' => true,
                        'placeholder' => 'Thank you for your message…',
                        'hint' => '“Dear ' . $entry['name'] . '” and your name are added for you.',
                    ]) ?>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="adm-btn adm-btn-primary"><?= icon('mail', 'size-4') ?> Send reply</button>
                        <a href="mailto:<?= e($entry['email']) ?>?subject=<?= rawurlencode($replySubject) ?>" class="text-sm font-semibold text-ink/60 underline underline-offset-2 hover:text-ink">or write from your own email app</a>
                    </div>
                </form>
            <?php elseif (error('reply') !== ''): ?>
                <p class="adm-error mt-3"><?= e(error('reply')) ?></p>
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
                'type' => 'choice',
                'required' => true,
                'options' => Submission::STATUSES,
                'tones' => Submission::TONES,
                'value' => (string) $entry['status'],
                'hint' => 'Sending a reply sets it to Replied.',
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
