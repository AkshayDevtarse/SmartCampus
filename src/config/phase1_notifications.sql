-- Phase 1: notification read state (run once on lab_booking)
USE lab_booking;
CREATE TABLE IF NOT EXISTS notification_reads (
    user_id INT NOT NULL,
    event_key VARCHAR(190) NOT NULL,
    read_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, event_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
