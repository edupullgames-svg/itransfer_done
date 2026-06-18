<?php

class Cache {
    private $pdo;
    private $enabled;
    
    public function __construct($pdo, $enabled = true) {
        $this->pdo = $pdo;
        $this->enabled = $enabled;
    }
    
    /**
     * Get cached value
     */
    public function get($key) {
        if (!$this->enabled) return null;
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT cache_value 
                FROM cache 
                WHERE cache_key = ? 
                AND expires_at > NOW()
            ");
            $stmt->execute([$key]);
            $result = $stmt->fetch();
            
            if ($result) {
                return json_decode($result['cache_value'], true);
            }
            
            return null;
        } catch (PDOException $e) {
            error_log("Cache get failed: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Set cached value
     */
    public function set($key, $value, $ttl = 3600) {
        if (!$this->enabled) return false;
        
        try {
            $expiresAt = date('Y-m-d H:i:s', time() + $ttl);
            
            $stmt = $this->pdo->prepare("
                INSERT INTO cache (cache_key, cache_value, expires_at)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                cache_value = VALUES(cache_value),
                expires_at = VALUES(expires_at)
            ");
            
            $stmt->execute([
                $key,
                json_encode($value),
                $expiresAt
            ]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Cache set failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete cached value
     */
    public function delete($key) {
        if (!$this->enabled) return false;
        
        try {
            $stmt = $this->pdo->prepare("DELETE FROM cache WHERE cache_key = ?");
            $stmt->execute([$key]);
            return true;
        } catch (PDOException $e) {
            error_log("Cache delete failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Clear all expired cache
     */
    public function clearExpired() {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM cache WHERE expires_at < NOW()");
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            error_log("Cache clear failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Clear all cache
     */
    public function clearAll() {
        try {
            $stmt = $this->pdo->prepare("TRUNCATE TABLE cache");
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            error_log("Cache clear all failed: " . $e->getMessage());
            return false;
        }
    }
}
