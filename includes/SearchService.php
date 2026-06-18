<?php
class SearchService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function saveSearch($userId, $name, $criteria, $emailAlerts = 1) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO saved_searches (user_id, name, criteria, email_alerts) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId, 
                $name, 
                json_encode($criteria), 
                $emailAlerts
            ]);
            return ['success' => true, 'id' => $this->pdo->lastInsertId()];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function getSavedSearches($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM saved_searches WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteSearch($searchId, $userId) {
        $stmt = $this->pdo->prepare("DELETE FROM saved_searches WHERE id = ? AND user_id = ?");
        $stmt->execute([$searchId, $userId]);
        return ['success' => $stmt->rowCount() > 0];
    }

    public function toggleAlerts($searchId, $userId, $status) {
        $stmt = $this->pdo->prepare("UPDATE saved_searches SET email_alerts = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$status, $searchId, $userId]);
        return ['success' => $stmt->rowCount() > 0];
    }
}
?>
