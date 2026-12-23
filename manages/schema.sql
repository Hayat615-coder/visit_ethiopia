CREATE DATABASE IF NOT EXISTS visit_ethiopia
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE visit_ethiopia;

CREATE TABLE IF NOT EXISTS admin_users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(80) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS adventures (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  image_url VARCHAR(500) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_adventures_active (is_active, title)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  adventure_id INT UNSIGNED NOT NULL,
  visitor_name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  visit_date DATE NOT NULL,
  guests SMALLINT UNSIGNED NOT NULL,
  message VARCHAR(1000) NOT NULL DEFAULT '',
  status ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bookings_adventure_date (adventure_id, visit_date),
  KEY idx_bookings_status_created (status, created_at),
  CONSTRAINT fk_bookings_adventure
    FOREIGN KEY (adventure_id) REFERENCES adventures (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT IGNORE INTO adventures (id, title, description, image_url) VALUES
  (1, 'Abba Jifar Place', 'Discover the historic palace and the legacy of the Jimma Kingdom.', '../assets/images/5962790190843629601_120.jpg'),
  (2, 'King Ezanas Axum', 'Explore the ancient city of Aksum and its remarkable royal history.', '../assets/images/5962790190843629599_120.jpg'),
  (3, 'Fasil Ghebbi Gondar', 'Visit the walled royal enclosure and castles of historic Gondar.', '../assets/images/5962790190843629598_120.jpg'),
  (4, 'Simien Mountains', 'Experience dramatic mountain scenery, wildlife, and highland trails.', '../assets/images/5962790190843629603_120.jpg'),
  (5, 'Kumsa Moroda Palaces', 'Learn about the palaces and cultural history of the western Oromo.', '../assets/images/5962790190843629600_120.jpg'),
  (6, 'Dirre Sheike Hussein', 'Visit a significant cultural and spiritual heritage site in Bale.', '../assets/images/5962790190843629594_120.jpg');
