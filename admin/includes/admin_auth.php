<?php
// admin/includes/admin_auth.php
// Admin authentication helper

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
require_once dirname(__DIR__, 2) . '/public/includes/db_connect.php';

/**
 * Check if admin is logged in
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_role']);
}

/**
 * Get current admin
 */
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    global $db;
    $stmt = $db->prepare("SELECT u.*, r.name as role_name, r.level as role_level 
                          FROM users u 
                          JOIN roles r ON u.role_id = r.id 
                          WHERE u.id = ? AND u.is_active = 1");
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch();
}

/**
 * Require admin login
 */
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        $_SESSION['admin_redirect'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit;
    }
}

/**
 * Require specific role level
 */
function requireRoleLevel($minLevel) {
    requireAdminLogin();
    
    global $db;
    $stmt = $db->prepare("SELECT r.level FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $user = $stmt->fetch();
    
    if (!$user || $user['level'] < $minLevel) {
        header('HTTP/1.0 403 Forbidden');
        die('<h1>Access Denied</h1><p>You do not have permission to access this page.</p>');
    }
}

/**
 * Get today's shift
 */
function getCurrentShift($user_id) {
    global $db;
    $stmt = $db->prepare("SELECT * FROM front_desk_shifts 
                          WHERE user_id = ? AND shift_date = CURDATE() AND status = 'open'");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

/**
 * Start shift
 */
function startShift($user_id, $opening_cash) {
    global $db;
    $stmt = $db->prepare("INSERT INTO front_desk_shifts 
                          (user_id, shift_date, start_time, opening_cash) 
                          VALUES (?, CURDATE(), NOW(), ?)");
    return $stmt->execute([$user_id, $opening_cash]);
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

/**
 * Get booking status badge
 */
function getStatusBadge($status) {
    $colors = [
        'pending' => '#ffc107',
        'confirmed' => '#28a745',
        'checked_in' => '#17a2b8',
        'checked_out' => '#6c757d',
        'cancelled' => '#dc3545',
        'no_show' => '#343a40'
    ];
    
    $color = $colors[$status] ?? '#6c757d';
    
    return "<span style='background: $color; color: white; padding: 3px 10px; border-radius: 20px; font-size: 12px;'>" . ucfirst($status) . "</span>";
}
?>