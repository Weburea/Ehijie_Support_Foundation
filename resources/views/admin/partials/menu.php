<?php
/** @var list<array{label: string, path: string, icon: string, roles: list<string>}> $menu */
/** @var string $admin */
/** @var callable(string): bool $isCurrent */
/** @var array<string, mixed> $user */

use App\Models\User;
?>
<nav aria-label="Admin" class="flex flex-1 flex-col px-3 pb-6 pt-4">
    <ul class="space-y-1">
        <?php foreach ($menu as $item): ?>
            <?php $current = $isCurrent($item['path']) ?>
            <li>
                <a href="<?= e(url($admin . ($item['path'] !== '' ? '/' . $item['path'] : ''))) ?>"
                   class="flex min-h-12 items-center gap-3 rounded-xl px-4 font-semibold <?= $current ? 'bg-amber text-ink' : 'text-cream/85 hover:bg-cream/10 hover:text-cream' ?>"
                   <?= $current ? 'aria-current="page"' : '' ?>>
                    <?= e($item['label']) ?>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
    <div class="mt-auto border-t border-cream/15 px-4 pt-5">
        <p class="font-semibold"><?= e($user['name']) ?></p>
        <p class="text-sm text-cream/70"><?= e(User::ROLES[$user['role']] ?? $user['role']) ?></p>
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="<?= e(url('/')) ?>" class="inline-flex min-h-11 items-center rounded-full bg-cream/10 px-4 text-sm font-semibold hover:bg-cream/20">View website</a>
            <form method="post" action="<?= e(url($admin . '/logout')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-cream/10 px-4 text-sm font-semibold hover:bg-cream/20">Sign out</button>
            </form>
        </div>
    </div>
</nav>
