<?php
/**
 * The shared form screen. Every admin menu uses it.
 * Fields are grouped in sections: a title and note on the left, the fields in a card on the right.
 *
 * @var Core\View $this
 * @var string $title
 * @var string|null $intro
 * @var array{0: string, 1: string}|null $back
 * @var string $action
 * @var string $submit
 * @var bool|null $multipart
 * @var list<array<string, mixed>>|null $fields A single section with no title.
 * @var list<array{title: string, description?: string, fields: list<array<string, mixed>>}>|null $sections
 * @var array{0: string, 1: array<string, mixed>}|null $extra A view shown after the form, with its data.
 * @var list<array{0: string, 1: string}>|null $crumbs
 * @var string|null $viewUrl Where the item shows on the website.
 */
$this->extend('layouts/admin', ['title' => $title, 'crumbs' => $crumbs ?? []]);
$sections ??= [['title' => '', 'fields' => $fields ?? []]];
?>
<?= $this->partial('admin/partials/page-head', [
    'title' => $title,
    'intro' => $intro ?? null,
    'back' => $back ?? null,
    'actions' => array_merge($headActions ?? [], ! empty($viewUrl) ? [['View on website', $viewUrl, 'external', 'ghost']] : []),
]) ?>
<?= $this->partial('admin/partials/status') ?>

<form method="post" action="<?= e($action) ?>" novalidate <?= ! empty($multipart) ? 'enctype="multipart/form-data"' : '' ?>>
    <?= csrf_field() ?>
    <div class="space-y-6">
        <?php foreach ($sections as $section): ?>
            <div class="grid grid-cols-1 gap-4 <?= $section['title'] !== '' ? 'lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-8' : '' ?>">
                <?php if ($section['title'] !== ''): ?>
                    <div class="pt-1">
                        <h2 class="adm-subtitle"><?= e($section['title']) ?></h2>
                        <?php if (! empty($section['description'])): ?><p class="mt-1 text-sm text-ink/60"><?= e($section['description']) ?></p><?php endif ?>
                    </div>
                <?php endif ?>
                <div class="adm-card grid min-w-0 grid-cols-1 gap-5 p-5 sm:p-6 <?= $section['title'] === '' ? 'max-w-3xl' : '' ?>">
                    <?php foreach ($section['fields'] as $field): ?>
                        <?php if (($field['type'] ?? '') === 'row'): ?>
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <?php foreach ($field['fields'] as $inner): ?><?= $this->partial('admin/partials/field', $inner) ?><?php endforeach ?>
                            </div>
                        <?php else: ?>
                            <?= $this->partial('admin/partials/field', $field) ?>
                        <?php endif ?>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endforeach ?>
    </div>

    <div class="mt-6 flex flex-wrap items-center gap-3 <?= count($sections) > 1 || $sections[0]['title'] !== '' ? 'lg:pl-[18rem]' : '' ?>">
        <button type="submit" class="adm-btn adm-btn-primary"><?= icon('check', 'size-4') ?> <?= e($submit) ?></button>
        <?php if (! empty($back)): ?><a href="<?= e($back[0]) ?>" class="adm-btn adm-btn-ghost">Cancel</a><?php endif ?>
    </div>
</form>

<?php if (! empty($extra)): ?>
    <div class="mt-10"><?= $this->partial($extra[0], $extra[1]) ?></div>
<?php endif ?>
