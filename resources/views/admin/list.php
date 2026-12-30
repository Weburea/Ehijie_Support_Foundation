<?php
/**
 * The shared list screen. Every admin menu uses it.
 *
 * @var Core\View $this
 * @var string $title
 * @var string|null $intro
 * @var list<array{0: string, 1: string, 2?: string}>|null $actions
 * @var list<array{label: string, url: string, active: bool, count?: int}>|null $tabs
 * @var bool|null $search Show a search box (sends ?q=).
 * @var string|null $query
 * @var array<string, string> $columns Key => heading.
 * @var list<array{cells: array<string, mixed>, url?: string}> $rows
 *      A cell is text, or ['text' => ..., 'sub' => ...], ['badge' => text, 'tone' => green|amber|red|grey], or ['image' => media row].
 * @var string|null $empty
 * @var string|null $emptyAction
 * @var string|null $rowLabel
 * @var int|null $page
 * @var int|null $pages
 * @var int|null $total
 * @var string|null $baseUrl
 * @var list<array{0: string, 1: string}>|null $crumbs
 * @var array{title: string, text: string, tone?: string, icon?: string}|null $notice A box above the list.
 */
$this->extend('layouts/admin', ['title' => $title, 'crumbs' => $crumbs ?? []]);
$keys = array_keys($columns);
$tones = [
    'green' => 'bg-[#E6F2EA] text-forest',
    'amber' => 'bg-amber/20 text-[#8A4B00]',
    'red' => 'bg-love/10 text-love',
    'grey' => 'bg-ink/[0.06] text-ink/70',
    'blue' => 'bg-[#E8EEF8] text-[#28457A]',
];
?>
<?= $this->partial('admin/partials/page-head', ['title' => $title, 'intro' => $intro ?? null, 'actions' => $actions ?? []]) ?>
<?= $this->partial('admin/partials/status') ?>
<?php if (! empty($notice)): ?><?= $this->partial('admin/partials/notice', $notice) ?><?php endif ?>

<div class="adm-card overflow-hidden">
    <?php if (! empty($tabs) || ! empty($search)): ?>
        <div class="flex flex-col gap-3 border-b border-ink/[0.07] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <?php if (! empty($tabs)): ?>
                <nav aria-label="Filter" class="-mx-1 flex gap-1 overflow-x-auto">
                    <?php foreach ($tabs as $tab): ?>
                        <a href="<?= e($tab['url']) ?>" class="inline-flex h-9 shrink-0 items-center gap-2 rounded-lg px-3 text-sm font-medium <?= $tab['active'] ? 'bg-ink text-cream' : 'text-ink/65 hover:bg-ink/5 hover:text-ink' ?>" <?= $tab['active'] ? 'aria-current="page"' : '' ?>>
                            <?= e($tab['label']) ?>
                            <?php if (isset($tab['count'])): ?><span class="rounded-full px-1.5 text-xs <?= $tab['active'] ? 'bg-cream/20' : 'bg-ink/[0.07]' ?>"><?= e($tab['count']) ?></span><?php endif ?>
                        </a>
                    <?php endforeach ?>
                </nav>
            <?php else: ?><span></span><?php endif ?>
            <?php if (! empty($search)): ?>
                <form method="get" class="relative sm:w-72" role="search">
                    <?php foreach ($_GET as $k => $v): if ($k === 'q' || $k === 'page' || ! is_string($v)) continue; ?>
                        <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                    <?php endforeach ?>
                    <label for="list-search" class="sr-only">Search</label>
                    <?= icon('search', 'pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink/40') ?>
                    <input id="list-search" type="search" name="q" value="<?= e($query ?? '') ?>" placeholder="Search" class="adm-input min-h-9 pl-9">
                </form>
            <?php endif ?>
        </div>
    <?php endif ?>

    <?php if ($rows === []): ?>
        <div class="flex flex-col items-center px-6 py-16 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-cream text-ink/40"><?= icon('layers', 'size-6') ?></span>
            <p class="mt-4 font-semibold"><?= e($empty ?? 'Nothing here yet.') ?></p>
            <?php if (! empty($actions)): ?>
                <a href="<?= e($actions[0][1]) ?>" class="adm-btn adm-btn-primary mt-5"><?= icon($actions[0][2] ?? 'plus', 'size-4') ?> <?= e($actions[0][0]) ?></a>
            <?php endif ?>
        </div>
    <?php else: ?>
        <div class="adm-table overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr>
                        <?php foreach ($columns as $heading): ?><th scope="col"><?= e($heading) ?></th><?php endforeach ?>
                        <?php if (! empty($rowLabel)): ?><th scope="col" class="w-px"><span class="sr-only">Actions</span></th><?php endif ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php foreach ($keys as $i => $key): ?>
                                <?php $cell = $row['cells'][$key] ?? '' ?>
                                <td data-label="<?= e($columns[$key]) ?>" class="<?= $i === 0 ? 'font-semibold text-ink' : 'text-ink/75' ?>">
                                    <?php if (is_array($cell) && isset($cell['image'])): ?>
                                        <?= media_img($cell['image'], '56px', 'size-12 rounded-lg object-cover ring-1 ring-ink/10', false, '') ?>
                                    <?php elseif (is_array($cell) && isset($cell['badge'])): ?>
                                        <span class="adm-badge <?= e($tones[$cell['tone'] ?? 'grey'] ?? $tones['grey']) ?>"><?= e($cell['badge']) ?></span>
                                    <?php elseif (is_array($cell) && isset($cell['text'])): ?>
                                        <span class="block"><?= e($cell['text']) ?></span>
                                        <?php if (! empty($cell['sub'])): ?><span class="block text-xs font-normal text-ink/55"><?= e($cell['sub']) ?></span><?php endif ?>
                                    <?php else: ?>
                                        <?= e($cell) ?>
                                    <?php endif ?>
                                </td>
                            <?php endforeach ?>
                            <?php if (! empty($rowLabel) && ! empty($row['url'])): ?>
                                <td class="text-right">
                                    <a href="<?= e($row['url']) ?>" class="adm-btn adm-btn-ghost min-h-8 px-3 text-xs"><?= e($rowLabel) ?></a>
                                </td>
                            <?php endif ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between gap-4 border-t border-ink/[0.07] px-4 py-3 text-sm text-ink/60">
            <span><?= e($total ?? count($rows)) ?> <?= ($total ?? count($rows)) === 1 ? 'item' : 'items' ?></span>
            <?php if (($pages ?? 1) > 1): ?>
                <span class="flex items-center gap-2">
                    <?php if ($page > 1): ?><a href="<?= e($baseUrl . (str_contains((string) $baseUrl, '?') ? '&' : '?') . 'page=' . ($page - 1)) ?>" class="adm-btn adm-btn-ghost min-h-8 px-3 text-xs">Previous</a><?php endif ?>
                    <span>Page <?= e($page) ?> of <?= e($pages) ?></span>
                    <?php if ($page < $pages): ?><a href="<?= e($baseUrl . (str_contains((string) $baseUrl, '?') ? '&' : '?') . 'page=' . ($page + 1)) ?>" class="adm-btn adm-btn-ghost min-h-8 px-3 text-xs">Next</a><?php endif ?>
                </span>
            <?php endif ?>
        </div>
    <?php endif ?>
</div>
