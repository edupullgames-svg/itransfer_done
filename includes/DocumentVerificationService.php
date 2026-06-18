<?php
/**
 * Document Verification Service
 * Handles document verification workflow for admin
 */

class DocumentVerificationService {
    private $pdo;
    private $activityLogger;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->activityLogger = new AdminActivityLogger($pdo);
    }
    
    /**
     * Get all documents for a user
     */
    public function getUserDocuments($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    f.*,
                    u.name as verified_by_name
                FROM files f
                LEFT JOIN users u ON f.verified_by = u.id
                WHERE f.user_id = ?
                ORDER BY f.created_at DESC
            ");
            $stmt->execute([$userId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("DocumentVerificationService::getUserDocuments Error: " . $e->getMessage());
            throw new Exception("Failed to fetch documents");
        }
    }
    
    /**
     * Verify a document
     */
    public function verifyDocument($documentId, $adminId) {
        $this->pdo->beginTransaction();
        
        try {
            $stmt = $this->pdo->prepare("
                UPDATE files 
                SET verification_status = 'verified',
                    verified_by = ?,
                    verified_at = NOW(),
                    rejection_reason = NULL
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $documentId]);
            
            // Get document info for logging
            $stmt = $this->pdo->prepare("
                SELECT user_id, original_name FROM files WHERE id = ?
            ");
            $stmt->execute([$documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Log activity
            $this->activityLogger->log(
                $adminId,
                $doc['user_id'],
                'document_verified',
                'file',
                $documentId,
                "Verified document: {$doc['original_name']}"
            );
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'Document verified'];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("DocumentVerificationService::verifyDocument Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Reject a document
     */
    public function rejectDocument($documentId, $reason, $adminId) {
        $this->pdo->beginTransaction();
        
        try {
            $stmt = $this->pdo->prepare("
                UPDATE files 
                SET verification_status = 'rejected',
                    verified_by = ?,
                    verified_at = NOW(),
                    rejection_reason = ?
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $reason, $documentId]);
            
            // Get document info for logging
            $stmt = $this->pdo->prepare("
                SELECT user_id, original_name FROM files WHERE id = ?
            ");
            $stmt->execute([$documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Log activity
            $this->activityLogger->log(
                $adminId,
                $doc['user_id'],
                'document_rejected',
                'file',
                $documentId,
                "Rejected document: {$doc['original_name']} - Reason: $reason"
            );
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'Document rejected'];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("DocumentVerificationService::rejectDocument Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Delete a document
     */
    public function deleteDocument($documentId, $adminId) {
        $this->pdo->beginTransaction();
        
        try {
            // Get document info before deletion
            $stmt = $this->pdo->prepare("
                SELECT user_id, original_name, file_path FROM files WHERE id = ?
            ");
            $stmt->execute([$documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$doc) {
                throw new Exception("Document not found");
            }
            
            // Delete from database
            $stmt = $this->pdo->prepare("DELETE FROM files WHERE id = ?");
            $stmt->execute([$documentId]);
            
            // Delete physical file
            $filePath = __DIR__ . '/../' . $doc['file_path'];
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
            
            // Log activity
            $this->activityLogger->log(
                $adminId,
                $doc['user_id'],
                'document_deleted',
                'file',
                $documentId,
                "Deleted document: {$doc['original_name']}"
            );
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'Document deleted'];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("DocumentVerificationService::deleteDocument Error: " . $e->getMessage());
            throw $e;
        }
    }
}
