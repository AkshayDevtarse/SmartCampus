USE lab_booking;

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
