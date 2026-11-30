CREATE DATABASE IF NOT EXISTS php_assignment
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE php_assignment;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(500) NOT NULL,
    starts_at DATETIME NOT NULL,
    capacity INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_events_starts_at (starts_at),
    CONSTRAINT chk_events_capacity CHECK (capacity > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    event_id BIGINT UNSIGNED NOT NULL,
    booked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bookings_user_event (user_id, event_id),
    KEY idx_bookings_event_id (event_id),
    CONSTRAINT fk_bookings_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_bookings_event
        FOREIGN KEY (event_id) REFERENCES events (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

UPDATE users
SET username = 'allan',
    password_hash = '$2y$12$lrd.021gllpYg3xGpMe8o.8pHRNdFSb6WwIbDnuZO3Ky/zd1fH9KK'
WHERE username = 'demo_alice';

INSERT INTO users (username, password_hash) VALUES
    ('allan', '$2y$12$lrd.021gllpYg3xGpMe8o.8pHRNdFSb6WwIbDnuZO3Ky/zd1fH9KK')
ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash);

DELETE FROM users WHERE username IN ('demo_alice', 'demo_bob');

INSERT IGNORE INTO events (id, name, description, starts_at, capacity) VALUES
    (1, 'Introduction to Digital Photography', 'Learn camera basics, composition, and practical photography techniques.', '2027-01-15 18:00:00', 18),
    (2, 'Community Running Club', 'A friendly guided 5 km run suitable for a range of abilities.', '2027-01-20 09:00:00', 24),
    (3, 'Creative Writing Workshop', 'Explore story ideas and writing exercises in a supportive group.', '2027-02-03 17:30:00', 12),
    (4, 'Beginner Pottery Class', 'Try hand-building techniques and create a small clay piece.', '2027-02-11 18:30:00', 10),
    (5, 'Community Garden Morning', 'Help with seasonal planting and learn about sustainable gardening.', '2027-02-20 10:00:00', 16);