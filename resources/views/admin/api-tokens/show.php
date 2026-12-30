<?php
/**
 * One API token: what it can read, when it expires, its recent use of donor
 * data, and revoke.
 *
 * @var Core\View $this
 * @var string $title
 * @var array<string, mixed> $token
 * @var list<string> $abilities
 * @var array{badge: string, tone: string} $badge
 * @var list<array{endpoint: string, created_at: string}> $log
 */
use App\Models\ApiToken;

$base = url(config('app.admin_path') . '/api-tokens');
$this->extend('layouts/admin', ['title' => $title, 'crumbs' => [['API tokens', $base]]]);
$when = static fn (?string $date): string => $date ? date('j M Y, g:i a', strtotime($date) ?: time()) : 'Never';
$tones = ['green' => 'bg-[#E6F2EA] text-forest', 'amber' => 'bg-amber/20 text-[#8A4B00]', 'grey' => 'bg-ink/[0.06] text-ink/70'];
$active = $badge['badge'] === 'Active';
?>
<?= $this->partial('admin/partials/page-head', [
    'title' => $title,
    'back' => [$base, 'All tokens'],
]) ?>
<?= $this->partial('admin/partials/status') ?>

<div class="grid max-w-3xl gap-6">
    <section class="adm-card p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="adm-subtitle">Details</h2>
            <span class="adm-badge <?= e($tones[$badge['tone']] ?? $tones['grey']) ?>"><?= e($badge['badge']) ?></span>
        </div>
        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
            <div class="sm:col-span-2">
                <dt class="adm-label">Can read</dt>
                <dd class="mt-1.5 grid gap-1.5">
                    <?php foreach ($abilities as $ability): ?>
                        <span class="flex items-start gap-2"><?= icon('check', 'mt-0.5 size-4 shrink-0 text-forest') ?> <span><code class="font-mono text-xs font-semibold"><?= e($ability) ?></code> · <?= e(ApiToken::ABILITIES[$ability] ?? '') ?></span></span>
                    <?php endforeach ?>
                </dd>
            </div>
            <div><dt class="adm-label">Made</dt><dd class="mt-1"><?= e($when((string) $token['created_at'])) ?></dd></div>
            <div><dt class="adm-label">Stops working</dt><dd class="mt-1"><?= e($when((string) $token['expires_at'])) ?></dd></div>
            <div><dt class="adm-label">Last used</dt><dd class="mt-1"><?= e($when($token['last_used_at'])) ?></dd></div>
            <?php if ($token['revoked_at'] !== null): ?>
                <div><dt class="adm-label">Revoked</dt><dd class="mt-1"><?= e($when($token['revoked_at'])) ?></dd></div>
            <?php endif ?>
        </dl>
        <p class="mt-5 rounded-xl bg-cream/70 p-4 text-sm text-ink/70">
            Send it with each request as <code class="font-mono text-xs font-semibold text-ink">Authorization: Bearer &lt;token&gt;</code>.
            The addresses are listed in <code class="font-mono text-xs font-semibold text-ink">docs/openapi.yaml</code>, which imports into Postman.
        </p>
    </section>

    <?php if (array_intersect($abilities, ApiToken::LOGGED) !== []): ?>
        <section class="adm-card p-5 sm:p-6">
            <h2 class="adm-subtitle">Use of donor and donation data</h2>
            <p class="mt-1 text-sm text-ink/60">Every request for these records is written down.</p>
            <?php if ($log === []): ?>
                <p class="mt-4 text-sm text-ink/60">Not used yet.</p>
            <?php else: ?>
                <ul class="mt-4 divide-y divide-ink/[0.07] text-sm">
                    <?php foreach ($log as $entry): ?>
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <code class="break-all font-mono text-xs"><?= e($entry['endpoint']) ?></code>
                            <span class="text-ink/60"><?= e($when((string) $entry['created_at'])) ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    <?php endif ?>

    <?php if ($active): ?>
        <section class="adm-card border border-love/15 p-5 sm:p-6">
            <h2 class="adm-subtitle text-love">Revoke</h2>
            <p class="mt-1 text-sm text-ink/60">The token stops working at once. Use this if it may have been shared by mistake. This cannot be undone.</p>
            <form method="post" action="<?= e($base . '/' . $token['id'] . '/revoke') ?>" class="mt-4 flex flex-wrap items-center justify-between gap-4">
                <?= csrf_field() ?>
                <label class="flex items-center gap-2.5 text-sm">
                    <input type="checkbox" name="confirm" value="1" class="size-4 accent-love">
                    Yes, revoke this token
                </label>
                <button type="submit" class="adm-btn bg-love/10 text-love hover:bg-love hover:text-cream"><?= icon('lock', 'size-4') ?> Revoke</button>
            </form>
            <?php if (error('confirm') !== ''): ?><p class="adm-error"><?= e(error('confirm')) ?></p><?php endif ?>
        </section>
    <?php endif ?>
</div>
