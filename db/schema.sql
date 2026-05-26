CREATE DATABASE IF NOT EXISTS mysite_db;
USE mysite_db;

-- =========================
-- USERS TABLE
-- =========================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,

    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,

    password_hash VARCHAR(255) NOT NULL,

    sec_question VARCHAR(200) NOT NULL,
    sec_answer_hash VARCHAR(255) NOT NULL,

    role ENUM('user', 'admin') DEFAULT 'user',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================
-- LOGIN LOGS TABLE
-- =========================
CREATE TABLE login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NULL,

    attempted_username VARCHAR(50) NOT NULL,

    result ENUM('success', 'fail', 'locked') NOT NULL,

    ip_address VARCHAR(45) NOT NULL,

    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
);

-- =========================
-- OPTIONAL: CREATE ADMIN
-- Password: Admin123!
-- Change immediately after first login
-- =========================
INSERT INTO users (
    username,
    email,
    password_hash,
    sec_question,
    sec_answer_hash,
    role
)
VALUES (
    'admin',
    'admin@example.com',

    '$2y$10$MIobAAkqwklvYLZW5Gn4qu7cs82eznDfDqd06HqoNvi9FAJ576RES',

    'What is your favorite color?',

    '$2y$10$Z3znKH6QI5mjPGSQoD.z7eWIe6VT47STUNg8z3IWhqY.IJ06SQTw2',

    'admin'
);