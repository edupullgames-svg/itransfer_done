<?php
/**
 * Broadcast Email Template
 * Used for admin broadcast messages to users
 */
$name = $name ?? 'User';
$title = $title ?? 'Notification';
$message = $message ?? '';
$timestamp = $timestamp ?? date('F j, Y g:i A');
?>
<div style="margin-bottom: 20px;">
    <p style="font-size: 16px; color: #374151;">Hi <strong><?= htmlspecialchars($name) ?></strong>,</p>
</div>

<div style="background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; padding: 25px; border-radius: 12px; margin: 20px 0;">
    <h2 style="margin: 0 0 10px 0; font-size: 22px;"><?= htmlspecialchars($title) ?></h2>
    <p style="margin: 0; font-size: 12px; opacity: 0.9;"><?= htmlspecialchars($timestamp) ?></p>
</div>

<div style="background: #f9fafb; border-radius: 12px; padding: 25px; margin: 20px 0; border: 1px solid #e5e7eb;">
    <p style="font-size: 15px; line-height: 1.8; color: #374151; margin: 0; white-space: pre-line;"><?= nl2br(htmlspecialchars($message)) ?></p>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com' ?>/dashboard" 
       style="display: inline-block; background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; padding: 14px 35px; border-radius: 10px; text-decoration: none; font-weight: bold; font-size: 14px;">
        Go to Dashboard
    </a>
</div>

<div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
    <p style="font-size: 14px; color: #6b7280; margin: 0;">
        This is an official notification from iTransfer Namibia. If you have questions, please contact us at 
        <a href="mailto:info@itransfernamibia.com" style="color: #3b82f6;">info@itransfernamibia.com</a>
    </p>
</div>
