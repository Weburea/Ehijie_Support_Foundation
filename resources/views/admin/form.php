<?php
/**
 * The shared form screen. Every admin menu uses it.
 * Fields are grouped in sections: a title and note on the left, the fields in a card on the right.
 * A section with 'kind' => 'seo' (Search and sharing) is optional: it is set apart
 * below the others, folded, with a preview of the Google result.
 *
 * @var Core\View $this
 * @var string $title
 * @var string|null $intro
 * @var array{0: string, 1: string}|null $back
 * @var string $action
 * @var string $submit
 * @var bool|null $multipart
 * @var list<array<string, mixed>>|null $fields A single section with no title.
 * @var list<array{title: string, description?: string, fields: list<array<string, mixed>>, kind?: string, preview?: array<string, string>}>|null $sections
 * @var array{0: string, 1: array<string, mixed>}|null $extra A view shown after the form, with its data.
 * @var list<array{0: string, 1: string}>|null $crumbs
 * @var string|null $viewUrl Where the item shows on the website.
 */
$this->extend('layouts/admin', ['title' => $title, 'crumbs' => $crumbs ?? []]);
$sections ??= [['title' => '', 'fields' => $fields ?? []]];

// Every field, including those inside rows.
$allFields = [];
foreach ($sections as $section) {
    foreach ($section['fields'] as $field) {
        array_push($allFields, ...(($field['type'] ?? '') === 'row' ? $field['fields'] : [$field]));
    }
}
// A photo picker can also take a photo from the computer, so the form must carry files.
foreach ($allFields as $field) {
    if (in_array($field['type'] ?? '', ['media', 'media-multi', 'file'], true)) {
        $multipart = true;
    }
}
$fieldName = static fn (array $field): string => str_replace('[]', '', (string) ($field['name'] ?? ''));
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
            <?php if (($section['kind'] ?? '') === 'seo'): ?>
                <?php
                $values = [];
                $open = false;
                foreach ($section['fields'] as $field) {
                    $values[$fieldName($field)] = old($fieldName($field), (string) ($field['value'] ?? ''));
                    $open = $open || $values[$fieldName($field)] !== '' || error($fieldName($field)) !== '';
                }
                $preview = $section['preview'] ?? [];
                $site = (string) config('seo.site_name');
                $name = ($values['seo_title'] ?? '') !== '' ? $values['seo_title'] : (string) ($preview['title'] ?? '');
                $text = ($values['seo_description'] ?? '') !== '' ? $values['seo_description'] : (string) ($preview['description'] ?? '');
                ?>
                <div class="flex items-center gap-3 pt-4 text-xs font-bold uppercase tracking-wider text-ink/45" aria-hidden="true">
                    <span class="h-px flex-1 bg-ink/10"></span>Optional: you can skip this<span class="h-px flex-1 bg-ink/10"></span>
                </div>
                <details class="adm-extra group" <?= $open ? 'open' : '' ?> x-data="seoPreview"
                         data-site="<?= e($site) ?>" data-title="<?= e((string) ($preview['title'] ?? '')) ?>" data-description="<?= e((string) ($preview['description'] ?? '')) ?>">
                    <summary class="flex cursor-pointer list-none items-center gap-4 p-5 sm:p-6 [&::-webkit-details-marker]:hidden">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white shadow-sm ring-1 ring-[#3A62A8]/20"><?= icon('search', 'size-5 text-[#3A62A8]') ?></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="adm-subtitle"><?= e($section['title']) ?></span>
                                <span class="adm-badge bg-[#E8EEF8] text-[#28457A]">Optional</span>
                            </span>
                            <?php if (! empty($section['description'])): ?><span class="mt-1 block text-sm text-ink/60"><?= e($section['description']) ?></span><?php endif ?>
                        </span>
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white ring-1 ring-ink/10 transition-transform group-open:rotate-180"><?= icon('chevron-down', 'size-4') ?></span>
                    </summary>
                    <div class="grid gap-6 border-t border-dashed border-[#3A62A8]/25 p-5 sm:p-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
                        <div class="grid min-w-0 content-start gap-5">
                            <?php foreach ($section['fields'] as $field): ?><?= $this->partial('admin/partials/field', $field) ?><?php endforeach ?>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-ink/50">Preview on Google</p>
                            <div class="mt-2 rounded-xl bg-white p-4 shadow-sm ring-1 ring-ink/10">
                                <div class="flex items-center gap-2.5">
                                    <img src="<?= e(asset('assets/brand/logo-96.webp')) ?>" alt="" width="28" height="28" class="size-7 rounded-full bg-cream object-contain ring-1 ring-ink/10">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm text-[#202124]"><?= e($site) ?></span>
                                        <span class="block truncate text-xs text-[#4d5156]"><?= e((string) ($preview['url'] ?? url('/'))) ?></span>
                                    </span>
                                </div>
                                <p class="mt-2 line-clamp-2 text-lg leading-snug text-[#1a0dab]" x-text="title"><?= e($name !== '' ? $name . ' | ' . $site : $site) ?></p>
                                <p class="mt-1 line-clamp-3 text-sm leading-relaxed text-[#4d5156]" x-text="description"><?= e($text !== '' ? $text : 'Google will choose some text from the page.') ?></p>
                            </div>
                            <p class="mt-2 text-xs text-ink/55">Google may show it a little differently. Empty boxes use the title and summary above.</p>
                        </div>
                    </div>
                </details>
                <?php continue ?>
            <?php endif ?>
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
