<?php
/** @var string $name */
/** @var string $intro */
/** @var array<string, string> $rows */
/** @var string|null $confirmUrl Set when they ticked "also send me news" on the form. */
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
<?php if (! empty($confirmUrl)): ?>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 22px;">
        <tr>
            <td style="padding:18px 20px;border-radius:14px;background:#FBF5EA;">
                <p style="margin:0 0 6px;font-weight:bold;">You also asked for our news by email</p>
                <p style="margin:0 0 14px;">Please confirm, so we know this address is yours. Until then, we send you nothing else.</p>
                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="border-radius:999px;background:#B3261E;">
                            <a href="<?= e($confirmUrl) ?>" style="display:inline-block;padding:11px 22px;font-size:15px;font-weight:bold;color:#FFFFFF;text-decoration:none;border-radius:999px;">Yes, send me news</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
<?php endif ?>
<p style="margin:0 0 4px;">With love and gratitude,</p>
<p style="margin:0;font-weight:bold;">The Ehijie Ebhodaghe Love Support Foundation team</p>
<p style="margin:20px 0 0;font-size:13px;color:#5a4f4b;">You are receiving this email because you used a form on our website. If this was not you, you can ignore it.</p>
