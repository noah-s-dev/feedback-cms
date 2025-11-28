<?php
/**
 * Delete Feedback
 * Client Feedback & Rating CMS
 */

require_once '../config/config.php';

// Require login
requireLogin();

$feedback_id = (int)($_GET['id'] ?? 0);
$csrf_token = $_GET['token'] ?? '';

// Validate inputs
if ($feedback_id <= 0) {
    setFlashMessage('error', 'Invalid feedback ID.');
    header('Location: feedback.php');
    exit();
}

if (!verifyCSRFToken($csrf_token)) {
    setFlashMessage('error', 'Invalid security token.');
    header('Location: feedback.php');
    exit();
}

try {
    $db = getDB();
    
    // Get feedback and check permissions
    $stmt = $db->prepare("SELECT id, client_name, subject, submitted_by FROM feedback WHERE id = ?");
    $stmt->execute([$feedback_id]);
    $feedback = $stmt->fetch();
    
    if (!$feedback) {
        setFlashMessage('error', 'Feedback not found.');
        header('Location: feedback.php');
        exit();
    }
    
    // Check if user can delete this feedback
    if (!isAdmin() && $feedback['submitted_by'] != $_SESSION['user_id']) {
        setFlashMessage('error', 'You do not have permission to delete this feedback.');
        header('Location: feedback.php');
        exit();
    }
    
    // Delete the feedback
    $stmt = $db->prepare("DELETE FROM feedback WHERE id = ?");
    $stmt->execute([$feedback_id]);
    
    if ($stmt->rowCount() > 0) {
        setFlashMessage('success', 'Feedback "' . htmlspecialchars($feedback['subject']) . '" has been deleted successfully.');
    } else {
        setFlashMessage('error', 'Failed to delete feedback.');
    }
    
} catch(Exception $e) {
    error_log("Delete feedback error: " . $e->getMessage());
    setFlashMessage('error', 'An error occurred while deleting feedback.');
}

// Redirect back to feedback list
header('Location: feedback.php');
exit();
?>

