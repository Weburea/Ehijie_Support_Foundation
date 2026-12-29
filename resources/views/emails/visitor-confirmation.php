<?php
/** @var string $name */
/** @var string $intro */
/** @var array<string, string> $rows */
?>
<p style="margin:0 0 16px;">Dear <?= e($name) ?>,</p>
<p style="margin:0 0 20px;"><?= e($intro) ?></p>
<?php if ($rows !== []): ?>
    <p style="margin:0 0 8px;font-weight:bold;">What you sent us</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 20px;">
        <?php foreach ($rows as $label => $value): ?>
            <tr>
                <td style="padding:8px 12px 8px 0;border-bottom:1px solid #eadfcd;vertical-align:top;font-weight:bold;width:38%;"><?= e($label) ?></td>
                <td style="padding:8px 0;border-bottom:1px solid #eadfcd;vertical-align:top;"><?= nl2br(e($value)) ?></td>
            </tr>
        <?php endforeach ?>
    </table>
<?php endif ?>
<p style="margin:0 0 4px;">With love and gratitude,</p>
<p style="margin:0;font-weight:bold;">The Ehijie Ebhodaghe Love Support Foundation team</p>
<p style="margin:20px 0 0;font-size:13px;color:#5a4f4b;">You are receiving this email because you used a form on our website. If this was not you, you can ignore it.</p>
