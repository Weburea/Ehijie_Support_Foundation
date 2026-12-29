<?php
/** @var string $subject */
/** @var string $content HTML from the email's own view. */
?>
<!doctype html>
<html lang="en-NG">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($subject) ?></title>
</head>
<body style="margin:0;padding:0;background:#FBF5EA;font-family:Arial,Helvetica,sans-serif;color:#1A1412;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FBF5EA;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFDF8;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="background:#0F4A33;padding:24px 28px;color:#FBF5EA;">
                            <p style="margin:0;font-size:18px;font-weight:bold;">Ehijie Ebhodaghe Love Support Foundation</p>
                            <p style="margin:6px 0 0;font-size:14px;color:#F7A12E;"><?= e(config('seo.slogan')) ?></p>
                        </td>
                    </tr>
                    <tr><td style="height:6px;background:#F7A12E;font-size:0;line-height:0;">&nbsp;</td></tr>
                    <tr>
                        <td style="padding:28px;font-size:16px;line-height:1.6;">
                            <?= $content ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 28px;background:#1A1412;color:#FBF5EA;font-size:13px;line-height:1.5;">
                            <p style="margin:0;">Ehijie Ebhodaghe Love Support Foundation</p>
                            <p style="margin:4px 0 0;"><a href="<?= e(url('/')) ?>" style="color:#F7A12E;"><?= e(preg_replace('#^https?://#', '', url('/'))) ?></a></p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
