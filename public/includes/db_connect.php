<?php
// public/includes/db_connect.php
// Database connection for public website

// Include the core database class
require_once dirname(__DIR__, 2) . '/includes/config/database.php';

// Get database instance
$database = Database::getInstance();
$db = $database->getConnection();

// Set timezone
date_default_timezone_set('UTC');

// Function to get settings
function getSetting($key, $default = '') {
    global $db;
    $query = "SELECT setting_value FROM system_settings WHERE setting_key = :key";
    $stmt = $db->prepare($query);
    $stmt->execute([':key' => $key]);
    $result = $stmt->fetch();
    return $result ? $result['setting_value'] : $default;
}

// Get hotel info from settings
$hotel_name = getSetting('site_name', 'Grand Hotel');
$hotel_email = getSetting('site_email', 'info@hotel.com');
$hotel_phone = getSetting('site_phone', '+1 234 567 890');
$hotel_address = getSetting('site_address', '123 Hotel Street, City');
?>