<?php
/**
 * Database Singleton Class
 * Provides a single database connection instance throughout the application
 */
class Database {
    private static $instance = null;
    private $connection = null;
    
    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {
        // Use the global $pdo connection from config.php
        global $pdo;
        
        if ($pdo === null) {
            throw new Exception("Database connection not initialized. Make sure config.php is loaded first.");
        }
        
        $this->connection = $pdo;
    }
    
    /**
     * Get the singleton instance
     * 
     * @return Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        
        return self::$instance;
    }
    
    /**
     * Get the PDO connection
     * 
     * @return PDO
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Prevent cloning of the instance
     */
    private function __clone() {}
    
    /**
     * Prevent unserializing of the instance
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
