<?php
/**
 * A reply from the team to someone who used a form on the website.
 *
 * @var string $name
 * @var string $body The team's reply, as typed.
 * @var string $sender The team member who wrote it.
 * @var string|null $original What the person sent, quoted below.
 * @var string $received When they sent it, such as "1 January 2027".
 * @var bool|null $canReply True when replies reach the team (the public email is set).
 */
?>
<p style="margin:0 0 16px;">Dear <?= e($name) ?>,</p>
<div style="margin:0 0 22px;"><?= nl2br(e($body)) ?></div>
<p style="margin:0 0 4px;">With love and gratitude,</p>
<p style="margin:0;font-weight:bold;"><?= e($sender) ?></p>
<p style="margin:0;color:#5a4f4b;">For the Ehijie Ebhodaghe Love Support Foundation</p>
<?php if (! empty($original)): ?>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:26px 0 0;">
        <tr>
            <td style="padding:14px 16px;border-left:4px solid #eadfcd;background:#FBF5EA;font-size:14px;line-height:1.6;color:#5a4f4b;">
                <p style="margin:0 0 6px;font-weight:bold;color:#1A1412;">You wrote on <?= e($received) ?>:</p>
                <?= nl2br(e($original)) ?>
            </td>
        </tr>
    </table>
<?php endif ?>
<?php if (! empty($canReply)): ?>
    <p style="margin:20px 0 0;font-size:13px;color:#5a4f4b;">You can reply to this email to answer us.</p>
<?php endif ?>
