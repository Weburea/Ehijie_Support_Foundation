<?php
/** @var string $shareUrl Full address of the page. */
/** @var string $shareTitle */
$u = rawurlencode($shareUrl);
$t = rawurlencode($shareTitle);
?>
<div x-data="share" data-url="<?= e($shareUrl) ?>" data-title="<?= e($shareTitle) ?>">
    <h2 class="eyebrow text-ink/70">Share this page</h2>
    <ul class="mt-3 flex flex-wrap gap-2">
        <li><a href="https://wa.me/?text=<?= e($t . '%20' . $u) ?>" rel="noopener" class="btn min-h-11 bg-ink/5 px-4 hover:bg-ink/10"><?= icon('whatsapp', 'size-5') ?> WhatsApp</a></li>
        <li><a href="https://www.facebook.com/sharer/sharer.php?u=<?= e($u) ?>" rel="noopener" class="btn min-h-11 bg-ink/5 px-4 hover:bg-ink/10"><?= icon('facebook', 'size-5') ?> Facebook</a></li>
        <li><a href="https://x.com/intent/post?url=<?= e($u) ?>&amp;text=<?= e($t) ?>" rel="noopener" class="btn min-h-11 bg-ink/5 px-4 hover:bg-ink/10"><?= icon('x', 'size-5') ?> X</a></li>
        <li><a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= e($u) ?>" rel="noopener" class="btn min-h-11 bg-ink/5 px-4 hover:bg-ink/10"><?= icon('linkedin', 'size-5') ?> LinkedIn</a></li>
        <li x-cloak><button type="button" class="btn min-h-11 bg-ink/5 px-4 hover:bg-ink/10" @click="copy"><?= icon('link', 'size-5') ?> <span x-text="copyLabel">Copy link</span></button></li>
        <li x-cloak x-show="canShare"><button type="button" class="btn min-h-11 bg-ink/5 px-4 hover:bg-ink/10" @click="shareNative"><?= icon('share', 'size-5') ?> More</button></li>
    </ul>
</div>
