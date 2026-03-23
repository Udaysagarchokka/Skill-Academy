-- SkillAcademy – Milestone 1 Database Schema
-- Run in phpMyAdmin after creating database: skillacademy

CREATE DATABASE IF NOT EXISTS skillacademy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE skillacademy;

-- USERS
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100)        NOT NULL,
    email         VARCHAR(150)        NOT NULL UNIQUE,
    password_hash VARCHAR(255)        NOT NULL,
    role          ENUM('student','instructor','admin') NOT NULL DEFAULT 'student',
    bio           TEXT,
    created_at    TIMESTAMP           DEFAULT CURRENT_TIMESTAMP
);

-- CATEGORIES
CREATE TABLE categories (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(100) NOT NULL,
    slug  VARCHAR(100) NOT NULL UNIQUE
);

-- COURSES
CREATE TABLE courses (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    title          VARCHAR(200)        NOT NULL,
    slug           VARCHAR(200)        NOT NULL UNIQUE,
    description    TEXT,
    instructor_id  INT                 NOT NULL,
    category_id    INT,
    level          ENUM('beginner','intermediate','advanced') DEFAULT 'beginner',
    price          DECIMAL(8,2)        DEFAULT 0.00,
    students_count INT                 DEFAULT 0,
    status         ENUM('draft','published') DEFAULT 'published',
    created_at     TIMESTAMP           DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_id) REFERENCES users(id),
    FOREIGN KEY (category_id)   REFERENCES categories(id)
);

-- ENROLLMENTS
CREATE TABLE enrollments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    course_id   INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (user_id, course_id),
    FOREIGN KEY (user_id)   REFERENCES users(id),
    FOREIGN KEY (course_id) REFERENCES courses(id)
);

-- REVIEWS
CREATE TABLE reviews (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    course_id  INT NOT NULL,
    user_id    INT NOT NULL,
    rating     TINYINT NOT NULL,
    comment    TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (user_id)   REFERENCES users(id)
);

-- CONTACT MESSAGES
CREATE TABLE contact_messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    message    TEXT         NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- SEED DATA

-- Users (password for all: password)
INSERT INTO users (name, email, password_hash, role) VALUES
('Admin',        'admin@skillacademy.dev',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Sarah Johnson','sarah@skillacademy.dev',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'instructor'),
('Alex Student', 'alex@skillacademy.dev',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student');

-- Categories
INSERT INTO categories (name, slug) VALUES
('Web Development', 'web-development'),
('Data Science',    'data-science'),
('Design',          'design'),
('Business',        'business'),
('Programming',     'programming'),
('Marketing',       'marketing');

-- Courses
INSERT INTO courses (title, slug, description, instructor_id, category_id, level, price, students_count) VALUES
('HTML & CSS Fundamentals',  'html-css-fundamentals',   'Learn the building blocks of web development.',  2, 1, 'beginner',     0.00, 42),
('JavaScript for Beginners', 'javascript-beginners',    'Introduction to JS programming concepts.',       2, 1, 'beginner',     0.00, 35),
('Python Data Analysis',     'python-data-analysis',    'Analyse data with Python, pandas, and numpy.',   2, 2, 'intermediate', 0.00, 28),
('UI/UX Design Principles',  'ui-ux-design-principles', 'Master the foundations of good design.',         2, 3, 'beginner',     0.00, 19),
('Business Communication',   'business-communication',  'Improve professional writing and speaking.',     2, 4, 'beginner',     0.00, 22),
('PHP & MySQL Web Apps',     'php-mysql-web-apps',      'Build full-stack apps with PHP and MySQL.',      2, 5, 'intermediate', 0.00, 31);

-- Enrollments
INSERT INTO enrollments (user_id, course_id) VALUES (3, 1), (3, 2);

-- Reviews
INSERT INTO reviews (course_id, user_id, rating, comment) VALUES
(1, 3, 5, 'Great course, very clear explanations!'),
(2, 3, 4, 'Well structured and easy to follow.');
