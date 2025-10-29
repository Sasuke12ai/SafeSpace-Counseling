-- ====================================================================
-- Project: SafeSpace Counseling Portal
-- Purpose: Creates the three required database tables for sign-up/in,
--          appointments, and confidential concerns.
-- Database: MySQL / MariaDB (Compatible with most SQL clients)
-- ====================================================================

-- 1. DROP TABLES (Optional: Use this if you need to reset the schema)
-- WARNING: This will DELETE all existing data!
-- DROP TABLE IF EXISTS full_concerns;
-- DROP TABLE IF EXISTS appointments;
-- DROP TABLE IF EXISTS students;


-- ====================================================================
-- TABLE 1: students (Authentication and User Profile)
-- ====================================================================
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- The unique identifier used across all application data
    student_id VARCHAR(50) NOT NULL UNIQUE, 
    
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    
    -- Stores the securely HASHED password (REQUIRED for sign-in/up)
    password_hash VARCHAR(255) NOT NULL, 
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX (student_id),
    INDEX (email)
);


-- ====================================================================
-- TABLE 2: appointments (Scheduling and Session Status)
-- ====================================================================
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Links appointment to a student record
    author_id VARCHAR(50) NOT NULL, 
    
    counselor VARCHAR(100) DEFAULT 'Assigned Counselor',
    datetime DATETIME NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending', -- 'pending', 'confirmed', 'cancelled', 'completed'
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP, 

    -- Optional Foreign Key check
    -- FOREIGN KEY (author_id) REFERENCES students(student_id) ON DELETE CASCADE,
    
    INDEX (author_id),
    INDEX (datetime),
    INDEX (status)
);


-- ====================================================================
-- TABLE 3: full_concerns (Confidential Report Details)
-- ====================================================================
CREATE TABLE full_concerns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Links concern details to a student record
    author_id VARCHAR(50) NOT NULL, 
    
    concern_type VARCHAR(50) NOT NULL, 
    detail TEXT NOT NULL, 
    preferred_contact VARCHAR(100) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new', -- 'new', 'in-progress', 'resolved'
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Optional Foreign Key check
    -- FOREIGN KEY (author_id) REFERENCES students(student_id) ON DELETE CASCADE,
    
    INDEX (author_id),
    INDEX (concern_type),
    INDEX (status)
);


-- ====================================================================
-- DATA INJECTION (Optional: Insert a Test User)
-- ====================================================================

-- Insert a test user for immediate sign-in testing with the student ID 'STU-1001'.
-- Password is intentionally hashed.
INSERT INTO students (student_id, first_name, last_name, email, password_hash)
VALUES (
    'STU-1001', 
    'Test', 
    'Student', 
    'test.student@safespace.edu', 
    -- Placeholder hash for the password 'password123' (You MUST replace this with a real hash in production)
    '$2y$10$wN0oG6B8kP2A7Z5R4Q3Y1uC5T9V8X7W6' 
);