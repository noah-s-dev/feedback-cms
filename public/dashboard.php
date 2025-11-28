<?php
/**
 * User Dashboard
 * Client Feedback & Rating CMS
 */

require_once '../config/config.php';

// Require login
requireLogin();

$user = getCurrentUser();

// Get feedback statistics
try {
    $db = getDB();
    
    // Get overall stats
    $stmt = $db->query("SELECT * FROM feedback_stats");
    $stats = $stmt->fetch();
    
    // Get recent feedback
    $stmt = $db->prepare("SELECT * FROM recent_feedback LIMIT 5");
    $stmt->execute();
    $recent_feedback = $stmt->fetchAll();
    
    // Get user's submitted feedback count (if any)
    $stmt = $db->prepare("SELECT COUNT(*) as user_feedback_count FROM feedback WHERE submitted_by = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_stats = $stmt->fetch();
    
} catch(Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $stats = null;
    $recent_feedback = [];
    $user_stats = ['user_feedback_count' => 0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <a href="dashboard.php"><?php echo APP_NAME; ?></a>
            </div>
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-link active">Dashboard</a>
                <a href="feedback.php" class="nav-link">View Feedback</a>
                <a href="submit-feedback.php" class="nav-link">Submit Feedback</a>
                <?php if (isAdmin()): ?>
                    <a href="admin.php" class="nav-link">Admin</a>
                <?php endif; ?>
                <div class="nav-user">
                    <span>Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
                    <a href="logout.php?token=<?php echo generateCSRFToken(); ?>" class="nav-link">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="dashboard">
            <?php displayFlashMessages(); ?>
            
            <div class="dashboard-header">
                <h1>Dashboard</h1>
                <p>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</p>
            </div>

            <div class="stats-grid">
                <?php if ($stats): ?>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($stats['total_feedback']); ?></div>
                        <div class="stat-label">Total Feedback</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($stats['average_rating'], 1); ?></div>
                        <div class="stat-label">Average Rating</div>
                        <div class="stat-extra"><?php echo generateStarRating(round($stats['average_rating'])); ?></div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($stats['public_feedback']); ?></div>
                        <div class="stat-label">Public Reviews</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($user_stats['user_feedback_count']); ?></div>
                        <div class="stat-label">Your Submissions</div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="dashboard-content">
                <div class="dashboard-section">
                    <h2>Quick Actions</h2>
                    <div class="action-buttons">
                        <a href="submit-feedback.php" class="btn btn-primary">Submit New Feedback</a>
                        <a href="feedback.php" class="btn btn-secondary">View All Feedback</a>
                        <?php if (isAdmin()): ?>
                            <a href="admin.php" class="btn btn-admin">Admin Panel</a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($recent_feedback)): ?>
                    <div class="dashboard-section">
                        <h2>Recent Feedback</h2>
                        <div class="feedback-list">
                            <?php foreach ($recent_feedback as $feedback): ?>
                                <div class="feedback-item">
                                    <div class="feedback-header">
                                        <div class="feedback-client">
                                            <strong><?php echo htmlspecialchars($feedback['client_name']); ?></strong>
                                            <?php if ($feedback['service_category']): ?>
                                                <span class="category"><?php echo htmlspecialchars($feedback['service_category']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="feedback-rating">
                                            <?php echo generateStarRating($feedback['rating']); ?>
                                        </div>
                                    </div>
                                    <div class="feedback-subject">
                                        <?php echo htmlspecialchars($feedback['subject']); ?>
                                    </div>
                                    <div class="feedback-comments">
                                        <?php echo htmlspecialchars(truncateText($feedback['comments'], 150)); ?>
                                    </div>
                                    <div class="feedback-meta">
                                        <span class="feedback-date"><?php echo formatDate($feedback['created_at']); ?></span>
                                        <?php if ($feedback['submitted_by_username']): ?>
                                            <span class="feedback-submitter">by <?php echo htmlspecialchars($feedback['submitted_by_username']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="section-footer">
                            <a href="feedback.php" class="btn btn-outline">View All Feedback</a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($stats): ?>
                    <div class="dashboard-section">
                        <h2>Rating Distribution</h2>
                        <div class="rating-distribution">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <?php 
                                $count = $stats[$i === 5 ? 'five_star' : ($i === 4 ? 'four_star' : ($i === 3 ? 'three_star' : ($i === 2 ? 'two_star' : 'one_star')))];
                                $percentage = $stats['total_feedback'] > 0 ? ($count / $stats['total_feedback']) * 100 : 0;
                                ?>
                                <div class="rating-bar">
                                    <div class="rating-label">
                                        <span class="stars"><?php echo str_repeat('★', $i); ?></span>
                                        <span class="count"><?php echo $count; ?></span>
                                    </div>
                                    <div class="rating-progress">
                                        <div class="rating-fill" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <div class="rating-percentage"><?php echo number_format($percentage, 1); ?>%</div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

