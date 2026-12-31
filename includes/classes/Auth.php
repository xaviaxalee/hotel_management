<?php
// includes/classes/Auth.php
// ============================================
// AUTHENTICATION CLASS
// ============================================

class Auth {
    private $db;
    private $user = null;
    private $logged_in = false;
    private $session_key = 'hotel_auth';
    
    public function __construct($db = null) {
        $this->db = $db ?: Database::getInstance()->getConnection();
        $this->initSession();
        $this->checkSession();
    }
    
    /**
     * Initialize session
     */
    private function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_start();
        }
    }
    
    /**
     * Check if user is logged in via session
     */
    private function checkSession() {
        if (isset($_SESSION[$this->session_key])) {
            $user_id = $_SESSION[$this->session_key];
            $this->loadUser($user_id);
        }
    }
    
    /**
     * Load user by ID
     */
    private function loadUser($user_id) {
        $query = "SELECT u.*, r.name as role_name, r.slug as role_slug, r.level as role_level 
                  FROM users u 
                  JOIN roles r ON u.role_id = r.id 
                  WHERE u.id = :id AND u.is_active = 1";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $user_id]);
        $user = $stmt->fetch();
        
        if ($user) {
            $this->user = $user;
            $this->logged_in = true;
        }
    }
    
    /**
     * Attempt login
     */
    public function login($username, $password, $remember = false) {
        // Find user by username or email
        $query = "SELECT u.*, r.name as role_name, r.slug as role_slug, r.level as role_level 
                  FROM users u 
                  JOIN roles r ON u.role_id = r.id 
                  WHERE (u.username = :username OR u.email = :username) 
                  AND u.is_active = 1";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $this->logFailedAttempt($username);
            return ['success' => false, 'message' => 'Invalid username or password'];
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $this->logFailedAttempt($username, $user['id']);
            return ['success' => false, 'message' => 'Invalid username or password'];
    }
    
        // Check if account is locked
        if ($this->isAccountLocked($user['id'])) {
            return ['success' => false, 'message' => 'Account is locked. Too many failed attempts.'];
        }
        
        // Update login info
        $this->updateLoginInfo($user['id']);
        
        // Set session
        $_SESSION[$this->session_key] = $user['id'];
        $_SESSION['user_role'] = $user['role_slug'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        
        // Regenerate session ID for security
        session_regenerate_id(true);
        
        // Set remember me cookie if requested
        if ($remember) {
            $this->setRememberMe($user['id']);
        }
        
        // Load user data
        $this->user = $user;
        $this->logged_in = true;
        
        // Log successful login
        $this->logActivity($user['id'], 'LOGIN_SUCCESS', 'user', $user['id']);
        
        return [
            'success' => true, 
            'user' => [
                'id' => $user['id'],
                'name' => $user['first_name'] . ' ' . $user['last_name'],
                'email' => $user['email'],
                'role' => $user['role_slug']
            ]
        ];
    }
    
    /**
     * Log failed login attempt
     */
    private function logFailedAttempt($username, $user_id = null) {
        $query = "INSERT INTO activity_logs (user_id, action, entity_type, ip_address, user_agent, request_data) 
                  VALUES (:user_id, 'LOGIN_FAILED', 'user', :ip, :ua, :data)";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':user_id' => $user_id,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            ':data' => json_encode(['username' => $username])
        ]);
        
        // Update failed attempts counter
        if ($user_id) {
            $update = "UPDATE users SET login_count = login_count + 1 WHERE id = :id";
            $stmt = $this->db->prepare($update);
            $stmt->execute([':id' => $user_id]);
        }
    }
    
    /**
     * Check if account is locked
     */
    private function isAccountLocked($user_id) {
        $query = "SELECT COUNT(*) as attempts, MAX(created_at) as last_attempt 
                  FROM activity_logs 
                  WHERE user_id = :user_id AND action = 'LOGIN_FAILED' 
                  AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([':user_id' => $user_id]);
        $result = $stmt->fetch();
        
        return $result['attempts'] >= MAX_LOGIN_ATTEMPTS;
    }
    
    /**
     * Update login information
     */
    private function updateLoginInfo($user_id) {
        $query = "UPDATE users SET 
                  last_login_at = NOW(), 
                  last_login_ip = :ip,
                  login_count = 0 
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':id' => $user_id
        ]);
    }
    
    /**
     * Set remember me cookie
     */
    private function setRememberMe($user_id) {
        $token = bin2hex(random_bytes(32));
        $hashed_token = password_hash($token, PASSWORD_DEFAULT);
        
        // Store token in database
        $query = "UPDATE users SET remember_token = :token WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':token' => $hashed_token,
            ':id' => $user_id
        ]);
        
        // Set cookie (30 days)
        setcookie('remember_token', $token, time() + (86400 * 30), '/', '', true, true);
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if ($this->logged_in) {
            $this->logActivity($this->user['id'], 'LOGOUT', 'user', $this->user['id']);
        }
        
        // Clear session
        unset($_SESSION[$this->session_key]);
        session_destroy();
        
        // Clear remember me cookie
        setcookie('remember_token', '', time() - 3600, '/');
        
        // Clear remember token from database
        if ($this->user) {
            $query = "UPDATE users SET remember_token = NULL WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->execute([':id' => $this->user['id']]);
        }
        
        $this->user = null;
        $this->logged_in = false;
        
        return true;
    }
    
    /**
     * Check if user has permission
     */
    public function hasPermission($permission_slug) {
        if (!$this->logged_in) {
            return false;
        }
        
        // Super admin has all permissions (level 100)
        if ($this->user['role_level'] >= 100) {
            return true;
        }
        
        $query = "SELECT COUNT(*) as count 
                  FROM role_permissions rp
                  JOIN permissions p ON rp.permission_id = p.id
                  WHERE rp.role_id = :role_id 
                  AND p.slug = :permission";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':role_id' => $this->user['role_id'],
            ':permission' => $permission_slug
        ]);
        
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Check if user has any of the given permissions
     */
    public function hasAnyPermission($permissions) {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Check if user has all permissions
     */
    public function hasAllPermissions($permissions) {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission)) {
                return false;
            }
        }
        return true;
    }
    
    /**
     * Get current user
     */
    public function user() {
        return $this->user;
    }
    
    /**
     * Get current user ID
     */
    public function id() {
        return $this->user ? $this->user['id'] : null;
    }
    
    /**
     * Check if user is logged in
     */
    public function check() {
        return $this->logged_in;
    }
    
    /**
     * Check if user is guest (not logged in)
     */
    public function guest() {
        return !$this->logged_in;
    }
    
    /**
     * Get user role
     */
    public function role() {
        return $this->user ? $this->user['role_slug'] : null;
    }
    
    /**
     * Log activity
     */
    public function logActivity($user_id, $action, $entity_type, $entity_id = null, $old_values = null, $new_values = null) {
        $query = "INSERT INTO activity_logs 
                  (user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, request_method, request_url) 
                  VALUES 
                  (:user_id, :action, :entity_type, :entity_id, :old_values, :new_values, :ip, :ua, :method, :url)";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            ':user_id' => $user_id,
            ':action' => $action,
            ':entity_type' => $entity_type,
            ':entity_id' => $entity_id,
            ':old_values' => $old_values ? json_encode($old_values) : null,
            ':new_values' => $new_values ? json_encode($new_values) : null,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            ':method' => $_SERVER['REQUEST_METHOD'] ?? '',
            ':url' => $_SERVER['REQUEST_URI'] ?? ''
        ]);
    }
    
    /**
     * Require authentication
     */
    public function requireAuth() {
        if (!$this->check()) {
            header('Location: ' . BASE_URL . '/admin/login.php');
            exit;
        }
    }
    
    /**
     * Require permission
     */
    public function requirePermission($permission) {
        $this->requireAuth();
        
        if (!$this->hasPermission($permission)) {
            header('HTTP/1.0 403 Forbidden');
            die('Access denied. You do not have permission to access this page.');
        }
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCsrfToken() {
        if (empty($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }
    
    /**
     * Verify CSRF token
     */
    public function verifyCsrfToken($token) {
        if (empty($_SESSION[CSRF_TOKEN_NAME]) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }
}