-- Job Application System Database
-- Reference: MySQL Official Documentation - https://dev.mysql.com/doc/

-- Create database
CREATE DATABASE IF NOT EXISTS job_application_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE job_application_db;

-- Create job_applications table with proper constraints
CREATE TABLE job_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    position_applied VARCHAR(100) NOT NULL,
    experience_level ENUM('Entry Level', 'Mid Level', 'Senior Level', 'Executive') NOT NULL,
    cover_letter TEXT,
    cv_filename VARCHAR(255) NOT NULL,
    cv_original_name VARCHAR(255) NOT NULL,
    application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Pending', 'Reviewed', 'Shortlisted', 'Rejected') DEFAULT 'Pending',
    INDEX idx_email (email),
    INDEX idx_position (position_applied),
    INDEX idx_status (status),
    INDEX idx_application_date (application_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create positions table for referential integrity (optional enhancement)
CREATE TABLE positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    position_name VARCHAR(100) NOT NULL UNIQUE,
    department VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample positions
INSERT INTO positions (position_name, department) VALUES
('Frontend Developer', 'Technology'),
('Backend Developer', 'Technology'),
('Full Stack Developer', 'Technology'),
('UI/UX Designer', 'Design'),
('Project Manager', 'Management'),
('Quality Assurance Engineer', 'Technology');

-- Add foreign key constraint (optional)
-- ALTER TABLE job_applications ADD COLUMN position_id INT;
-- ALTER TABLE job_applications ADD CONSTRAINT fk_position 
-- FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE SET NULL;
