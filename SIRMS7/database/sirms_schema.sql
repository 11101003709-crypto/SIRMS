-- 1. Drop child tables first
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS profile_revisions;

-- 2. Drop the Week 5 tables
-- 2. Drop the Week 11 address tables first
DROP TABLE IF EXISTS villages;
DROP TABLE IF EXISTS gewogs;
DROP TABLE IF EXISTS dzongkhags;

-- 3. Drop the Week 5 tables
DROP TABLE IF EXISTS students;

-- 3. Create your Week 5 students table here
-- (Keep your original Week 5 CREATE TABLE students statement.)

-- 4. Week 7: proposed corrections
CREATE TABLE profile_revisions (
    revision_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(254) NULL,
    mobile VARCHAR(30) NULL,
    year_of_completion SMALLINT UNSIGNED NULL,
    no_direct_contact TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('Draft', 'Submitted', 'Returned', 'Verified')
        NOT NULL DEFAULT 'Draft',
    return_reason VARCHAR(300) NULL,
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students (student_id)
);

-- 5. Week 8: user accounts
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Student', 'Registration', 'Admin') NOT NULL,
    student_id INT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students (student_id)
);