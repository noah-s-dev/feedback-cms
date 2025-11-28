<?php
/**
 * Main Configuration File
 * Client Feedback & Rating CMS
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Application settings
define('APP_NAME', 'Client Feedback & Rating');
define('APP_VERSION', '1.0.0');

// Dynamically determine base URL without port 8080
// This ensures the URL works correctly whether in root or subdirectory
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';

// Remove port 8080 if present (and any other non-standard ports for localhost)
if (strpos($host, 'localhost') !== false) {
    $host = preg_replace('/:\d+$/', '', $host);
} else {
    // For other hosts, only remove port 8080 specifically
    $host = preg_replace('/:8080$/', '', $host);
}

// Get the base path (project directory)
// Since config.php is in config/ and files are in public/, we calculate from SCRIPT_NAME
$script_name = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
$script_dir = dirname($script_name); // Gets directory of the script (e.g., /feedback-cms/public)
$base_path = str_replace('\\', '/', $script_dir);

// Remove 'public' from path if present (since public is the web-accessible directory)
$base_path = preg_replace('/\/public$/', '', $base_path);
$base_path = preg_replace('/\/public\/$/', '', $base_path);

// Normalize the path
if (empty($base_path) || $base_path === '.') {
    $base_path = '';
} elseif ($base_path !== '/' && substr($base_path, 0, 1) !== '/') {
    $base_path = '/' . $base_path;
}

// Construct APP_URL without port 8080
define('APP_URL', $protocol . '://' . $host . $base_path);

// Security settings
define('PASSWORD_MIN_LENGTH', 6);
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes in seconds

// Pagination settings
define('FEEDBACK_PER_PAGE', 10);
define('MAX_FEEDBACK_PER_PAGE', 50);

// File upload settings (for future enhancements)
define('MAX_FILE_SIZE', 5242880); // 5MB in bytes
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);

// Email settings (for future notifications)
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('FROM_EMAIL', 'noreply@example.com');
define('FROM_NAME', 'Feedback CMS');

// Timezone
date_default_timezone_set('UTC');

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database configuration
require_once __DIR__ . '/database.php';

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

/**
 * Redirect to login if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Redirect to login if not admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: dashboard.php');
        exit();
    }
}

/**
 * Get current user data
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, username, email, full_name FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch(Exception $e) {
        error_log("Error getting current user: " . $e->getMessage());
        return null;
    }
}

/**
 * Format date for display
 * @param string $date
 * @return string
 */
function formatDate($date) {
    return date('M j, Y g:i A', strtotime($date));
}

/**
 * Generate star rating HTML
 * @param int $rating
 * @param bool $readonly
 * @return string
 */
function generateStarRating($rating, $readonly = true) {
    $html = '<div class="star-rating' . ($readonly ? ' readonly' : '') . '">';
    for ($i = 1; $i <= 5; $i++) {
        $class = $i <= $rating ? 'star filled' : 'star';
        $html .= '<span class="' . $class . '" data-rating="' . $i . '">★</span>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Truncate text to specified length
 * @param string $text
 * @param int $length
 * @return string
 */
function truncateText($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

/**
 * Display flash messages
 */
function displayFlashMessages() {
    $types = ['success', 'error', 'warning', 'info'];
    foreach ($types as $type) {
        if (isset($_SESSION['flash_' . $type])) {
            echo '<div class="alert alert-' . $type . '">' . $_SESSION['flash_' . $type] . '</div>';
            unset($_SESSION['flash_' . $type]);
        }
    }
}

/**
 * Set flash message
 * @param string $type
 * @param string $message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_' . $type] = $message;
}
?>

