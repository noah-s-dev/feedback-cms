<?php
/**
 * Home Page - Public Feedback Display
 * Client Feedback & Rating
 */

require_once '../config/config.php';

// Get pagination parameters for public feedback
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 6; // Show fewer items on home page
$offset = ($page - 1) * $per_page;

try {
    $db = getDB();
    
    // Get overall statistics
    $stmt = $db->query("SELECT * FROM feedback_stats");
    $stats = $stmt->fetch();
    
    // Get recent public feedback
    $stmt = $db->prepare("SELECT f.*, u.username as submitted_by_username 
                         FROM feedback f 
                         LEFT JOIN users u ON f.submitted_by = u.id 
                         WHERE f.is_approved = 1 AND f.is_public = 1 
                         ORDER BY f.created_at DESC 
                         LIMIT ? OFFSET ?");
    $stmt->execute([$per_page, $offset]);
    $public_feedback = $stmt->fetchAll();
    
    // Get total count of public feedback for pagination
    $stmt = $db->query("SELECT COUNT(*) as total FROM feedback WHERE is_approved = 1 AND is_public = 1");
    $total_public = $stmt->fetch()['total'];
    
    // Get service categories with feedback counts
    $stmt = $db->query("SELECT service_category, COUNT(*) as count, AVG(rating) as avg_rating 
                       FROM feedback 
                       WHERE is_approved = 1 AND is_public = 1 AND service_category IS NOT NULL AND service_category != '' 
                       GROUP BY service_category 
                       ORDER BY count DESC");
    $categories_stats = $stmt->fetchAll();
    
} catch(Exception $e) {
    error_log("Home page error: " . $e->getMessage());
    $stats = null;
    $public_feedback = [];
    $total_public = 0;
    $categories_stats = [];
}

$total_pages = ceil($total_public / $per_page);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Client Feedback & Reviews</title>
    <link rel="stylesheet" href="css/style.css">
    <meta name="description" content="Read authentic client feedback and reviews. See what our customers say about our services.">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <a href="index.php"><?php echo APP_NAME; ?></a>
            </div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link active">Home</a>
                <a href="feedback.php" class="nav-link">All Feedback</a>
                <a href="submit-feedback.php" class="nav-link">Submit Feedback</a>
                <?php if (isLoggedIn()): ?>
                    <a href="dashboard.php" class="nav-link">Dashboard</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin.php" class="nav-link">Admin</a>
                    <?php endif; ?>
                    <div class="nav-user">
                        <span>Welcome, <?php echo htmlspecialchars(getCurrentUser()['full_name']); ?></span>
                        <a href="logout.php?token=<?php echo generateCSRFToken(); ?>" class="nav-link">Logout</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="nav-link">Login</a>
                    <a href="register.php" class="nav-link">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="hero-section">
        <div class="container">
            <div class="hero-content">
                <h1>Client Feedback & Rating</h1>
                <p class="hero-subtitle">See what our valued clients say about our services</p>
                
                <?php if ($stats && $stats['total_feedback'] > 0): ?>
                    <div class="hero-stats">
                        <div class="hero-rating">
                            <div class="rating-display">
                                <span class="rating-number"><?php echo number_format($stats['average_rating'], 1); ?></span>
                                <div class="rating-stars">
                                    <?php echo generateStarRating(round($stats['average_rating'])); ?>
                                </div>
                            </div>
                            <div class="rating-text">
                                <p>Average rating from <strong><?php echo number_format($stats['total_feedback']); ?></strong> reviews</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="hero-actions">
                    <a href="submit-feedback.php" class="btn btn-primary btn-large">Share Your Experience</a>
                    <a href="feedback.php" class="btn btn-secondary btn-large">View All Reviews</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php displayFlashMessages(); ?>
        
        <?php if ($stats && $stats['total_feedback'] > 0): ?>
            <!-- Rating Overview -->
            <section class="rating-overview">
                <h2>Rating Overview</h2>
                <div class="overview-grid">
                    <div class="overview-card">
                        <div class="overview-number"><?php echo number_format($stats['total_feedback']); ?></div>
                        <div class="overview-label">Total Reviews</div>
                    </div>
                    <div class="overview-card">
                        <div class="overview-number"><?php echo number_format($stats['average_rating'], 1); ?></div>
                        <div class="overview-label">Average Rating</div>
                        <div class="overview-extra"><?php echo generateStarRating(round($stats['average_rating'])); ?></div>
                    </div>
                    <div class="overview-card">
                        <div class="overview-number"><?php echo number_format($stats['five_star']); ?></div>
                        <div class="overview-label">5-Star Reviews</div>
                    </div>
                    <div class="overview-card">
                        <div class="overview-number"><?php echo number_format($stats['public_feedback']); ?></div>
                        <div class="overview-label">Public Reviews</div>
                    </div>
                </div>
                
                <!-- Rating Distribution -->
                <div class="rating-distribution">
                    <h3>Rating Distribution</h3>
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
            </section>
        <?php endif; ?>
        
        <?php if (!empty($categories_stats)): ?>
            <!-- Service Categories -->
            <section class="service-categories">
                <h2>Reviews by Service Category</h2>
                <div class="categories-grid">
                    <?php foreach ($categories_stats as $category): ?>
                        <div class="category-card">
                            <h3><?php echo htmlspecialchars($category['service_category']); ?></h3>
                            <div class="category-rating">
                                <?php echo generateStarRating(round($category['avg_rating'])); ?>
                                <span class="category-avg"><?php echo number_format($category['avg_rating'], 1); ?></span>
                            </div>
                            <div class="category-count"><?php echo $category['count']; ?> review<?php echo $category['count'] > 1 ? 's' : ''; ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
        
        <!-- Recent Feedback -->
        <?php if (!empty($public_feedback)): ?>
            <section class="recent-feedback">
                <h2>Recent Client Feedback</h2>
                <div class="feedback-grid">
                    <?php foreach ($public_feedback as $feedback): ?>
                        <div class="feedback-card">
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
                                <p><?php echo htmlspecialchars(truncateText($feedback['comments'], 200)); ?></p>
                            </div>
                            
                            <div class="feedback-meta">
                                <span class="feedback-date"><?php echo formatDate($feedback['created_at']); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="index.php?page=1" class="page-link">First</a>
                            <a href="index.php?page=<?php echo $page - 1; ?>" class="page-link">Previous</a>
                        <?php endif; ?>
                        
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <a href="index.php?page=<?php echo $i; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="index.php?page=<?php echo $page + 1; ?>" class="page-link">Next</a>
                            <a href="index.php?page=<?php echo $total_pages; ?>" class="page-link">Last</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <div class="section-footer">
                    <a href="feedback.php" class="btn btn-outline">View All Feedback</a>
                </div>
            </section>
        <?php else: ?>
            <section class="no-feedback">
                <h2>No Public Feedback Yet</h2>
                <p>Be the first to share your experience with our services!</p>
                <a href="submit-feedback.php" class="btn btn-primary">Submit First Review</a>
            </section>
        <?php endif; ?>
        
        <!-- Call to Action -->
        <section class="cta-section">
            <div class="cta-content">
                <h2>Share Your Experience</h2>
                <p>Your feedback helps us improve our services and helps other clients make informed decisions.</p>
                <a href="submit-feedback.php" class="btn btn-primary btn-large">Submit Your Feedback</a>
            </div>
        </section>
    </div>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><?php echo APP_NAME; ?></h3>
                    <p>Collecting and showcasing authentic client feedback to build trust and improve services.</p>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="feedback.php">All Feedback</a></li>
                        <li><a href="submit-feedback.php">Submit Feedback</a></li>
                        <?php if (!isLoggedIn()): ?>
                            <li><a href="login.php">Login</a></li>
                            <li><a href="register.php">Register</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Statistics</h4>
                    <?php if ($stats): ?>
                        <ul>
                            <li><?php echo number_format($stats['total_feedback']); ?> Total Reviews</li>
                            <li><?php echo number_format($stats['average_rating'], 1); ?> Average Rating</li>
                            <li><?php echo number_format($stats['public_feedback']); ?> Public Reviews</li>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
                <div class="text-center my-2">
                    <div>
                        <span class="text-">Developed by </span>
                        <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>

