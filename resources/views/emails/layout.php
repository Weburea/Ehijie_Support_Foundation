<?php
/**
 * The branded wrapper for every email. Images use cid: names; the Mailer attaches
 * them to the email so they show without loading anything from the internet.
 *
 * @var string $subject
 * @var string $content HTML from the email's own view.
 * @var string|null $unsubscribeUrl For newsletters: the reader's own unsubscribe page.
 */
$site = rtrim(url('/'), '/');
$siteLabel = (string) preg_replace('#^https?://#', '', $site);
$address = setting('address');
?>
<!doctype html>
<html lang="en-NG">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($subject) ?></title>
</head>
<body style="margin:0;padding:0;background:#F4EFE6;font-family:'Segoe UI',Arial,Helvetica,sans-serif;color:#1A1412;-webkit-text-size-adjust:100%;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;"><?= e($subject) ?></div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#F4EFE6;">
        <tr>
            <td align="center" style="padding:28px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#FFFFFF;border-radius:18px;overflow:hidden;box-shadow:0 10px 30px rgba(26,20,18,0.08);">

                    <?php // Header: logo, name and slogan on ink, then the strip pattern ?>
                    <tr>
                        <td style="background:#1A1412;padding:22px 28px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="padding-right:14px;vertical-align:middle;">
                                        <img src="cid:logo" width="56" height="56" alt="" style="display:block;width:56px;height:56px;border:0;">
                                    </td>
                                    <td style="vertical-align:middle;">
                                        <p style="margin:0;font-size:17px;font-weight:bold;line-height:1.3;color:#FBF5EA;">Ehijie Ebhodaghe Love Support Foundation</p>
                                        <p style="margin:3px 0 0;font-size:13px;color:#F7A12E;"><?= e(config('seo.slogan')) ?></p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#1A1412;line-height:0;font-size:0;">
                            <img src="cid:strip" width="600" height="12" alt="" style="display:block;width:100%;max-width:600px;height:12px;border:0;">
                        </td>
                    </tr>

                    <?php // Message ?>
                    <tr>
                        <td style="padding:34px 32px 30px;font-size:16px;line-height:1.65;color:#1A1412;">
                            <?= $content ?>
                        </td>
                    </tr>

                    <?php // Footer: strip, then the green medallion cloth ?>
                    <tr>
                        <td style="background:#1A1412;line-height:0;font-size:0;">
                            <img src="cid:strip" width="600" height="12" alt="" style="display:block;width:100%;max-width:600px;height:12px;border:0;">
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#0F4A33;line-height:0;font-size:0;">
                            <img src="cid:medallion" width="600" height="100" alt="" style="display:block;width:100%;max-width:600px;height:auto;border:0;">
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#0F4A33;padding:6px 32px 28px;color:#FBF5EA;font-size:13px;line-height:1.6;">
                            <p style="margin:0;font-size:15px;font-weight:bold;">Love in action. Hope for humanity.</p>
                            <p style="margin:6px 0 14px;color:rgba(251,245,234,0.8);">
                                <a href="<?= e($site) ?>" style="color:#F7A12E;text-decoration:none;font-weight:bold;"><?= e($siteLabel) ?></a>
                                &nbsp;·&nbsp; <a href="<?= e(url('/contact')) ?>" style="color:#FBF5EA;text-decoration:underline;">Contact us</a>
                                &nbsp;·&nbsp; <a href="<?= e(url('/privacy')) ?>" style="color:#FBF5EA;text-decoration:underline;">Privacy</a>
                            </p>
                            <?php if ($address !== ''): ?>
                                <p style="margin:0;color:rgba(251,245,234,0.65);font-size:12px;"><?= e($address) ?></p>
                            <?php endif ?>
                            <?php if (! empty($unsubscribeUrl)): ?>
                                <p style="margin:14px 0 0;color:rgba(251,245,234,0.75);font-size:12px;">
                                    You receive this email because you asked for news from the foundation.
                                    <a href="<?= e($unsubscribeUrl) ?>" style="color:#F7A12E;text-decoration:underline;font-weight:bold;">Unsubscribe</a>
                                </p>
                            <?php endif ?>
                        </td>
                    </tr>
                </table>
                <p style="margin:16px 0 0;font-size:12px;color:#8A7F7A;">© <?= e(date('Y')) ?> Ehijie Ebhodaghe Love Support Foundation</p>
            </td>
        </tr>
    </table>
</body>
</html>
