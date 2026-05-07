-- VaultStream Database Setup
-- Run this file once to initialize the database

CREATE DATABASE IF NOT EXISTS private_media CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE private_media;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    avatar VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Media table
CREATE TABLE IF NOT EXISTS media (
    id INT PRIMARY KEY AUTO_INCREMENT,
    type ENUM('video', 'image') NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    tags VARCHAR(500) NULL,
    file_path VARCHAR(500) NOT NULL,
    thumbnail VARCHAR(500) NULL,
    file_size BIGINT NULL,
    duration INT NULL COMMENT 'Duration in seconds for videos',
    width INT NULL,
    height INT NULL,
    views INT DEFAULT 0,
    uploaded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_type (type),
    INDEX idx_uploaded_by (uploaded_by),
    INDEX idx_created_at (created_at),
    FULLTEXT INDEX ft_search (title, description, tags)
) ENGINE=InnoDB;

-- Access logs table
CREATE TABLE IF NOT EXISTS access_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    media_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    accessed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Default admin user (password: Admin@123)
-- Change this password immediately after setup!
INSERT INTO users (name, email, password, role) VALUES (
    'Administrator',
    'admin@vaultstream.local',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password
    'admin'
) ON DUPLICATE KEY UPDATE id=id;

-- Note: Default password is 'password' - CHANGE IMMEDIATELY
-- To generate a new hash: php -r "echo password_hash('YourPassword', PASSWORD_BCRYPT, ['cost'=>12]);"
