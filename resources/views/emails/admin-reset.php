<?php
/** @var string $name */
/** @var string $url */
/** @var int $minutes */
?>
<p style="margin:0 0 16px;">Hello <?= e($name) ?>,</p>
<p style="margin:0 0 22px;">Someone asked to reset the password for your website admin account. If it was you, choose a new password here:</p>
<p style="margin:0 0 22px;">
    <a href="<?= e($url) ?>" style="display:inline-block;background:#B3261E;color:#FFFFFF;text-decoration:none;font-weight:bold;padding:14px 28px;border-radius:999px;">Choose a new password</a>
</p>
<p style="margin:0 0 20px;">The link works for <?= e($minutes) ?> minutes, and only once.</p>
<p style="margin:0;font-size:13px;color:#6b605b;">If you did not ask for this, you can ignore this email. Your password stays the same.</p>
