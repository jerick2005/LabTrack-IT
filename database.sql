-- Student & IT Lab Equipment Inventory Log Database Schema

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin account (username: admin, password: password123)
INSERT IGNORE INTO users (full_name, username, password_hash) VALUES
('Lab Administrator', 'admin', '$2y$10$OnHy4gIfIUE91q7nQ0PJPuWYp4rE/KjhwYk5Q/Ea6J.HGcc.XuQ4K');

CREATE TABLE IF NOT EXISTS equipment_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_name VARCHAR(100) NOT NULL,
    student_id VARCHAR(50) NOT NULL,
    equipment_name VARCHAR(100) NOT NULL,
    status ENUM('Borrowed', 'Returned') DEFAULT 'Borrowed',
    date_logged TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample initial test records
INSERT INTO equipment_logs (student_name, student_id, equipment_name, status) VALUES
('Juan Dela Cruz', '2024-00123 / BSIT-3A', 'Crimping Tool', 'Borrowed'),
('Maria Clara Santos', '2024-00456 / BSIT-3B', 'LAN Tester', 'Returned'),
('Carlos Mendoza', '2024-00789 / BSCS-2A', 'Projector', 'Borrowed');

