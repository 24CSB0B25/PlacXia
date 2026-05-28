-- Placxia College Placement Management System
-- Database Schema

CREATE DATABASE IF NOT EXISTS placxia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE placxia;

-- ─────────────────────────────────────────
-- USERS (shared across all roles)
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(191) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('student','recruiter','officer') NOT NULL DEFAULT 'student',
    avatar      VARCHAR(255) DEFAULT NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ─────────────────────────────────────────
-- STUDENT PROFILES
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS student_profiles (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL UNIQUE,
    roll_number      VARCHAR(30)  DEFAULT NULL,
    branch           VARCHAR(80)  NOT NULL,
    semester         TINYINT UNSIGNED DEFAULT 1,
    cgpa             DECIMAL(4,2) DEFAULT 0.00,
    gender           ENUM('male','female','other') DEFAULT 'male',
    phone            VARCHAR(20)  DEFAULT NULL,
    linkedin_url     VARCHAR(255) DEFAULT NULL,
    github_url       VARCHAR(255) DEFAULT NULL,
    skills           TEXT         DEFAULT NULL,
    resume_path      VARCHAR(255) DEFAULT NULL,
    placement_status ENUM('not_placed','placed','opted_out') DEFAULT 'not_placed',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- COMPANIES  (linked to recruiter user)
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS companies (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL UNIQUE,
    name           VARCHAR(150) NOT NULL,
    website        VARCHAR(255) DEFAULT NULL,
    industry       VARCHAR(100) DEFAULT NULL,
    description    TEXT         DEFAULT NULL,
    logo_path      VARCHAR(255) DEFAULT NULL,
    approved       TINYINT(1) NOT NULL DEFAULT 0,
    approved_by    INT UNSIGNED DEFAULT NULL,
    approved_at    TIMESTAMP   DEFAULT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ─────────────────────────────────────────
-- JOBS
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS jobs (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id       INT UNSIGNED NOT NULL,
    title            VARCHAR(150) NOT NULL,
    description      TEXT         DEFAULT NULL,
    location         VARCHAR(100) DEFAULT NULL,
    job_type         ENUM('full_time','internship','part_time') DEFAULT 'full_time',
    salary_lpa       DECIMAL(6,2) DEFAULT NULL,
    min_cgpa         DECIMAL(4,2) DEFAULT 0.00,
    allowed_branches TEXT         DEFAULT NULL,  -- JSON array e.g. ["CSE","IT","ECE"]
    backlog_allowed  TINYINT(1)   DEFAULT 0,
    deadline         DATE         DEFAULT NULL,
    status           ENUM('pending','approved','rejected','closed') DEFAULT 'pending',
    approved_by      INT UNSIGNED DEFAULT NULL,
    approved_at      TIMESTAMP   DEFAULT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id)  REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ─────────────────────────────────────────
-- APPLICATIONS
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS applications (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id       INT UNSIGNED NOT NULL,
    student_id   INT UNSIGNED NOT NULL,   -- users.id
    status       ENUM('applied','shortlisted','interview_scheduled','offered','rejected') DEFAULT 'applied',
    cover_letter TEXT DEFAULT NULL,
    applied_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_job_student (job_id, student_id),
    FOREIGN KEY (job_id)     REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- INTERVIEW SLOTS (officer schedules)
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS interview_slots (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id         INT UNSIGNED NOT NULL,
    application_id INT UNSIGNED NOT NULL,
    scheduled_at   DATETIME NOT NULL,
    venue          VARCHAR(200) DEFAULT NULL,
    mode           ENUM('online','offline') DEFAULT 'offline',
    notes          TEXT DEFAULT NULL,
    created_by     INT UNSIGNED DEFAULT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id)         REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by)     REFERENCES users(id) ON DELETE SET NULL
);

-- ─────────────────────────────────────────
-- NOTIFICATIONS
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    title      VARCHAR(200) NOT NULL,
    message    TEXT         NOT NULL,
    link       VARCHAR(255) DEFAULT NULL,
    is_read    TINYINT(1)  NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- SEED DATA
-- ─────────────────────────────────────────
-- Officer account  (password: officer123)
INSERT INTO users (name, email, password, role) VALUES
('Dr. Placement Officer', 'officer@placxia.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'officer');

-- Demo student (password: student123)
INSERT INTO users (name, email, password, role) VALUES
('Rahul Sharma', 'rahul@placxia.edu', '$2y$10$TKh8H1.PFR1OZHwM5T4xSeAGCfAg1lEFjv0k5plJb7jyEwTM6lMJe', 'student');

INSERT INTO student_profiles (user_id, roll_number, branch, semester, cgpa, phone, skills)
VALUES (2, '21CSE001', 'CSE', 8, 8.50, '9876543210', 'Python,Java,React,MySQL');

-- Demo recruiter (password: recruiter123)
INSERT INTO users (name, email, password, role) VALUES
('Priya Mehta', 'priya@techcorp.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter');

INSERT INTO companies (user_id, name, website, industry, description, approved)
VALUES (3, 'TechCorp India', 'https://techcorp.example', 'Information Technology', 'Leading IT services company.', 1);

-- Demo job
INSERT INTO jobs (company_id, title, description, location, job_type, salary_lpa, min_cgpa, allowed_branches, backlog_allowed, deadline, status, approved_by, approved_at)
VALUES (1, 'Software Engineer', 'Develop and maintain scalable web applications.', 'Bangalore', 'full_time', 12.00, 7.00, '["CSE","IT","ECE"]', 0, '2026-05-31', 'approved', 1, NOW());
