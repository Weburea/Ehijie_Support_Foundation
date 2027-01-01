<?php
/**
 * A newsletter written in the admin and sent to confirmed subscribers.
 *
 * @var string|null $name The subscriber's name, if they gave one.
 * @var string $body HTML from the admin's editor, already styled for email.
 * @var string|null $buttonLabel
 * @var string|null $buttonUrl
 */
?>
<p style="margin:0 0 16px;"><?= ! empty($name) ? 'Dear ' . e($name) . ',' : 'Hello,' ?></p>
<?= $body ?>
<?php if (! empty($buttonLabel) && ! empty($buttonUrl)): ?>
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px;">
        <tr>
            <td style="border-radius:999px;background:#B3261E;">
                <a href="<?= e($buttonUrl) ?>" style="display:inline-block;padding:13px 26px;font-size:16px;font-weight:bold;color:#FFFFFF;text-decoration:none;border-radius:999px;"><?= e($buttonLabel) ?></a>
            </td>
        </tr>
    </table>
<?php endif ?>
<p style="margin:0 0 4px;">With love and gratitude,</p>
<p style="margin:0;font-weight:bold;">The Ehijie Ebhodaghe Love Support Foundation team</p>
