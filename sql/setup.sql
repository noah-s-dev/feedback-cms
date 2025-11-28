-- Client Feedback & Rating Database Setup
-- This file creates the necessary database and tables for the feedback system

-- Create database
CREATE DATABASE IF NOT EXISTS feedback_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE feedback_cms;

-- Create users table for authentication
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Create feedback table
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_name VARCHAR(100) NOT NULL,
    client_email VARCHAR(100) NULL,
    client_phone VARCHAR(20) NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    subject VARCHAR(200) NOT NULL,
    comments TEXT NOT NULL,
    service_category VARCHAR(100) NULL,
    is_public BOOLEAN DEFAULT TRUE,
    is_approved BOOLEAN DEFAULT FALSE,
    submitted_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (submitted_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_rating (rating),
    INDEX idx_created_at (created_at),
    INDEX idx_is_public (is_public),
    INDEX idx_is_approved (is_approved)
);

-- Create admin users table for system administrators
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    role ENUM('admin', 'moderator') DEFAULT 'moderator',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_admin_user (user_id)
);

-- Insert sample admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name) VALUES 
('admin', 'admin@example.com', '$2y$10$HrxCigsHG5trI6S/lOBsn.HsJ598ooFPhIX8oF1HrqK66jZF8BJnK', 'System Administrator');

-- Make the first user an admin
INSERT INTO admin_users (user_id, role) VALUES (1, 'admin');

-- Insert sample feedback data
INSERT INTO feedback (client_name, client_email, rating, subject, comments, service_category, is_approved) VALUES
('John Smith', 'john@example.com', 5, 'Excellent Service', 'The team provided outstanding support and delivered exactly what we needed. Highly recommended!', 'Web Development', TRUE),
('Sarah Johnson', 'sarah@example.com', 4, 'Great Experience', 'Professional service with quick turnaround time. Very satisfied with the results.', 'Design', TRUE),
('Mike Wilson', 'mike@example.com', 5, 'Top Quality Work', 'Exceeded our expectations in every way. Will definitely work with them again.', 'Consulting', TRUE),
('Emily Davis', 'emily@example.com', 4, 'Good Communication', 'Clear communication throughout the project. Minor delays but overall good experience.', 'Web Development', TRUE),
('Robert Brown', 'robert@example.com', 5, 'Highly Professional', 'Attention to detail and professional approach made this project a success.', 'Design', TRUE);

-- Create view for feedback statistics
CREATE VIEW feedback_stats AS
SELECT 
    COUNT(*) as total_feedback,
    AVG(rating) as average_rating,
    COUNT(CASE WHEN rating = 5 THEN 1 END) as five_star,
    COUNT(CASE WHEN rating = 4 THEN 1 END) as four_star,
    COUNT(CASE WHEN rating = 3 THEN 1 END) as three_star,
    COUNT(CASE WHEN rating = 2 THEN 1 END) as two_star,
    COUNT(CASE WHEN rating = 1 THEN 1 END) as one_star,
    COUNT(CASE WHEN is_public = TRUE AND is_approved = TRUE THEN 1 END) as public_feedback
FROM feedback;

-- Create view for recent feedback
CREATE VIEW recent_feedback AS
SELECT 
    f.*,
    u.username as submitted_by_username
FROM feedback f
LEFT JOIN users u ON f.submitted_by = u.id
WHERE f.is_approved = TRUE
ORDER BY f.created_at DESC;

