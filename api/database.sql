-- =============================================
-- BAUET e-Recruitment — Full Database Setup
-- Run this in phpMyAdmin or MySQL CLI
-- =============================================

CREATE DATABASE IF NOT EXISTS bauet_recruitment
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bauet_recruitment;

-- -----------------------------------------------
-- 1. Admins
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)  NOT NULL,
    email      VARCHAR(150)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- Default admin (password: admin1234)
INSERT INTO admins (name, email, password) VALUES
('Admin', 'admin@bauet.ac.bd', '$2y$12$eImiTXuWVxfM37uY4JANjQ==hashed_replace_me');
-- NOTE: Replace the password hash using PHP:
-- echo password_hash('admin1234', PASSWORD_BCRYPT);

-- -----------------------------------------------
-- 2. Applicants
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS applicants (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(150) NOT NULL,
    father_name    VARCHAR(150),
    mother_name    VARCHAR(150),
    dob            DATE,
    nationality    VARCHAR(50),
    religion       VARCHAR(50),
    gender         VARCHAR(20),
    national_id    VARCHAR(50),
    birth_reg      VARCHAR(50),
    passport_id    VARCHAR(50),
    marital_status VARCHAR(30),
    phone          VARCHAR(20)  NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    pin            VARCHAR(255) NOT NULL,
    department     VARCHAR(100),
    photo          VARCHAR(255),
    signature      VARCHAR(255),
    created_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------
-- 3. Addresses
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS addresses (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    type         ENUM('present','permanent') NOT NULL,
    village_road VARCHAR(200),
    district     VARCHAR(100),
    upazilla     VARCHAR(100),
    post_code    VARCHAR(20),
    FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE CASCADE
);

-- -----------------------------------------------
-- 4. Education
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS education (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id    INT NOT NULL,
    level           ENUM('SSC','HSC','Graduation','Masters') NOT NULL,
    examination     VARCHAR(100),
    roll            VARCHAR(50),
    group_name      VARCHAR(50),
    board           VARCHAR(100),
    university      VARCHAR(150),
    subject_degree  VARCHAR(100),
    result          VARCHAR(50),
    passing_year    YEAR,
    course_duration VARCHAR(50),
    FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE CASCADE
);

-- -----------------------------------------------
-- 5. Job Circulars
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS job_circulars (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    title            VARCHAR(200) NOT NULL,
    department       VARCHAR(100),
    description      TEXT,
    requirements     TEXT,
    salary_range     VARCHAR(100),
    application_fee  DECIMAL(10,2) DEFAULT 0.00,
    deadline         DATE,
    is_active        TINYINT(1)   DEFAULT 1,
    created_by       INT,
    created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id)
);

-- Sample job circulars
INSERT INTO job_circulars (title, department, description, requirements, salary_range, application_fee, deadline, created_by) VALUES
('Lecturer, Computer Science & Engineering', 'CSE', 'Full-time faculty position in CSE department.', 'M.Sc. in CSE or equivalent. Fresh graduates welcome.', 'As per BAUET Pay Scale', 500.00, '2026-03-15', 1),
('Assistant Professor, EEE', 'EEE', 'Seeking experienced faculty for EEE department.', 'Ph.D. preferred or 2+ years teaching experience.', 'Grade 6', 700.00, '2026-03-20', 1),
('Lab Assistant, Civil Engineering', 'Civil', 'Support laboratory operations.', 'Diploma in Civil Engineering required.', 'Grade 12', 300.00, '2026-03-25', 1),
('Office Assistant, Administration', 'Administration', 'General administrative duties.', 'HSC pass with computer literacy.', 'Grade 14', 200.00, '2026-04-10', 1);

-- -----------------------------------------------
-- 6. Applications
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS applications (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    job_id       INT NOT NULL,
    status       ENUM('pending','shortlisted','rejected') DEFAULT 'pending',
    applied_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_application (applicant_id, job_id),
    FOREIGN KEY (applicant_id) REFERENCES applicants(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id)       REFERENCES job_circulars(id) ON DELETE CASCADE
);

-- -----------------------------------------------
-- 7. Payments
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    applicant_id   INT NOT NULL,
    amount         DECIMAL(10,2),
    method         ENUM('bkash','nagad'),
    transaction_id VARCHAR(100) NOT NULL,
    status         ENUM('pending','verified','failed') DEFAULT 'pending',
    paid_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id),
    FOREIGN KEY (applicant_id)   REFERENCES applicants(id)
);

-- -----------------------------------------------
-- 8. Admit Cards
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS admit_cards (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    applicant_id   INT NOT NULL,
    exam_date      DATE,
    exam_time      VARCHAR(50),
    exam_center    VARCHAR(200),
    roll_number    VARCHAR(50) UNIQUE,
    generated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id),
    FOREIGN KEY (applicant_id)   REFERENCES applicants(id)
);
