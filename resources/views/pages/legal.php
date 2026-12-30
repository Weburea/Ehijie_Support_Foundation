<?php
/** @var Core\View $this */
/** @var array<string, mixed> $page */
$this->extend('layouts/app', ['title' => $title, 'description' => $description ?? '']);

// Give each section heading an id, and list them as "On this page".
$sections = [];
$body = (string) preg_replace_callback('#<h2>(.*?)</h2>#s', static function (array $m) use (&$sections): string {
    $text = trim(strip_tags($m[1]));
    $id = 'section-' . (count($sections) + 1);
    $sections[] = [$id, (string) preg_replace('/^\d+\.\s*/', '', $text)];

    return '<h2 id="' . $id . '">' . $m[1] . '</h2>';
}, rich_text((string) ($page['fields']['body'] ?? '')));

$updated = strtotime((string) ($page['updated_at'] ?? $page['created_at'] ?? '')) ?: time();
?>
<?= $this->partial('partials/page-header', [
    'title' => $page['title'],
    'eyebrow' => 'Policies',
    'intro' => 'Last updated ' . date('j F Y', $updated),
]) ?>

<?php // Switch between the three policies ?>
<nav aria-label="Policies" class="border-b border-ink/10 bg-paper">
    <ul class="container-site flex gap-1 overflow-x-auto">
        <?php foreach ([['Privacy Policy', '/privacy'], ['Terms of Use', '/terms'], ['Cookie Policy', '/cookies']] as [$label, $path]): ?>
            <?php $current = active_path($path) ?>
            <li class="shrink-0">
                <a href="<?= e(url($path)) ?>" class="relative inline-flex min-h-14 items-center px-4 font-semibold <?= $current ? 'text-love after:absolute after:inset-x-3 after:bottom-0 after:h-1 after:rounded-full after:bg-love' : 'text-ink/70 hover:text-ink' ?>"
                   <?= $current ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            </li>
        <?php endforeach ?>
    </ul>
</nav>

<section class="container-site section-space grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-16">
    <?php if ($sections !== []): ?>
        <?php // Phones: a list you can open. Desktop: a quiet column that stays in view. ?>
        <details class="rounded-card border border-ink/10 bg-paper lg:hidden">
            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 font-semibold">
                On this page <span class="text-sm font-normal text-ink/70"><?= e(count($sections)) ?> sections</span>
            </summary>
            <ol class="border-t border-ink/10 px-5 py-3 text-sm">
                <?php foreach ($sections as $i => [$id, $label]): ?>
                    <li><a href="#<?= e($id) ?>" class="flex min-h-11 items-center gap-3 hover:text-love"><span class="w-6 shrink-0 text-ink/50"><?= e($i + 1) ?>.</span><?= e($label) ?></a></li>
                <?php endforeach ?>
            </ol>
        </details>

        <nav aria-label="On this page" class="hidden lg:col-span-3 lg:block">
            <div class="sticky top-28">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink/60">On this page</h2>
                <ol class="mt-4 border-l-2 border-ink/10 text-sm">
                    <?php foreach ($sections as $i => [$id, $label]): ?>
                        <li><a href="#<?= e($id) ?>" class="-ml-0.5 flex min-h-10 items-center gap-3 border-l-2 border-transparent py-1 pl-4 text-ink/75 hover:border-love hover:text-love"><span class="w-5 shrink-0 text-ink/40"><?= e($i + 1) ?></span><?= e($label) ?></a></li>
                    <?php endforeach ?>
                </ol>
            </div>
        </nav>
    <?php endif ?>

    <div class="min-w-0 lg:col-span-9 xl:col-span-8">
        <?php if (($page['key'] ?? '') === 'cookies'): ?>
            <?php $choice = App\Services\Consent::choice() ?>
            <section id="choices" aria-labelledby="choices-heading" class="mb-12 scroll-mt-28 rounded-card bg-paper p-5 ring-1 ring-ink/10 sm:p-8">
                <h2 id="choices-heading" class="font-display text-2xl font-bold [font-stretch:110%]">Your cookie choices</h2>
                <p class="mt-2 text-ink/75">
                    <?php if ($choice === null): ?>
                        You have not made a choice yet, so only necessary cookies are used.
                    <?php else: ?>
                        Saved on <?= e(date('j F Y', $choice['at'])) ?>. Change them at any time; we ask again after 12 months or when this policy changes.
                    <?php endif ?>
                </p>
                <div class="mt-6"><?= $this->partial('partials/cookie-options', ['choice' => $choice, 'back' => '/cookies#choices', 'idPrefix' => 'page-cookie']) ?></div>
            </section>
        <?php endif ?>
        <?php if ($body !== ''): ?>
            <div class="prose-site legal-text text-lg"><?= $body ?></div>
        <?php else: ?>
            <p class="text-lg">This page is being prepared.</p>
        <?php endif ?>
    </div>
</section>
