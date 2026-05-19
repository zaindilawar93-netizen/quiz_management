-- Quiz Management System Database Schema

SET FOREIGN_KEY_CHECKS = 0;

-- Drop tables if they exist to allow a clean re-import
DROP TABLE IF EXISTS answers;
DROP TABLE IF EXISTS attempts;
DROP TABLE IF EXISTS quiz_assignments;
DROP TABLE IF EXISTS options;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS quiz_checkers;
DROP TABLE IF EXISTS quizzes;
DROP TABLE IF EXISTS users;

-- Table: users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table: quizzes
CREATE TABLE IF NOT EXISTS quizzes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    total_marks INT DEFAULT 0,
    passing_marks INT DEFAULT 0,
    time_limit INT COMMENT 'Time limit in minutes',
    start_date DATETIME,
    end_date DATETIME,
    shuffle_questions BOOLEAN DEFAULT FALSE,
    negative_marking BOOLEAN DEFAULT FALSE,
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    publish_results TINYINT(1) DEFAULT 0,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Table: quiz_checkers
CREATE TABLE IF NOT EXISTS quiz_checkers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT,
    user_id INT,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table: questions
CREATE TABLE IF NOT EXISTS questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT,
    question_text TEXT NOT NULL,
    type ENUM('mcq', 'true_false', 'short_answer') NOT NULL,
    marks INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table: options
CREATE TABLE IF NOT EXISTS options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT,
    option_text TEXT NOT NULL,
    is_correct BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table: quiz_assignments
CREATE TABLE IF NOT EXISTS quiz_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT,
    user_id INT,
    status ENUM('pending', 'attempted') DEFAULT 'pending',
    due_date DATETIME,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table: attempts
CREATE TABLE IF NOT EXISTS attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT,
    user_id INT,
    student_info_name VARCHAR(255) NULL,
    student_info_roll_no VARCHAR(100) NULL,
    student_info_class VARCHAR(100) NULL,
    student_info_reg_no VARCHAR(100) NULL,
    start_time DATETIME,
    end_time DATETIME,
    score DECIMAL(10,2) DEFAULT 0,
    result ENUM('pass', 'fail', 'pending') DEFAULT 'pending',
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table: answers
CREATE TABLE IF NOT EXISTS answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id INT,
    question_id INT,
    selected_option INT NULL,
    short_answer_text TEXT NULL,
    is_correct BOOLEAN DEFAULT FALSE,
    marks_obtained DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Initial Seed Data (Optional)
INSERT INTO users (name, email, password, role) VALUES 
('Admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Teacher', 'teacher@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher'),
('Student', 'student@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student');

-- Sample Quiz 1: PHP Basics
INSERT INTO quizzes (title, description, total_marks, passing_marks, time_limit, status, publish_results, created_by) 
VALUES ('PHP Basics Quiz', 'Test your fundamental knowledge of PHP programming.', 10, 5, 10, 'published', 1, 1);

-- Questions for Quiz 1
INSERT INTO questions (quiz_id, question_text, type, marks) VALUES (1, 'What does PHP stand for?', 'mcq', 5);
SET @last_q1 = LAST_INSERT_ID();
INSERT INTO options (question_id, option_text, is_correct) VALUES 
(@last_q1, 'Personal Home Page', 0),
(@last_q1, 'PHP: Hypertext Preprocessor', 1),
(@last_q1, 'Private Hypertext Processor', 0),
(@last_q1, 'Pre-processed Hypertext Page', 0);

INSERT INTO questions (quiz_id, question_text, type, marks) VALUES (1, 'PHP is a client-side scripting language.', 'true_false', 5);
SET @last_q2 = LAST_INSERT_ID();
INSERT INTO options (question_id, option_text, is_correct) VALUES 
(@last_q2, 'True', 0),
(@last_q2, 'False', 1);

-- Sample Quiz 2: General Knowledge
INSERT INTO quizzes (title, description, total_marks, passing_marks, time_limit, status, publish_results, created_by) 
VALUES ('General Knowledge', 'A quick quiz about world facts.', 10, 6, 5, 'published', 1, 1);

-- Questions for Quiz 2
INSERT INTO questions (quiz_id, question_text, type, marks) VALUES (2, 'Which planet is known as the Red Planet?', 'mcq', 5);
SET @last_q3 = LAST_INSERT_ID();
INSERT INTO options (question_id, option_text, is_correct) VALUES 
(@last_q3, 'Venus', 0),
(@last_q3, 'Mars', 1),
(@last_q3, 'Jupiter', 0),
(@last_q3, 'Saturn', 0);

INSERT INTO questions (quiz_id, question_text, type, marks) VALUES (2, 'The Great Wall of China is visible from the Moon.', 'true_false', 5);
SET @last_q4 = LAST_INSERT_ID();
INSERT INTO options (question_id, option_text, is_correct) VALUES 
(@last_q4, 'True', 0),
(@last_q4, 'False', 1);

-- Assign Quiz 1 to the Student
INSERT INTO quiz_assignments (quiz_id, user_id, status, due_date) VALUES (1, 3, 'pending', DATE_ADD(NOW(), INTERVAL 7 DAY));
INSERT INTO quiz_assignments (quiz_id, user_id, status, due_date) VALUES (2, 3, 'pending', DATE_ADD(NOW(), INTERVAL 7 DAY));

SET FOREIGN_KEY_CHECKS = 1;
-- University ERP Migration Script

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Departments Table
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Sessions Table
CREATE TABLE IF NOT EXISTS academic_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL, -- e.g. 2023-2027
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Classes Table
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department_id INT,
    name VARCHAR(255) NOT NULL, -- e.g. BBA-26
    semester INT DEFAULT 1,
    section VARCHAR(50),
    shift ENUM('Morning', 'Evening') DEFAULT 'Morning',
    start_year INT,
    end_year INT,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Courses Table
CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department_id INT,
    class_id INT,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50),
    credits INT DEFAULT 3,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Teacher Departments (Many-to-Many)
CREATE TABLE IF NOT EXISTS teacher_departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT,
    department_id INT,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Course Allocation Table
CREATE TABLE IF NOT EXISTS course_allocations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT,
    department_id INT,
    class_id INT,
    course_id INT,
    academic_session_id INT,
    allocated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 7. Student Profiles Table (Extending Users)
CREATE TABLE IF NOT EXISTS student_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    department_id INT,
    class_id INT,
    course_id INT,
    academic_session_id INT,
    shift ENUM('Morning', 'Evening') DEFAULT 'Morning',
    roll_no VARCHAR(100),
    registration_no VARCHAR(100),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. Add Course ID to Quizzes
ALTER TABLE quizzes ADD COLUMN IF NOT EXISTS course_id INT;
ALTER TABLE quizzes ADD FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL;

SET FOREIGN_KEY_CHECKS = 1;
