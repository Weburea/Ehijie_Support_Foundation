<?php
/** @var string $heading */
/** @var string $type */
/** @var int $submission */
/** @var array<string, string> $rows */
?>
<h1 style="margin:0 0 8px;font-size:22px;"><?= e($heading) ?></h1>
<p style="margin:0 0 20px;color:#5a4f4b;"><?= e($type) ?> · entry number <?= e($submission) ?> · <?= e(date('j F Y, g:i a')) ?></p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
    <?php foreach ($rows as $label => $value): ?>
        <tr>
            <td style="padding:10px 12px 10px 0;border-bottom:1px solid #eadfcd;vertical-align:top;font-weight:bold;width:34%;"><?= e($label) ?></td>
            <td style="padding:10px 0;border-bottom:1px solid #eadfcd;vertical-align:top;"><?= nl2br(e($value)) ?></td>
        </tr>
    <?php endforeach ?>
</table>
<p style="margin:20px 0 0;color:#5a4f4b;font-size:14px;">This entry is saved in the website inbox. Reply to the visitor directly from your own email.</p>
