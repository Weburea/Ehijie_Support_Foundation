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

<section class="container-site section-space grid gap-10 lg:grid-cols-12">
    <?php if ($sections !== []): ?>
        <nav aria-label="On this page" class="lg:col-span-4 xl:col-span-3">
            <div class="rounded-card bg-paper p-6 lg:sticky lg:top-28">
                <h2 class="eyebrow text-love">On this page</h2>
                <ol class="mt-4 space-y-1 text-sm">
                    <?php foreach ($sections as $i => [$id, $label]): ?>
                        <li><a href="#<?= e($id) ?>" class="flex min-h-10 items-center gap-3 hover:text-love hover:underline"><span class="w-5 shrink-0 font-bold text-ember"><?= e($i + 1) ?></span><?= e($label) ?></a></li>
                    <?php endforeach ?>
                </ol>
                <div class="mt-6 flex flex-wrap gap-2 border-t border-ink/10 pt-5 text-sm">
                    <?php foreach ([['Privacy', '/privacy'], ['Terms', '/terms'], ['Cookies', '/cookies']] as [$label, $path]): ?>
                        <a href="<?= e(url($path)) ?>" class="pill min-h-10 px-4 <?= active_path($path) ? 'bg-ink text-cream' : 'bg-ink/5 hover:bg-ink/10' ?>"><?= e($label) ?></a>
                    <?php endforeach ?>
                </div>
            </div>
        </nav>
    <?php endif ?>

    <div class="lg:col-span-8 xl:col-span-9">
        <?php if ($body !== ''): ?>
            <div class="prose-site legal-text text-lg"><?= $body ?></div>
        <?php else: ?>
            <p class="text-lg">This page is being prepared.</p>
        <?php endif ?>
    </div>
</section>
