<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

try {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $adminId = Auth::user()['id'];
    $draftData = [
        'company_name' => $_POST['company_name'] ?? '',
        'title' => $_POST['title'] ?? '',
        'placement' => $_POST['placement'] ?? '',
        'is_sponsored' => (int)($_POST['is_sponsored'] ?? 0),
        'duration_days' => (int)($_POST['duration_days'] ?? 30),
        'start_date' => $_POST['start_date'] ?? '',
        'contact_email' => $_POST['contact_email'] ?? '',
        'target_url' => $_POST['target_url'] ?? ''
    ];

    // Check if draft exists for this admin
    $stmt = $pdo->prepare("SELECT id FROM advert_drafts WHERE admin_id = ? ORDER BY updated_at DESC LIMIT 1");
    $stmt->execute([$adminId]);
    $existingDraft = $stmt->fetch();

    if ($existingDraft) {
        // Update existing draft
        $stmt = $pdo->prepare("UPDATE advert_drafts SET draft_data = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([json_encode($draftData), $existingDraft['id']]);
        $draftId = $existingDraft['id'];
    } else {
        // Create new draft
        $stmt = $pdo->prepare("INSERT INTO advert_drafts (admin_id, draft_data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
        $stmt->execute([$adminId, json_encode($draftData)]);
        $draftId = $pdo->lastInsertId();
    }

    echo json_encode(['success' => true, 'message' => 'Draft saved', 'draft_id' => $draftId]);

} catch (Exception $e) {
    error_log("Draft save error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save draft']);
}
