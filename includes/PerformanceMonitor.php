<?php

class PerformanceMonitor {
    private $pdo;
    private $startTime;
    private $queries = [];
    private $events = [];
    private static $instance = null;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->startTime = microtime(true);
    }
    
    public static function getInstance($pdo = null) {
        if (self::$instance === null && $pdo !== null) {
            self::$instance = new self($pdo);
        }
        return self::$instance;
    }
    
    public function logQuery($query, $duration, $params = [], $stackTrace = null) {
        $this->queries[] = [
            'query' => $query,
            'duration' => $duration,
            'params' => $params,
            'timestamp' => microtime(true),
            'stack_trace' => $stackTrace ?? debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5),
            'memory' => memory_get_usage(true)
        ];
        
        // Log slow queries immediately
        if ($duration > 1.0) {
            error_log("[SLOW QUERY] {$duration}s: " . substr($query, 0, 200));
        }
    }
    
    public function logEvent($eventName, $data = []) {
        $this->events[] = [
            'name' => $eventName,
            'data' => $data,
            'timestamp' => microtime(true),
            'memory' => memory_get_usage(true),
            'elapsed' => microtime(true) - $this->startTime
        ];
    }
    
    public function getMetrics() {
        $endTime = microtime(true);
        $totalTime = $endTime - $this->startTime;
        
        $queryTime = array_sum(array_column($this->queries, 'duration'));
        $queryCount = count($this->queries);
        
        $slowQueries = array_filter($this->queries, function($q) {
            return $q['duration'] > 0.5;
        });
        
        return [
            'total_time' => $totalTime,
            'query_time' => $queryTime,
            'query_count' => $queryCount,
            'php_time' => $totalTime - $queryTime,
            'slow_queries' => array_values($slowQueries),
            'queries' => $this->queries,
            'events' => $this->events,
            'memory_peak' => memory_get_peak_usage(true),
            'memory_current' => memory_get_usage(true),
            'included_files' => count(get_included_files())
        ];
    }
    
    public function saveToDatabase() {
        try {
            $metrics = $this->getMetrics();
            
            $stmt = $this->pdo->prepare("
                INSERT INTO performance_logs (
                    request_uri, request_method, total_time, query_time, 
                    query_count, slow_query_count, memory_peak, 
                    queries_data, events_data, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $_SERVER['REQUEST_URI'] ?? 'unknown',
                $_SERVER['REQUEST_METHOD'] ?? 'unknown',
                $metrics['total_time'],
                $metrics['query_time'],
                $metrics['query_count'],
                count($metrics['slow_queries']),
                $metrics['memory_peak'],
                json_encode($metrics['queries']),
                json_encode($metrics['events'])
            ]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Failed to save performance metrics: " . $e->getMessage());
            return false;
        }
    }
}

// PDO Wrapper for Query Logging
class MonitoredPDO extends PDO {
    private $monitor;
    
    public function __construct($dsn, $username, $password, $options = []) {
        parent::__construct($dsn, $username, $password, $options);
        $this->monitor = PerformanceMonitor::getInstance($this);
    }
    
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
        $start = microtime(true);
        
        try {
            if ($fetchMode === null) {
                $result = parent::query($query);
            } else {
                $result = parent::query($query, $fetchMode, ...$fetchModeArgs);
            }
            
            $duration = microtime(true) - $start;
            
            if ($this->monitor) {
                $this->monitor->logQuery($query, $duration);
            }
            
            return $result;
        } catch (PDOException $e) {
            $duration = microtime(true) - $start;
            
            if ($this->monitor) {
                $this->monitor->logQuery($query, $duration);
            }
            
            throw $e;
        }
    }
    
    public function prepare(string $query, array $options = []): PDOStatement|false {
        $stmt = parent::prepare($query, $options);
        
        if ($stmt !== false) {
            return new MonitoredPDOStatement($stmt, $query, $this->monitor);
        }
        
        return false;
    }
    
    public function exec(string $statement): int|false {
        $start = microtime(true);
        
        try {
            $result = parent::exec($statement);
            $duration = microtime(true) - $start;
            
            if ($this->monitor) {
                $this->monitor->logQuery($statement, $duration);
            }
            
            return $result;
        } catch (PDOException $e) {
            $duration = microtime(true) - $start;
            
            if ($this->monitor) {
                $this->monitor->logQuery($statement, $duration);
            }
            
            throw $e;
        }
    }
}

class MonitoredPDOStatement extends PDOStatement {
    private $stmt;
    private $query;
    private $monitor;
    private $params = [];
    
    public function __construct($stmt, $query, $monitor) {
        $this->stmt = $stmt;
        $this->query = $query;
        $this->monitor = $monitor;
    }
    
    public function execute(?array $params = null): bool {
        $start = microtime(true);
        
        try {
            $result = $this->stmt->execute($params);
            $duration = microtime(true) - $start;
            
            if ($this->monitor) {
                $this->monitor->logQuery($this->query, $duration, $params ?? []);
            }
            
            return $result;
        } catch (PDOException $e) {
            $duration = microtime(true) - $start;
            
            if ($this->monitor) {
                $this->monitor->logQuery($this->query, $duration, $params ?? []);
            }
            
            throw $e;
        }
    }
    
    public function fetch($mode = PDO::FETCH_DEFAULT, $cursorOrientation = PDO::FETCH_ORI_NEXT, $cursorOffset = 0): mixed {
        return $this->stmt->fetch($mode, $cursorOrientation, $cursorOffset);
    }
    
    public function fetchAll($mode = PDO::FETCH_DEFAULT, mixed ...$args): array {
        return $this->stmt->fetchAll($mode, ...$args);
    }
    
    public function fetchColumn($column = 0): mixed {
        return $this->stmt->fetchColumn($column);
    }
    
    public function rowCount(): int {
        return $this->stmt->rowCount();
    }
    
    public function bindParam($param, &$var, $type = PDO::PARAM_STR, $maxLength = 0, $driverOptions = null): bool {
        return $this->stmt->bindParam($param, $var, $type, $maxLength, $driverOptions);
    }
    
    public function bindValue($param, $value, $type = PDO::PARAM_STR): bool {
        return $this->stmt->bindValue($param, $value, $type);
    }
    
    public function closeCursor(): bool {
        return $this->stmt->closeCursor();
    }
    
    public function columnCount(): int {
        return $this->stmt->columnCount();
    }
    
    public function errorCode(): ?string {
        return $this->stmt->errorCode();
    }
    
    public function errorInfo(): array {
        return $this->stmt->errorInfo();
    }
    
    public function setAttribute($attribute, $value): bool {
        return $this->stmt->setAttribute($attribute, $value);
    }
    
    public function getAttribute($attribute): mixed {
        return $this->stmt->getAttribute($attribute);
    }
    
    public function __call($method, $args) {
        return call_user_func_array([$this->stmt, $method], $args);
    }
    
    public function __get($property) {
        return $this->stmt->$property;
    }
}
