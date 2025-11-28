<?php
/**
 * Feedback Submission Form
 * Client Feedback & Rating CMS
 */

require_once '../config/config.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        // Sanitize and validate input
        $client_name = sanitizeInput($_POST['client_name'] ?? '');
        $client_email = sanitizeInput($_POST['client_email'] ?? '');
        $client_phone = sanitizeInput($_POST['client_phone'] ?? '');
        $rating = (int)($_POST['rating'] ?? 0);
        $subject = sanitizeInput($_POST['subject'] ?? '');
        $comments = sanitizeInput($_POST['comments'] ?? '');
        $service_category = sanitizeInput($_POST['service_category'] ?? '');
        $is_public = isset($_POST['is_public']) ? 1 : 0;
        
        // Validation
        if (empty($client_name)) {
            $errors[] = 'Client name is required.';
        }
        
        if (!empty($client_email) && !validateEmail($client_email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        if ($rating < 1 || $rating > 5) {
            $errors[] = 'Please select a rating between 1 and 5 stars.';
        }
        
        if (empty($subject)) {
            $errors[] = 'Subject is required.';
        }
        
        if (empty($comments)) {
            $errors[] = 'Comments are required.';
        } elseif (strlen($comments) < 10) {
            $errors[] = 'Comments must be at least 10 characters long.';
        }
        
        // Save feedback if no errors
        if (empty($errors)) {
            try {
                $db = getDB();
                $submitted_by = isLoggedIn() ? $_SESSION['user_id'] : null;
                
                $stmt = $db->prepare("INSERT INTO feedback (client_name, client_email, client_phone, rating, subject, comments, service_category, is_public, submitted_by, is_approved) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                // Auto-approve if submitted by logged-in user, otherwise require approval
                $is_approved = isLoggedIn() ? 1 : 0;
                
                $stmt->execute([
                    $client_name,
                    $client_email ?: null,
                    $client_phone ?: null,
                    $rating,
                    $subject,
                    $comments,
                    $service_category ?: null,
                    $is_public,
                    $submitted_by,
                    $is_approved
                ]);
                
                $success = true;
                $success_message = isLoggedIn() 
                    ? 'Feedback submitted successfully!' 
                    : 'Feedback submitted successfully! It will be reviewed before being published.';
                setFlashMessage('success', $success_message);
                
                // Clear form data on success
                $_POST = [];
                
            } catch(Exception $e) {
                error_log("Feedback submission error: " . $e->getMessage());
                $errors[] = 'An error occurred while submitting feedback. Please try again.';
            }
        }
    }
}

// Get service categories for dropdown
$service_categories = [
    'Web Development',
    'Mobile Development',
    'Design',
    'Consulting',
    'Marketing',
    'Support',
    'Other'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Feedback - <?php echo APP_NAME; ?></title>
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
                    <a href="feedback.php" class="nav-link">View Feedback</a>
                    <a href="submit-feedback.php" class="nav-link active">Submit Feedback</a>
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
        <div class="feedback-form">
            <h1>Submit Feedback</h1>
            <p class="subtitle">Share your experience and help us improve our services</p>
            
            <?php displayFlashMessages(); ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (!$success): ?>
                <form method="POST" action="" class="feedback-submission-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="client_name">Your Name *</label>
                            <input type="text" id="client_name" name="client_name" 
                                   value="<?php echo htmlspecialchars($_POST['client_name'] ?? ''); ?>" 
                                   required maxlength="100">
                        </div>
                        
                        <div class="form-group">
                            <label for="client_email">Email Address</label>
                            <input type="email" id="client_email" name="client_email" 
                                   value="<?php echo htmlspecialchars($_POST['client_email'] ?? ''); ?>" 
                                   maxlength="100">
                            <small>Optional - for follow-up communication</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="client_phone">Phone Number</label>
                            <input type="tel" id="client_phone" name="client_phone" 
                                   value="<?php echo htmlspecialchars($_POST['client_phone'] ?? ''); ?>" 
                                   maxlength="20">
                            <small>Optional</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="service_category">Service Category</label>
                            <select id="service_category" name="service_category">
                                <option value="">Select a category</option>
                                <?php foreach ($service_categories as $category): ?>
                                    <option value="<?php echo htmlspecialchars($category); ?>" 
                                            <?php echo (($_POST['service_category'] ?? '') === $category) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="rating">Rating *</label>
                        <div class="star-rating-input">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" 
                                       <?php echo (($_POST['rating'] ?? 0) == $i) ? 'checked' : ''; ?> required>
                                <label for="star<?php echo $i; ?>" class="star">★</label>
                            <?php endfor; ?>
                        </div>
                        <small>Click on the stars to rate your experience</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Subject *</label>
                        <input type="text" id="subject" name="subject" 
                               value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>" 
                               required maxlength="200" 
                               placeholder="Brief summary of your feedback">
                    </div>
                    
                    <div class="form-group">
                        <label for="comments">Comments *</label>
                        <textarea id="comments" name="comments" rows="6" required 
                                  placeholder="Please share your detailed feedback, suggestions, or experience..."><?php echo htmlspecialchars($_POST['comments'] ?? ''); ?></textarea>
                        <small>Minimum 10 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_public" value="1" 
                                   <?php echo isset($_POST['is_public']) ? 'checked' : 'checked'; ?>>
                            Make this feedback public (visible to other visitors)
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Submit Feedback</button>
                        <?php if (isLoggedIn()): ?>
                            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <a href="index.php" class="btn btn-secondary">Back to Home</a>
                        <?php endif; ?>
                    </div>
                </form>
            <?php else: ?>
                <div class="success-message">
                    <h2>Thank You!</h2>
                    <p>Your feedback has been submitted successfully.</p>
                    <div class="form-actions">
                        <a href="submit-feedback.php" class="btn btn-primary">Submit Another</a>
                        <?php if (isLoggedIn()): ?>
                            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                        <?php else: ?>
                            <a href="index.php" class="btn btn-secondary">Back to Home</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Star rating interaction
        document.addEventListener('DOMContentLoaded', function() {
            const stars = document.querySelectorAll('.star-rating-input .star');
            const radioInputs = document.querySelectorAll('.star-rating-input input[type="radio"]');
            
            stars.forEach((star, index) => {
                star.addEventListener('mouseover', function() {
                    highlightStars(index + 1);
                });
                
                star.addEventListener('click', function() {
                    radioInputs[index].checked = true;
                    highlightStars(index + 1);
                });
            });
            
            document.querySelector('.star-rating-input').addEventListener('mouseleave', function() {
                const checkedInput = document.querySelector('.star-rating-input input[type="radio"]:checked');
                const rating = checkedInput ? parseInt(checkedInput.value) : 0;
                highlightStars(rating);
            });
            
            function highlightStars(rating) {
                stars.forEach((star, index) => {
                    if (index < rating) {
                        star.classList.add('highlighted');
                    } else {
                        star.classList.remove('highlighted');
                    }
                });
            }
            
            // Initialize with current selection
            const checkedInput = document.querySelector('.star-rating-input input[type="radio"]:checked');
            if (checkedInput) {
                highlightStars(parseInt(checkedInput.value));
            }
        });
    </script>
</body>
</html>

