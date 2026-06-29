-- ============================================================
-- NafasiPark - Smart Parking System
-- MySQL schema + sample demo data
-- Import this file in phpMyAdmin (XAMPP) to create the database.
-- ============================================================

CREATE DATABASE IF NOT EXISTS nafasipark
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nafasipark;

-- ------------------------------------------------------------
-- Users (both regular users and admins)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(120) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone         VARCHAR(40)  DEFAULT NULL,
  password      VARCHAR(255) NOT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  profile_image VARCHAR(255) DEFAULT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Parking stations
-- ------------------------------------------------------------
DROP TABLE IF EXISTS stations;
CREATE TABLE stations (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(120) NOT NULL,
  location        VARCHAR(200) NOT NULL,
  distance_text   VARCHAR(60)  DEFAULT NULL,   -- typed estimate, e.g. "0.3 km away"
  total_slots     INT NOT NULL DEFAULT 40,
  available_slots INT NOT NULL DEFAULT 40,
  hourly_rate     INT NOT NULL DEFAULT 1000,   -- TZS per hour (base/short-stay rate)
  is_open_24h     TINYINT(1) NOT NULL DEFAULT 1,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Parking sessions
-- ------------------------------------------------------------
DROP TABLE IF EXISTS sessions;
CREATE TABLE sessions (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  station_id  INT NOT NULL,
  slot_code   VARCHAR(20)  DEFAULT NULL,
  start_time  DATETIME NOT NULL,
  end_time    DATETIME DEFAULT NULL,
  amount      INT DEFAULT 0,                 -- computed charge in TZS
  status      ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (station_id) REFERENCES stations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Payments
-- ------------------------------------------------------------
DROP TABLE IF EXISTS payments;
CREATE TABLE payments (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  session_id  INT DEFAULT NULL,
  amount      INT NOT NULL,
  status      ENUM('due','paid') NOT NULL DEFAULT 'due',
  due_date    DATE DEFAULT NULL,             -- pay within 7-14 days
  paid_at     DATETIME DEFAULT NULL,
  note        VARCHAR(200) DEFAULT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Cleaning requests
-- ------------------------------------------------------------
DROP TABLE IF EXISTS cleaning_requests;
CREATE TABLE cleaning_requests (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  station_id   INT NOT NULL,
  preferred_time DATETIME DEFAULT NULL,
  fee          INT NOT NULL DEFAULT 15000,
  status       ENUM('pending','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (station_id) REFERENCES stations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- News & updates (posted by admin)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS news;
CREATE TABLE news (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(160) NOT NULL,
  body       TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Contact messages
-- ------------------------------------------------------------
DROP TABLE IF EXISTS contact_messages;
CREATE TABLE contact_messages (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  email      VARCHAR(150) DEFAULT NULL,
  message    TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- Default accounts.
-- Passwords below are bcrypt hashes of:
--   admin@nafasipark.com  ->  admin123
--   pascal@nafasipark.com ->  user123
INSERT INTO users (full_name, email, phone, password, role) VALUES
('Admin User',  'admin@nafasipark.com',  '+255700000000', '$2y$10$iC3tSYK9HKX4RswhyzDhtOhqmpYwlLR74iZ1DzEo9CK3HUNWJrMba', 'admin'),
('Pascal K.',   'pascal@nafasipark.com', '+255711111111', '$2y$10$QM/45fdxyOWSca.GWWv0tOj2HfLTaKyPRpFBqB.5BkQ8ro83k3YDK', 'user');

INSERT INTO stations (name, location, distance_text, total_slots, available_slots, hourly_rate, is_open_24h) VALUES
('Mwenge Station',      'Mwenge, Dar es Salaam',      '0.3 km away', 40, 24, 1000, 1),
('City Center Station', 'City Center, Dar es Salaam', '1.2 km away', 40, 12, 1000, 1),
('Kariakoo Station',    'Kariakoo, Dar es Salaam',    '1.8 km away', 40, 18, 1000, 1),
('Oysterbay Station',   'Oysterbay, Dar es Salaam',   '3.4 km away', 40, 30, 1000, 1),
('Gerezani Station',    'Gerezani, Dar es Salaam',    '4.1 km away', 40, 20, 1000, 0);

INSERT INTO news (title, body) VALUES
('New Station Opened!', 'Gerezani station is now open for 24/7 service. Come park with us!'),
('Maintenance Notice',  'Some slots will be under maintenance on May 25. Plan accordingly.'),
('Holiday Discount',    'Enjoy 10% off on long stay this weekend across all stations.');

-- A completed sample session + its paid payment for Pascal (user id 2)
INSERT INTO sessions (user_id, station_id, slot_code, start_time, end_time, amount, status) VALUES
(2, 3, 'C05', '2025-05-17 11:00:00', '2025-05-17 17:00:00', 6500, 'completed'),
(2, 1, 'A23', '2025-05-20 09:30:00', NULL, 0, 'active');

INSERT INTO payments (user_id, session_id, amount, status, due_date, paid_at, note) VALUES
(2, 1, 6500, 'paid', '2025-05-24', '2025-05-17 17:05:00', 'Kariakoo Station parking'),
(2, NULL, 12500, 'due', '2025-06-05', NULL, 'Outstanding balance');

INSERT INTO cleaning_requests (user_id, station_id, preferred_time, fee, status) VALUES
(2, 1, '2025-05-21 10:00:00', 15000, 'pending');
