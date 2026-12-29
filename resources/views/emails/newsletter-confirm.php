<?php
/** @var string|null $name */
/** @var string $confirmUrl */
/** @var string $unsubscribeUrl */
?>
<p style="margin:0 0 16px;"><?= ! empty($name) ? 'Dear ' . e($name) . ',' : 'Hello,' ?></p>
<p style="margin:0 0 20px;">Thank you for signing up for news from the Ehijie Ebhodaghe Love Support Foundation. Please confirm your email address, so we know it was you.</p>
<p style="margin:0 0 24px;">
    <a href="<?= e($confirmUrl) ?>" style="display:inline-block;background:#B3261E;color:#FBF5EA;text-decoration:none;font-weight:bold;padding:14px 26px;border-radius:999px;">Confirm my subscription</a>
</p>
<p style="margin:0 0 20px;">We will send you news from our outreaches and the dates of upcoming events. You can leave at any time.</p>
<p style="margin:0;font-size:13px;color:#5a4f4b;">If you did not sign up, ignore this email and you will not hear from us again. To remove your address now, <a href="<?= e($unsubscribeUrl) ?>" style="color:#B3261E;">unsubscribe here</a>.</p>
