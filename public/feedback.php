<?php
/**
 * Feedback Viewing and Management
 * Client Feedback & Rating CMS
 */

require_once '../config/config.php';

// Get pagination parameters
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = min(MAX_FEEDBACK_PER_PAGE, max(1, (int)($_GET['per_page'] ?? FEEDBACK_PER_PAGE)));
$offset = ($page - 1) * $per_page;

// Get sorting parameters
$sort_by = $_GET['sort'] ?? 'created_at';
$sort_order = ($_GET['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

// Get filter parameters
$rating_filter = (int)($_GET['rating'] ?? 0);
$category_filter = sanitizeInput($_GET['category'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');

// Validate sort column
$allowed_sort_columns = ['created_at', 'rating', 'client_name', 'subject'];
if (!in_array($sort_by, $allowed_sort_columns)) {
    $sort_by = 'created_at';
}

try {
    $db = getDB();
    
    // Build WHERE clause
    $where_conditions = [];
    $params = [];
    
    // Base condition - only show approved feedback or user's own feedback
    if (isLoggedIn()) {
        $where_conditions[] = "(f.is_approved = 1 OR f.submitted_by = ?)";
        $params[] = $_SESSION['user_id'];
    } else {
        $where_conditions[] = "f.is_approved = 1 AND f.is_public = 1";
    }
    
    // Rating filter
    if ($rating_filter > 0 && $rating_filter <= 5) {
        $where_conditions[] = "f.rating = ?";
        $params[] = $rating_filter;
    }
    
    // Category filter
    if (!empty($category_filter)) {
        $where_conditions[] = "f.service_category = ?";
        $params[] = $category_filter;
    }
    
    // Search filter
    if (!empty($search)) {
        $where_conditions[] = "(f.client_name LIKE ? OR f.subject LIKE ? OR f.comments LIKE ?)";
        $search_param = '%' . $search . '%';
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count
    $count_sql = "SELECT COUNT(*) as total FROM feedback f WHERE " . $where_clause;
    $stmt = $db->prepare($count_sql);
    $stmt->execute($params);
    $total_feedback = $stmt->fetch()['total'];
    
    // Get feedback with pagination
    $sql = "SELECT f.*, u.username as submitted_by_username 
            FROM feedback f 
            LEFT JOIN users u ON f.submitted_by = u.id 
            WHERE " . $where_clause . " 
            ORDER BY f." . $sort_by . " " . $sort_order . " 
            LIMIT ? OFFSET ?";
    
    $params[] = $per_page;
    $params[] = $offset;
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $feedback_list = $stmt->fetchAll();
    
    // Get service categories for filter
    $stmt = $db->query("SELECT DISTINCT service_category FROM feedback WHERE service_category IS NOT NULL AND service_category != '' ORDER BY service_category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch(Exception $e) {
    error_log("Feedback viewing error: " . $e->getMessage());
    $feedback_list = [];
    $total_feedback = 0;
    $categories = [];
}

// Calculate pagination
$total_pages = ceil($total_feedback / $per_page);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php if (isLoggedIn()): ?>
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-brand">
                    <a href="dashboard.php"><?php echo APP_NAME; ?></a>
                </div>
                <div class="nav-menu">
                    <a href="dashboard.php" class="nav-link">Dashboard</a>
                    <a href="feedback.php" class="nav-link active">View Feedback</a>
                    <a href="submit-feedback.php" class="nav-link">Submit Feedback</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin.php" class="nav-link">Admin</a>
                    <?php endif; ?>
                    <div class="nav-user">
                        <span>Welcome, <?php echo htmlspecialchars(getCurrentUser()['full_name']); ?></span>
                        <a href="logout.php?token=<?php echo generateCSRFToken(); ?>" class="nav-link">Logout</a>
                    </div>
                </div>
            </div>
        </nav>
    <?php endif; ?>

    <div class="container">
        <div class="feedback-page">
            <div class="page-header">
                <h1>Client Feedback</h1>
                <p>Browse and manage feedback from our valued clients</p>
            </div>
            
            <?php displayFlashMessages(); ?>
            
            <!-- Filters and Search -->
            <div class="feedback-filters">
                <form method="GET" action="" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="search">Search:</label>
                            <input type="text" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Search by name, subject, or comments">
                        </div>
                        
                        <div class="filter-group">
                            <label for="rating">Rating:</label>
                            <select id="rating" name="rating">
                                <option value="">All Ratings</option>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $rating_filter == $i ? 'selected' : ''; ?>>
                                        <?php echo str_repeat('★', $i); ?> (<?php echo $i; ?> star<?php echo $i > 1 ? 's' : ''; ?>)
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="category">Category:</label>
                            <select id="category" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo htmlspecialchars($category); ?>" 
                                            <?php echo $category_filter === $category ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="sort">Sort by:</label>
                            <select id="sort" name="sort">
                                <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Date</option>
                                <option value="rating" <?php echo $sort_by === 'rating' ? 'selected' : ''; ?>>Rating</option>
                                <option value="client_name" <?php echo $sort_by === 'client_name' ? 'selected' : ''; ?>>Client Name</option>
                                <option value="subject" <?php echo $sort_by === 'subject' ? 'selected' : ''; ?>>Subject</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="order">Order:</label>
                            <select id="order" name="order">
                                <option value="desc" <?php echo $sort_order === 'desc' ? 'selected' : ''; ?>>Descending</option>
                                <option value="asc" <?php echo $sort_order === 'asc' ? 'selected' : ''; ?>>Ascending</option>
                            </select>
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="feedback.php" class="btn btn-secondary">Clear</a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Results Summary -->
            <div class="results-summary">
                <p>Showing <?php echo number_format(count($feedback_list)); ?> of <?php echo number_format($total_feedback); ?> feedback entries</p>
                <?php if (isLoggedIn()): ?>
                    <a href="submit-feedback.php" class="btn btn-primary">Submit New Feedback</a>
                <?php endif; ?>
            </div>
            
            <!-- Feedback List -->
            <?php if (!empty($feedback_list)): ?>
                <div class="feedback-list">
                    <?php foreach ($feedback_list as $feedback): ?>
                        <div class="feedback-item" data-id="<?php echo $feedback['id']; ?>">
                            <div class="feedback-header">
                                <div class="feedback-client">
                                    <h3><?php echo htmlspecialchars($feedback['client_name']); ?></h3>
                                    <?php if ($feedback['service_category']): ?>
                                        <span class="category"><?php echo htmlspecialchars($feedback['service_category']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!$feedback['is_approved']): ?>
                                        <span class="status pending">Pending Approval</span>
                                    <?php endif; ?>
                                    <?php if (!$feedback['is_public']): ?>
                                        <span class="status private">Private</span>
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
                                        <span class="feedback-submitter">Submitted by <?php echo htmlspecialchars($feedback['submitted_by_username']); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (isLoggedIn() && (isAdmin() || $feedback['submitted_by'] == $_SESSION['user_id'])): ?>
                                    <div class="feedback-actions">
                                        <a href="edit-feedback.php?id=<?php echo $feedback['id']; ?>" class="btn btn-small btn-secondary">Edit</a>
                                        <a href="delete-feedback.php?id=<?php echo $feedback['id']; ?>&token=<?php echo generateCSRFToken(); ?>" 
                                           class="btn btn-small btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this feedback?')">Delete</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php
                        $query_params = $_GET;
                        unset($query_params['page']);
                        $base_url = 'feedback.php?' . http_build_query($query_params);
                        $base_url .= empty($query_params) ? 'page=' : '&page=';
                        ?>
                        
                        <?php if ($page > 1): ?>
                            <a href="<?php echo $base_url . '1'; ?>" class="page-link">First</a>
                            <a href="<?php echo $base_url . ($page - 1); ?>" class="page-link">Previous</a>
                        <?php endif; ?>
                        
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <a href="<?php echo $base_url . $i; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="<?php echo $base_url . ($page + 1); ?>" class="page-link">Next</a>
                            <a href="<?php echo $base_url . $total_pages; ?>" class="page-link">Last</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-feedback">
                    <h3>No feedback found</h3>
                    <p>No feedback matches your current filters.</p>
                    <?php if (isLoggedIn()): ?>
                        <a href="submit-feedback.php" class="btn btn-primary">Submit the First Feedback</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

