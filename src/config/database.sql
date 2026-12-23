CREATE DATABASE IF NOT EXISTS lab_booking;
USE lab_booking;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('student', 'lecturer', 'admin') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('lab', 'equipment') NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    status ENUM('available', 'maintenance', 'unavailable') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_id INT NOT NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    purpose TEXT,
    admin_remark TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

-- Initial Admin User (password: admin123)
INSERT INTO users (username, password, email, full_name, role) 
VALUES ('admin', '$2y$10$7rLSvRl1ayxG5kSj8l6yE.oX4VjQ.X9jY/Fz7Q3vN9N8nQ0Z5fXyW', 'admin@vavuniya.ac.lk', 'Lab Administrator', 'admin');

-- Sample items
INSERT INTO items (name, type, description, status) VALUES 
('Computer Lab 01', 'lab', 'High-performance computing lab for practical sessions.', 'available'),
('Physics Lab', 'lab', 'Equipped for electronics and mechanics experiments.', 'available'),
('Projector Sony VPL', 'equipment', 'Portable projector for presentations.', 'available'),
('Digital Oscilloscope', 'equipment', 'Rigol DS1054Z 50MHz Digital Oscilloscope.', 'available');

-- Resource maintenance history used by src/maintenance.php
CREATE TABLE IF NOT EXISTS resource_maintenance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    admin_id INT NOT NULL,
    description TEXT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE DEFAULT NULL,
    status ENUM('ongoing', 'completed') NOT NULL DEFAULT 'ongoing',
    completed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_maintenance_item_status (item_id, status),
    INDEX idx_maintenance_dates (start_date, end_date),
    CONSTRAINT fk_maintenance_item
        FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT,
    CONSTRAINT fk_maintenance_admin
        FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT
);


-- Actual resource issue/return tracking for approved bookings.
CREATE TABLE IF NOT EXISTS resource_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL UNIQUE,
    issued_by INT NOT NULL,
    returned_by INT DEFAULT NULL,
    checked_out_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    checked_in_at DATETIME DEFAULT NULL,
    issue_remarks TEXT DEFAULT NULL,
    return_remarks TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_resource_usage_checked_in (checked_in_at),
    CONSTRAINT fk_usage_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_usage_issued_by
        FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_usage_returned_by
        FOREIGN KEY (returned_by) REFERENCES users(id) ON DELETE RESTRICT
);
