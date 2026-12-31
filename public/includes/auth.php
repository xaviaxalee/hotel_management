<?php
// public/includes/auth.php
// Authentication helper functions

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user data
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    global $db;
    $stmt = $db->prepare("SELECT id, username, email, first_name, last_name, phone FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit;
    }
}

/**
 * Generate a unique booking reference
 */
function generateBookingReference() {
    $prefix = 'BK';
    $year = date('Y');
    $random = strtoupper(substr(uniqid(), -6));
    return $prefix . $year . $random;
}

/**
 * Set flash message
 */
function setFlashMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

/**
 * Display flash message
 */
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        
        $bgColor = [
            'success' => '#d4edda',
            'error' => '#f8d7da',
            'info' => '#d1ecf1',
            'warning' => '#fff3cd'
        ][$type] ?? '#d1ecf1';
        
        $textColor = [
            'success' => '#155724',
            'error' => '#721c24',
            'info' => '#0c5460',
            'warning' => '#856404'
        ][$type] ?? '#0c5460';
        
        echo "<div style='background: $bgColor; color: $textColor; padding: 15px; border-radius: 5px; margin-bottom: 20px;'>";
        echo htmlspecialchars($message);
        echo "</div>";
    }
}
?>