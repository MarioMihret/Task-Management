-- Create database for Task Management System
CREATE DATABASE IF NOT EXISTS task_management_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Create user if needed (optional, you can use root)
-- CREATE USER 'task_user'@'localhost' IDENTIFIED BY 'secure_password_123';

-- Grant privileges (if using custom user)
-- GRANT ALL PRIVILEGES ON task_management_db.* TO 'task_user'@'localhost';
-- FLUSH PRIVILEGES;

-- Use the database
USE task_management_db;

-- Show that database was created
SELECT 'Database task_management_db created successfully!' AS message;
