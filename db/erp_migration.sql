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
