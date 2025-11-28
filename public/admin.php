<?php
/**
 * Admin Panel
 * Client Feedback & Rating CMS
 */

require_once '../config/config.php';

// Require admin access
requireAdmin();

$action = $_GET['action'] ?? 'dashboard';

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token.');
    } else {
        try {
            $db = getDB();
            
            switch ($action) {
                case 'approve_feedback':
                    $feedback_id = (int)($_POST['feedback_id'] ?? 0);
                    if ($feedback_id > 0) {
                        $stmt = $db->prepare("UPDATE feedback SET is_approved = 1 WHERE id = ?");
                        $stmt->execute([$feedback_id]);
                        setFlashMessage('success', 'Feedback approved successfully.');
                    }
                    break;
                    
                case 'reject_feedback':
                    $feedback_id = (int)($_POST['feedback_id'] ?? 0);
                    if ($feedback_id > 0) {
                        $stmt = $db->prepare("UPDATE feedback SET is_approved = 0 WHERE id = ?");
                        $stmt->execute([$feedback_id]);
                        setFlashMessage('success', 'Feedback rejected.');
                    }
                    break;
                    
                case 'toggle_user_status':
                    $user_id = (int)($_POST['user_id'] ?? 0);
                    $is_active = (int)($_POST['is_active'] ?? 0);
                    if ($user_id > 0 && $user_id != $_SESSION['user_id']) {
                        $stmt = $db->prepare("UPDATE users SET is_active = ? WHERE id = ?");
                        $stmt->execute([$is_active, $user_id]);
                        $status = $is_active ? 'activated' : 'deactivated';
                        setFlashMessage('success', "User $status successfully.");
                    }
                    break;
            }
        } catch(Exception $e) {
            error_log("Admin action error: " . $e->getMessage());
            setFlashMessage('error', 'An error occurred while processing the action.');
        }
    }
    
    header('Location: admin.php?action=' . $action);
    exit();
}

try {
    $db = getDB();
    
    // Get overall statistics
    $stmt = $db->query("SELECT * FROM feedback_stats");
    $stats = $stmt->fetch();
    
    // Get user count
    $stmt = $db->query("SELECT COUNT(*) as total_users, 
                              COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_users 
                       FROM users");
    $user_stats = $stmt->fetch();
    
    // Get pending feedback
    $stmt = $db->query("SELECT f.*, u.username as submitted_by_username 
                       FROM feedback f 
                       LEFT JOIN users u ON f.submitted_by = u.id 
                       WHERE f.is_approved = 0 
                       ORDER BY f.created_at DESC");
    $pending_feedback = $stmt->fetchAll();
    
    // Get recent feedback
    $stmt = $db->query("SELECT f.*, u.username as submitted_by_username 
                       FROM feedback f 
                       LEFT JOIN users u ON f.submitted_by = u.id 
                       ORDER BY f.created_at DESC 
                       LIMIT 10");
    $recent_feedback = $stmt->fetchAll();
    
    // Get users list
    $stmt = $db->query("SELECT u.*, a.role as admin_role,
                              COUNT(f.id) as feedback_count
                       FROM users u 
                       LEFT JOIN admin_users a ON u.id = a.user_id
                       LEFT JOIN feedback f ON u.id = f.submitted_by
                       GROUP BY u.id
                       ORDER BY u.created_at DESC");
    $users = $stmt->fetchAll();
    
} catch(Exception $e) {
    error_log("Admin panel error: " . $e->getMessage());
    $stats = null;
    $user_stats = null;
    $pending_feedback = [];
    $recent_feedback = [];
    $users = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <a href="dashboard.php"><?php echo APP_NAME; ?></a>
            </div>
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="feedback.php" class="nav-link">View Feedback</a>
                <a href="submit-feedback.php" class="nav-link">Submit Feedback</a>
                <a href="admin.php" class="nav-link active">Admin</a>
                <div class="nav-user">
                    <span>Welcome, <?php echo htmlspecialchars(getCurrentUser()['full_name']); ?></span>
                    <a href="logout.php?token=<?php echo generateCSRFToken(); ?>" class="nav-link">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="admin-panel">
            <?php displayFlashMessages(); ?>
            
            <div class="admin-header">
                <h1>Admin Panel</h1>
                <p>Manage feedback, users, and system settings</p>
            </div>

            <!-- Admin Navigation -->
            <div class="admin-nav">
                <a href="admin.php?action=dashboard" class="admin-nav-link <?php echo $action === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
                <a href="admin.php?action=pending" class="admin-nav-link <?php echo $action === 'pending' ? 'active' : ''; ?>">
                    Pending Approval <?php if (count($pending_feedback) > 0): ?><span class="badge"><?php echo count($pending_feedback); ?></span><?php endif; ?>
                </a>
                <a href="admin.php?action=feedback" class="admin-nav-link <?php echo $action === 'feedback' ? 'active' : ''; ?>">All Feedback</a>
                <a href="admin.php?action=users" class="admin-nav-link <?php echo $action === 'users' ? 'active' : ''; ?>">Users</a>
            </div>

            <?php if ($action === 'dashboard'): ?>
                <!-- Dashboard Overview -->
                <div class="admin-dashboard">
                    <?php if ($stats && $user_stats): ?>
                        <div class="admin-stats">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo number_format($stats['total_feedback']); ?></div>
                                <div class="stat-label">Total Feedback</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo count($pending_feedback); ?></div>
                                <div class="stat-label">Pending Approval</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo number_format($stats['average_rating'], 1); ?></div>
                                <div class="stat-label">Average Rating</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo number_format($user_stats['total_users']); ?></div>
                                <div class="stat-label">Total Users</div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Quick Actions -->
                    <div class="admin-section">
                        <h2>Quick Actions</h2>
                        <div class="action-buttons">
                            <a href="admin.php?action=pending" class="btn btn-primary">
                                Review Pending Feedback <?php if (count($pending_feedback) > 0): ?>(<?php echo count($pending_feedback); ?>)<?php endif; ?>
                            </a>
                            <a href="feedback.php" class="btn btn-secondary">View All Feedback</a>
                            <a href="admin.php?action=users" class="btn btn-secondary">Manage Users</a>
                        </div>
                    </div>
                </div>

            <?php elseif ($action === 'pending'): ?>
                <!-- Pending Feedback -->
                <div class="admin-section">
                    <h2>Pending Feedback Approval</h2>
                    <?php if (!empty($pending_feedback)): ?>
                        <div class="feedback-list">
                            <?php foreach ($pending_feedback as $feedback): ?>
                                <div class="feedback-item pending">
                                    <div class="feedback-header">
                                        <div class="feedback-client">
                                            <h3><?php echo htmlspecialchars($feedback['client_name']); ?></h3>
                                            <?php if ($feedback['service_category']): ?>
                                                <span class="category"><?php echo htmlspecialchars($feedback['service_category']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="feedback-rating">
                                            <?php echo generateStarRating($feedback['rating']); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="feedback-subject">
                                        <h4><?php echo htmlspecialchars($feedback['subject']); ?></h4>
                                    </div>
                                    
                                    <div class="feedback-comments">
                                        <p><?php echo nl2br(htmlspecialchars($feedback['comments'])); ?></p>
                                    </div>
                                    
                                    <div class="feedback-meta">
                                        <div class="feedback-info">
                                            <span class="feedback-date"><?php echo formatDate($feedback['created_at']); ?></span>
                                            <?php if ($feedback['client_email']): ?>
                                                <span class="feedback-email"><?php echo htmlspecialchars($feedback['client_email']); ?></span>
                                            <?php endif; ?>
                                            <?php if ($feedback['submitted_by_username']): ?>
                                                <span class="feedback-submitter">by <?php echo htmlspecialchars($feedback['submitted_by_username']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="feedback-actions">
                                            <form method="POST" action="admin.php?action=approve_feedback" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                                <button type="submit" class="btn btn-small btn-success">Approve</button>
                                            </form>
                                            <form method="POST" action="admin.php?action=reject_feedback" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                                <button type="submit" class="btn btn-small btn-danger">Reject</button>
                                            </form>
                                            <a href="edit-feedback.php?id=<?php echo $feedback['id']; ?>" class="btn btn-small btn-secondary">Edit</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-content">
                            <h3>No Pending Feedback</h3>
                            <p>All feedback has been reviewed.</p>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($action === 'feedback'): ?>
                <!-- All Feedback Management -->
                <div class="admin-section">
                    <h2>All Feedback Management</h2>
                    <p><a href="feedback.php" class="btn btn-primary">View Full Feedback Interface</a></p>
                    
                    <?php if (!empty($recent_feedback)): ?>
                        <h3>Recent Feedback</h3>
                        <div class="feedback-list">
                            <?php foreach ($recent_feedback as $feedback): ?>
                                <div class="feedback-item <?php echo $feedback['is_approved'] ? 'approved' : 'pending'; ?>">
                                    <div class="feedback-header">
                                        <div class="feedback-client">
                                            <h4><?php echo htmlspecialchars($feedback['client_name']); ?></h4>
                                            <span class="status <?php echo $feedback['is_approved'] ? 'approved' : 'pending'; ?>">
                                                <?php echo $feedback['is_approved'] ? 'Approved' : 'Pending'; ?>
                                            </span>
                                        </div>
                                        <div class="feedback-rating">
                                            <?php echo generateStarRating($feedback['rating']); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="feedback-subject">
                                        <?php echo htmlspecialchars($feedback['subject']); ?>
                                    </div>
                                    
                                    <div class="feedback-meta">
                                        <span class="feedback-date"><?php echo formatDate($feedback['created_at']); ?></span>
                                        <div class="feedback-actions">
                                            <a href="edit-feedback.php?id=<?php echo $feedback['id']; ?>" class="btn btn-small btn-secondary">Edit</a>
                                            <a href="delete-feedback.php?id=<?php echo $feedback['id']; ?>&token=<?php echo generateCSRFToken(); ?>" 
                                               class="btn btn-small btn-danger" 
                                               onclick="return confirm('Are you sure?')">Delete</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($action === 'users'): ?>
                <!-- User Management -->
                <div class="admin-section">
                    <h2>User Management</h2>
                    <?php if (!empty($users)): ?>
                        <div class="users-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Feedback Count</th>
                                        <th>Status</th>
                                        <th>Joined</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($user['full_name']); ?></strong><br>
                                                <small>@<?php echo htmlspecialchars($user['username']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td>
                                                <?php if ($user['admin_role']): ?>
                                                    <span class="badge admin"><?php echo ucfirst($user['admin_role']); ?></span>
                                                <?php else: ?>
                                                    <span class="badge user">User</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $user['feedback_count']; ?></td>
                                            <td>
                                                <span class="status <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo formatDate($user['created_at']); ?></td>
                                            <td>
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <form method="POST" action="admin.php?action=toggle_user_status" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                        <input type="hidden" name="is_active" value="<?php echo $user['is_active'] ? 0 : 1; ?>">
                                                        <button type="submit" class="btn btn-small <?php echo $user['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                                                            <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted">Current User</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

