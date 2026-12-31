<?php
// includes/config/constants.php
// ============================================
// SYSTEM CONSTANTS
// ============================================

// Prevent direct access
if (!defined('ACCESS_ALLOWED')) {
    die('Direct access not permitted');
}

// ============================================
// PATH CONSTANTS
// ============================================
define('ROOT_PATH', dirname(dirname(__DIR__)));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('ADMIN_PATH', ROOT_PATH . '/admin');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('CLASSES_PATH', INCLUDES_PATH . '/classes');
define('CONFIG_PATH', INCLUDES_PATH . '/config');
define('FUNCTIONS_PATH', INCLUDES_PATH . '/functions');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('UPLOAD_PATH', STORAGE_PATH . '/uploads');
define('LOG_PATH', STORAGE_PATH . '/logs');

// ============================================
// URL CONSTANTS
// ============================================
define('BASE_URL', 'http://localhost/hotel-management-system');
define('PUBLIC_URL', BASE_URL . '/public');
define('ADMIN_URL', BASE_URL . '/admin');
define('API_URL', BASE_URL . '/api');

// ============================================
// DATE/TIME CONSTANTS
// ============================================
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DISPLAY_DATE_FORMAT', 'F d, Y');
define('DISPLAY_DATETIME_FORMAT', 'F d, Y h:i A');

// ============================================
// SECURITY CONSTANTS
// ============================================
define('SESSION_NAME', 'hotel_session');
define('SESSION_LIFETIME', 7200); // 2 hours
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 minutes

// ============================================
// BUSINESS CONSTANTS
// ============================================
define('DEFAULT_CURRENCY', 'USD');
define('DEFAULT_TAX_RATE', 10.00);
define('BOOKING_PREFIX', 'BK');
define('CHECKOUT_TIME', '11:00:00');
define('CHECKIN_TIME', '14:00:00');

// ============================================
// PAGINATION CONSTANTS
// ============================================
define('ITEMS_PER_PAGE', 20);
define('MAX_PAGE_LINKS', 5);

// ============================================
// FILE UPLOAD CONSTANTS
// ============================================
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_DOCUMENT_TYPES', ['pdf', 'doc', 'docx', 'xls', 'xlsx']);

// ============================================
// ERROR CODES
// ============================================
define('ERROR_NONE', 0);
define('ERROR_NOT_FOUND', 404);
define('ERROR_UNAUTHORIZED', 401);
define('ERROR_FORBIDDEN', 403);
define('ERROR_VALIDATION', 422);
define('ERROR_SERVER', 500);