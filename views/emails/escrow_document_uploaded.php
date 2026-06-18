<?php 
/**
 * Email Template: Escrow Document Uploaded
 * Sent when a party uploads a document to the escrow
 */
?>

<h2 style="color: #1e3a8a; font-size: 24px; margin-bottom: 20px;">New Document Uploaded</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p><?= htmlspecialchars($uploader_name) ?> has uploaded a new document to your escrow transaction.</p>

<div style="background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); padding: 25px; border-radius: 12px; margin: 25px 0;">
    <div style="display: flex; align-items: center; gap: 15px;">
        <div style="font-size: 40px;">&#128196;</div>
        <div>
            <h3 style="color: #1565c0; margin: 0; font-size: 18px;"><?= htmlspecialchars($document_title ?: 'Document') ?></h3>
            <p style="color: #1976d2; margin: 5px 0 0 0; font-size: 14px;">Type: <?= ucfirst(str_replace('_', ' ', $document_type)) ?></p>
        </div>
    </div>
</div>

<div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin: 25px 0;">
    <h4 style="color: #1a1a2e; margin: 0 0 15px 0;">Escrow Details</h4>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; color: #666;">Reference:</td>
            <td style="padding: 8px 0; font-weight: bold;"><?= htmlspecialchars($reference) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #666;">Uploaded By:</td>
            <td style="padding: 8px 0;"><?= htmlspecialchars($uploader_name) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #666;">Uploaded At:</td>
            <td style="padding: 8px 0;"><?= date('F j, Y \a\t g:i A') ?></td>
        </tr>
    </table>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/dashboard/escrow/<?= $escrow_id ?>" 
       style="display: inline-block; background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: white; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px;">
        View Document
    </a>
</div>

<p style="color: #666; font-size: 14px;">Please review the uploaded document and continue with the transfer process.</p>
