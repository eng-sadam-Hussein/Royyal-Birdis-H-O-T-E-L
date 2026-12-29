-- Royyal Birdis Hotel - database structure (five tables)
-- Engine: MySQL 8.4 LTS, InnoDB, utf8mb4
-- Import this file into an EMPTY database, then import seed.sql.

SET NAMES utf8mb4;

-- 1. Administrators, staff and customers -------------------------------------
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  sex ENUM('Male','Female') NOT NULL,
  username VARCHAR(30) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(120) NOT NULL,
  profile_picture VARCHAR(255) DEFAULT NULL,
  role ENUM('Admin','Staff','Customer') NOT NULL DEFAULT 'Customer',
  status ENUM('Active','Not Active') NOT NULL DEFAULT 'Active',
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  remember_token_hash CHAR(64) DEFAULT NULL,
  remember_token_expires_at DATETIME DEFAULT NULL,
  password_reset_token_hash CHAR(64) DEFAULT NULL,
  password_reset_expires_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  KEY ix_users_role_status (role, status),
  KEY ix_users_remember (remember_token_hash),
  KEY ix_users_reset (password_reset_token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Hotel rooms --------------------------------------------------------------
CREATE TABLE rooms (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_number VARCHAR(10) NOT NULL,
  room_name VARCHAR(80) NOT NULL,
  room_type ENUM('Single Room','Double Room','Deluxe Room','VIP Suite') NOT NULL,
  price_per_night DECIMAL(10,2) NOT NULL,
  guest_capacity TINYINT UNSIGNED NOT NULL,
  description VARCHAR(1000) NOT NULL,
  facilities VARCHAR(500) NOT NULL DEFAULT '',
  image VARCHAR(255) DEFAULT NULL,
  image_2 VARCHAR(255) DEFAULT NULL,
  image_3 VARCHAR(255) DEFAULT NULL,
  image_4 VARCHAR(255) DEFAULT NULL,
  video VARCHAR(255) DEFAULT NULL,
  status ENUM('Active','Inactive','Maintenance') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rooms_number (room_number),
  KEY ix_rooms_type_status (room_type, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Reservations -------------------------------------------------------------
-- ON DELETE RESTRICT keeps the booking history safe.
CREATE TABLE bookings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_reference VARCHAR(20) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  requested_check_out DATE DEFAULT NULL,
  number_of_guests TINYINT UNSIGNED NOT NULL,
  total_nights SMALLINT UNSIGNED NOT NULL,
  price_per_night DECIMAL(10,2) NOT NULL,
  total_price DECIMAL(10,2) NOT NULL,
  status ENUM('Pending','Confirmed','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
  payment_method VARCHAR(30) NOT NULL DEFAULT 'Pay at Hotel',
  email_notification_status ENUM('Not Sent','Sent','Failed') NOT NULL DEFAULT 'Not Sent',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bookings_reference (booking_reference),
  KEY ix_bookings_user (user_id),
  KEY ix_bookings_room_dates (room_id, check_in, check_out),
  KEY ix_bookings_status (status),
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ck_bookings_dates CHECK (check_out > check_in)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Contact form messages (user_id is set when a customer was logged in) ------
CREATE TABLE messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL,
  subject VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('New','Read','Replied') NOT NULL DEFAULT 'New',
  admin_reply TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_messages_status (status),
  KEY ix_messages_user (user_id),
  CONSTRAINT fk_messages_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Every editable text and picture of the public website --------------------
CREATE TABLE website_content (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  page_name VARCHAR(30) NOT NULL,
  section_name VARCHAR(40) NOT NULL,
  content_key VARCHAR(60) NOT NULL,
  content_value TEXT NOT NULL,
  content_type ENUM('text','textarea','image','facility') NOT NULL DEFAULT 'text',
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_content_key (page_name, content_key),
  KEY ix_content_section (section_name, status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
