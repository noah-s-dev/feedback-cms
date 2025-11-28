<?php
/**
 * User Logout
 * Client Feedback & Rating CMS
 */

require_once '../config/config.php';

// Verify CSRF token for logout
if (isset($_GET['token']) && verifyCSRFToken($_GET['token'])) {
    // Clear all session data
    $_SESSION = array();
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Clear remember me cookie
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/', '', false, true);
    }
    
    // Destroy session
    session_destroy();
    
    // Start new session for flash message
    session_start();
    setFlashMessage('success', 'You have been successfully logged out.');
}

// Redirect to home page
header('Location: index.php');
exit();
?>

