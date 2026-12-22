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
