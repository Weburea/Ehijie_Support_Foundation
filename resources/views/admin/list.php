<?php
/**
 * The shared list screen. Every admin menu uses it.
 * A table on larger screens; each row becomes a card on phones.
 *
 * @var Core\View $this
 * @var string $title
 * @var string|null $intro
 * @var list<array{0: string, 1: string}>|null $actions Label and address of buttons at the top.
 * @var array<string, string> $columns Key => heading.
 * @var list<array{cells: array<string, mixed>, url?: string}> $rows A cell is text, or ['image' => media row].
 * @var string|null $empty
 * @var string|null $rowLabel Text of each row's link, such as "Edit".
 * @var int|null $page
 * @var int|null $pages
 * @var string|null $baseUrl
 */
$this->extend('layouts/admin', ['title' => $title]);
$keys = array_keys($columns);
?>
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="heading-section"><?= e($title) ?></h1>
        <?php if (! empty($intro)): ?><p class="mt-2 max-w-prose text-ink/75"><?= e($intro) ?></p><?php endif ?>
    </div>
    <?php if (! empty($actions)): ?>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($actions as [$label, $href]): ?>
                <a href="<?= e($href) ?>" class="btn btn-primary">+ <?= e($label) ?></a>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>

<div class="mt-8"><?= $this->partial('admin/partials/status') ?></div>

<?php if ($rows === []): ?>
    <div class="rounded-card border border-dashed border-ink/25 bg-paper p-10 text-center">
        <p class="text-lg"><?= e($empty ?? 'Nothing here yet.') ?></p>
    </div>
<?php else: ?>
    <div class="admin-table overflow-hidden rounded-card bg-paper shadow-[0_0_0_1px_rgb(26_20_18/0.08)]">
        <table class="w-full text-left">
            <thead class="bg-ink/5 text-sm">
                <tr>
                    <?php foreach ($columns as $heading): ?>
                        <th scope="col" class="px-5 py-3 font-bold"><?= e($heading) ?></th>
                    <?php endforeach ?>
                    <?php if (! empty($rowLabel)): ?><th scope="col" class="px-5 py-3"><span class="sr-only">Actions</span></th><?php endif ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink/10">
                <?php foreach ($rows as $row): ?>
                    <tr class="align-top">
                        <?php foreach ($keys as $i => $key): ?>
                            <?php $cell = $row['cells'][$key] ?? '' ?>
                            <td class="px-5 py-4 <?= $i === 0 ? 'font-semibold' : 'text-ink/80' ?>" data-label="<?= e($columns[$key]) ?>">
                                <?php if (is_array($cell) && isset($cell['image'])): ?>
                                    <?= media_img($cell['image'], '96px', 'size-16 rounded-lg object-cover sm:size-20', false, '') ?>
                                <?php else: ?>
                                    <?= e($cell) ?>
                                <?php endif ?>
                            </td>
                        <?php endforeach ?>
                        <?php if (! empty($rowLabel) && ! empty($row['url'])): ?>
                            <td class="px-5 py-4 text-right">
                                <a href="<?= e($row['url']) ?>" class="inline-flex min-h-11 items-center gap-1 rounded-full bg-ink/5 px-4 font-semibold hover:bg-ink/10"><?= e($rowLabel) ?> <?= icon('arrow-right', 'size-4') ?></a>
                            </td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <?php if (($pages ?? 1) > 1): ?>
        <nav aria-label="Pages" class="mt-6 flex items-center justify-between">
            <?php if ($page > 1): ?><a href="<?= e($baseUrl . '?page=' . ($page - 1)) ?>" class="link-arrow"><?= icon('arrow-left', 'size-5') ?> Newer</a><?php else: ?><span></span><?php endif ?>
            <span class="text-ink/70">Page <?= e($page) ?> of <?= e($pages) ?></span>
            <?php if ($page < $pages): ?><a href="<?= e($baseUrl . '?page=' . ($page + 1)) ?>" class="link-arrow">Older <?= icon('arrow-right', 'size-5') ?></a><?php else: ?><span></span><?php endif ?>
        </nav>
    <?php endif ?>
<?php endif ?>
