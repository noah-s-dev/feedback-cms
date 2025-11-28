<?php
/**
 * User Login Page
 * Client Feedback & Rating CMS
 */

require_once '../config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember_me = isset($_POST['remember_me']);
        
        if (empty($username)) {
            $errors[] = 'Username or email is required.';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required.';
        }
        
        // Check login attempts (basic rate limiting)
        $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $attempt_key = 'login_attempts_' . md5($client_ip);
        
        if (!isset($_SESSION[$attempt_key])) {
            $_SESSION[$attempt_key] = ['count' => 0, 'last_attempt' => 0];
        }
        
        $attempts = $_SESSION[$attempt_key];
        $current_time = time();
        
        // Reset attempts if lockout time has passed
        if ($current_time - $attempts['last_attempt'] > LOGIN_LOCKOUT_TIME) {
            $_SESSION[$attempt_key] = ['count' => 0, 'last_attempt' => 0];
            $attempts = $_SESSION[$attempt_key];
        }
        
        if ($attempts['count'] >= MAX_LOGIN_ATTEMPTS) {
            $remaining_time = LOGIN_LOCKOUT_TIME - ($current_time - $attempts['last_attempt']);
            $errors[] = 'Too many failed login attempts. Please try again in ' . ceil($remaining_time / 60) . ' minutes.';
        }
        
        // Authenticate user if no errors
        if (empty($errors)) {
            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT u.id, u.username, u.email, u.full_name, u.password_hash, u.is_active, 
                                            CASE WHEN a.user_id IS NOT NULL THEN 1 ELSE 0 END as is_admin
                                     FROM users u 
                                     LEFT JOIN admin_users a ON u.id = a.user_id 
                                     WHERE (u.username = ? OR u.email = ?) AND u.is_active = 1");
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password_hash'])) {
                    // Successful login
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['is_admin'] = (bool)$user['is_admin'];
                    $_SESSION['login_time'] = time();
                    
                    // Reset login attempts
                    unset($_SESSION[$attempt_key]);
                    
                    // Set remember me cookie if requested
                    if ($remember_me) {
                        $token = bin2hex(random_bytes(32));
                        setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true); // 30 days
                        // In a production system, you'd store this token in the database
                    }
                    
                    // Redirect to intended page or dashboard
                    $redirect = $_GET['redirect'] ?? 'dashboard.php';
                    header('Location: ' . $redirect);
                    exit();
                } else {
                    // Failed login
                    $_SESSION[$attempt_key]['count']++;
                    $_SESSION[$attempt_key]['last_attempt'] = $current_time;
                    $errors[] = 'Invalid username/email or password.';
                }
            } catch(Exception $e) {
                error_log("Login error: " . $e->getMessage());
                $errors[] = 'An error occurred during login. Please try again.';
            }
        }
    }
}

// Display flash messages
displayFlashMessages();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="auth-form">
            <h1>Login</h1>
            <p class="subtitle">Sign in to your account</p>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" id="username" name="username" 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember_me" value="1">
                        Remember me for 30 days
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            
            <div class="auth-links">
                <p>Don't have an account? <a href="register.php">Register here</a></p>
                <p><a href="index.php">← Back to Home</a></p>
            </div>
        </div>
    </div>
</body>
</html>

