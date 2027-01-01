CREATE DATABASE IF NOT EXISTS moj_records CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE moj_records;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('recorder', 'admin') NOT NULL DEFAULT 'recorder',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username, password, role) 
SELECT 'clerk1', '123456', 'recorder'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'clerk1');

INSERT INTO users (username, password, role) 
SELECT 'admin', '123456', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');

CREATE TABLE IF NOT EXISTS legal_materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    serial_number VARCHAR(100) NULL,
    reference_number VARCHAR(100) NOT NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    department VARCHAR(100) NOT NULL,
    custodian_name VARCHAR(150) NOT NULL,
    date_added DATE NOT NULL,
    date_recorded DATE NOT NULL,
    status ENUM('Active', 'Archived', 'Checked Out', 'Under Review') DEFAULT 'Active',
    description TEXT,
    recorded_by VARCHAR(100) NOT NULL,
    approval_status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    approved_by VARCHAR(100) NULL,
    approved_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;