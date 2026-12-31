<?php
// includes/config/database.php
// ============================================
// DATABASE CONNECTION CLASS
// ============================================

class Database {
    private static $instance = null;
    private $connection;
    private $connection_config = [];
    private $transaction_level = 0;
    private $query_count = 0;
    private $query_log = [];
    
    private function __construct() {
        $this->loadConfig();
        $this->connect();
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Load database configuration
     */
    private function loadConfig() {
        $config_file = dirname(__DIR__) . '/config/database_config.php';
        
        if (file_exists($config_file)) {
            $this->connection_config = require $config_file;
        } else {
            // Default configuration (can be overridden by .env)
            $this->connection_config = [
                'host' => getenv('DB_HOST') ?: 'localhost',
                'port' => getenv('DB_PORT') ?: '3306',
                'database' => getenv('DB_NAME') ?: 'hotel_management_system',
                'username' => getenv('DB_USER') ?: 'root',
                'password' => getenv('DB_PASS') ?: '',
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'options' => [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_PERSISTENT => false
                ]
            ];
        }
    }
    
    /**
     * Establish database connection
     */
    private function connect() {
        $host = $this->connection_config['host'];
        $port = $this->connection_config['port'];
        $database = $this->connection_config['database'];
        $charset = $this->connection_config['charset'];
        
        $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=$charset";
        
        try {
            $this->connection = new PDO(
                $dsn,
                $this->connection_config['username'],
                $this->connection_config['password'],
                $this->connection_config['options']
            );
        } catch (PDOException $e) {
            // Log error and show user-friendly message
            error_log("Database Connection Failed: " . $e->getMessage());
            die("Database connection failed. Please check your configuration.");
        }
    }
    
    /**
     * Get PDO connection
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Prepare and execute query with parameters
     */
    public function query($sql, $params = []) {
        $this->query_count++;
        
        if ($this->connection_config['debug'] ?? false) {
            $start = microtime(true);
        }
        
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        
        if ($this->connection_config['debug'] ?? false) {
            $end = microtime(true);
            $this->query_log[] = [
                'sql' => $sql,
                'params' => $params,
                'time' => round(($end - $start) * 1000, 2) . 'ms'
            ];
        }
        
        return $stmt;
    }
    
    /**
     * Select one record
     */
    public function selectOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    /**
     * Select multiple records
     */
    public function selectAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Insert record and return last insert ID
     */
    public function insert($table, $data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        
        $this->query($sql, $data);
        return $this->connection->lastInsertId();
    }
    
    /**
     * Update records
     */
    public function update($table, $data, $where, $whereParams = []) {
        $set = implode(', ', array_map(function($col) {
            return "{$col} = :{$col}";
        }, array_keys($data)));
        
        $sql = "UPDATE {$table} SET {$set} WHERE {$where}";
        
        $params = array_merge($data, $whereParams);
        return $this->query($sql, $params)->rowCount();
    }
    
    /**
     * Delete records
     */
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        return $this->query($sql, $params)->rowCount();
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        if ($this->transaction_level === 0) {
            $this->connection->beginTransaction();
        } else {
            $this->query("SAVEPOINT trans{$this->transaction_level}");
        }
        $this->transaction_level++;
        return true;
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        $this->transaction_level--;
        if ($this->transaction_level === 0) {
            return $this->connection->commit();
        }
        return true;
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        $this->transaction_level--;
        if ($this->transaction_level === 0) {
            return $this->connection->rollBack();
        } else {
            return $this->query("ROLLBACK TO SAVEPOINT trans{$this->transaction_level}");
        }
    }
    
    /**
     * Get last insert ID
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    /**
     * Get query count
     */
    public function getQueryCount() {
        return $this->query_count;
    }
    
    /**
     * Get query log
     */
    public function getQueryLog() {
        return $this->query_log;
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserialize
     */
    public function __wakeup() {}
}