<?php
// includes/classes/Logger.php
// ============================================
// LOGGER CLASS
// ============================================

class Logger {
    private static $instance = null;
    private $log_path;
    private $db;
    
    private function __construct() {
        $this->log_path = LOG_PATH;
        $this->db = Database::getInstance()->getConnection();
        
        // Create log directory if it doesn't exist
        if (!is_dir($this->log_path)) {
            mkdir($this->log_path, 0755, true);
        }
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
     * Log error
     */
    public function error($message, $context = []) {
        $this->writeLog('ERROR', $message, $context);
        $this->saveToDatabase('error', $message, $context);
    }
    
    /**
     * Log warning
     */
    public function warning($message, $context = []) {
        $this->writeLog('WARNING', $message, $context);
        $this->saveToDatabase('warning', $message, $context);
    }
    
    /**
     * Log info
     */
    public function info($message, $context = []) {
        $this->writeLog('INFO', $message, $context);
        $this->saveToDatabase('info', $message, $context);
    }
    
    /**
     * Log debug
     */
    public function debug($message, $context = []) {
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            $this->writeLog('DEBUG', $message, $context);
        }
    }
    
    /**
     * Write to file log
     */
    private function writeLog($level, $message, $context = []) {
        $date = date('Y-m-d H:i:s');
        $context_str = !empty($context) ? ' ' . json_encode($context) : '';
        $log_entry = "[{$date}] {$level}: {$message}{$context_str}" . PHP_EOL;
        
        $filename = $this->log_path . '/app-' . date('Y-m-d') . '.log';
        file_put_contents($filename, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Save to database
     */
    private function saveToDatabase($type, $message, $context = []) {
        try {
            $query = "INSERT INTO error_logs (error_type, error_message, request_url, request_method, request_data, user_id, ip_address, user_agent) 
                      VALUES (:type, :message, :url, :method, :data, :user_id, :ip, :ua)";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                ':type' => $type,
                ':message' => $message,
                ':url' => $_SERVER['REQUEST_URI'] ?? '',
                ':method' => $_SERVER['REQUEST_METHOD'] ?? '',
                ':data' => !empty($context) ? json_encode($context) : null,
                ':user_id' => $_SESSION['user_id'] ?? null,
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
        } catch (Exception $e) {
            // Fallback to file logging
            $this->writeLog('ERROR', 'Failed to save log to database: ' . $e->getMessage());
        }
    }
    
    /**
     * Log exception
     */
    public function exception($e, $context = []) {
        $context = array_merge($context, [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        $this->error($e->getMessage(), $context);
    }
    
    /**
     * Get recent logs
     */
    public function getRecentLogs($limit = 100, $type = null) {
        $query = "SELECT * FROM error_logs WHERE 1=1";
        $params = [];
        
        if ($type) {
            $query .= " AND error_type = :type";
            $params[':type'] = $type;
        }
        
        $query .= " ORDER BY created_at DESC LIMIT :limit";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Clear old logs
     */
    public function clearOldLogs($days = 30) {
        // Clear file logs
        $files = glob($this->log_path . '/*.log');
        $now = time();
        
        foreach ($files as $file) {
            if (is_file($file)) {
                if ($now - filemtime($file) > $days * 86400) {
                    unlink($file);
                }
            }
        }
        
        // Clear database logs
        $query = "DELETE FROM error_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':days' => $days]);
        
        return $stmt->rowCount();
    }
}