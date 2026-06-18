<?php
require_once __DIR__ . '/../config.php';

class FileService {
    private $pdo;
    private $uploadDir;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->uploadDir = __DIR__ . '/../uploads/';
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0777, true);
        }
    }

    public function uploadFile($file, $userId) {
        $filename = uniqid() . '_' . basename($file['name']);
        $targetPath = $this->uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            try {
                $stmt = $this->pdo->prepare("INSERT INTO files (user_id, filename, original_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$userId, $filename, $file['name'], 'uploads/' . $filename, $file['type'], $file['size']]);
                
                return [
                    'success' => true,
                    'file_id' => $this->pdo->lastInsertId(),
                    'file_path' => 'uploads/' . $filename
                ];
            } catch (PDOException $e) {
                return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
            }
        }

        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }

    public function uploadVerificationDocument($userId, $documentType, $file) {
        // Validate file type
        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($file['type'], $allowedTypes)) {
            return ['success' => false, 'message' => 'Invalid file type. Only PDF, JPG, and PNG are allowed.'];
        }

        // Validate file size (5MB max)
        if ($file['size'] > 5 * 1024 * 1024) {
            return ['success' => false, 'message' => 'File size exceeds 5MB limit.'];
        }

        $filename = $userId . '_' . $documentType . '_' . time() . '_' . basename($file['name']);
        $targetPath = $this->uploadDir . 'verification/' . $filename;
        
        // Create verification subdirectory if it doesn't exist
        if (!file_exists($this->uploadDir . 'verification/')) {
            mkdir($this->uploadDir . 'verification/', 0777, true);
        }

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            try {
                $stmt = $this->pdo->prepare("
                    INSERT INTO verification_documents (user_id, document_type, filename, file_path, file_size) 
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                        filename = VALUES(filename),
                        file_path = VALUES(file_path),
                        file_size = VALUES(file_size),
                        uploaded_at = NOW()
                ");
                $stmt->execute([
                    $userId, 
                    $documentType, 
                    $filename, 
                    'uploads/verification/' . $filename, 
                    $file['size']
                ]);
                
                return [
                    'success' => true,
                    'file_path' => 'uploads/verification/' . $filename
                ];
            } catch (PDOException $e) {
                return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
            }
        }

        return ['success' => false, 'message' => 'Failed to upload file'];
    }

    public function getUserFiles($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM files WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
