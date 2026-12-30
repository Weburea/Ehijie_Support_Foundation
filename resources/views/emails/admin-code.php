<?php
/** @var string $name */
/** @var string $code */
/** @var int $minutes */
?>
<p style="margin:0 0 16px;">Hello <?= e($name) ?>,</p>
<p style="margin:0 0 20px;">Use this code to finish signing in to the website admin:</p>
<p style="margin:0 0 20px;">
    <span style="display:inline-block;background:#1A1412;color:#FBF5EA;font-family:Consolas,Menlo,monospace;font-size:30px;font-weight:bold;letter-spacing:8px;padding:14px 24px;border-radius:12px;"><?= e($code) ?></span>
</p>
<p style="margin:0 0 20px;">It works for <?= e($minutes) ?> minutes, and only once.</p>
<p style="margin:0;font-size:13px;color:#5a4f4b;">If you did not try to sign in, someone may know your password. Change it under My account, or ask an Owner to reset it.</p>
