/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of foreign key constraints and composite indexes.
 * - Seed data formatting for initial routes and seat layout.
 *
 * Independently developed:
 * - Relational database schema design for customers, schedules, bookings, and rentals.
 * - Concurrency mutex table setup, fare tiers, and initial fleet data.
 */

-- Fresh transport-only install. Select existing database first. Run once.
SET time_zone = "+00:00";
-- 1. Customer & Administrator Accounts (user_role: 1 = Admin, 2 = Customer)
CREATE TABLE `pst_customer` (
  `customer_id` INT(11) NOT NULL AUTO_INCREMENT,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_email` VARCHAR(100) NOT NULL,
  `customer_pass` VARCHAR(255) NOT NULL,
  `customer_country` VARCHAR(50) NOT NULL DEFAULT 'Ghana',
  `customer_city` VARCHAR(50) NOT NULL,
  `customer_contact` VARCHAR(20) NOT NULL,
  `customer_image` VARCHAR(255) DEFAULT 'default_avatar.png',
  `user_role` TINYINT(4) NOT NULL DEFAULT 2 COMMENT '1 = Admin, 2 = Customer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `uq_customer_email` (`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. System Settings & Concurrency Lock Anchor
CREATE TABLE `pst_system_settings` (
  `setting_key` VARCHAR(60) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL,
  `setting_label` VARCHAR(120) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Passenger Routes
CREATE TABLE `pst_routes` (
  `route_id` INT(11) NOT NULL AUTO_INCREMENT,
  `origin` VARCHAR(80) NOT NULL,
  `destination` VARCHAR(80) NOT NULL,
  `distance_km` DECIMAL(6,1) DEFAULT NULL,
  `estimated_duration` VARCHAR(40) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`route_id`),
  UNIQUE KEY `uq_route_pair` (`origin`, `destination`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Configurable Ticket Classes (Standard, Executive, VIP)
CREATE TABLE `pst_ticket_classes` (
  `class_id` INT(11) NOT NULL AUTO_INCREMENT,
  `class_name` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `badge_color` VARCHAR(20) NOT NULL DEFAULT '#1e3a5f',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`class_id`),
  UNIQUE KEY `uq_class_name` (`class_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Route-by-Class Pricing Matrix
CREATE TABLE `pst_route_class_prices` (
  `price_id` INT(11) NOT NULL AUTO_INCREMENT,
  `route_id` INT(11) NOT NULL,
  `class_id` INT(11) NOT NULL,
  `fare_amount` DECIMAL(10,2) NOT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Demonstration rate pending official confirmation',
  PRIMARY KEY (`price_id`),
  UNIQUE KEY `uq_route_class` (`route_id`, `class_id`),
  CONSTRAINT `pst_fk_rcp_route` FOREIGN KEY (`route_id`) REFERENCES `pst_routes` (`route_id`) ON DELETE CASCADE,
  CONSTRAINT `pst_fk_rcp_class` FOREIGN KEY (`class_id`) REFERENCES `pst_ticket_classes` (`class_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Configurable 33-Seater Bus Layout Mapping
CREATE TABLE `pst_bus_seat_config` (
  `seat_number` TINYINT(3) UNSIGNED NOT NULL,
  `class_id` INT(11) NOT NULL,
  `seat_position` ENUM('window','aisle','back_row') NOT NULL DEFAULT 'window',
  PRIMARY KEY (`seat_number`),
  CONSTRAINT `pst_fk_bsc_class` FOREIGN KEY (`class_id`) REFERENCES `pst_ticket_classes` (`class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Single-Bus Unified Availability Ledger
CREATE TABLE `pst_bus_allocations` (
  `allocation_id` INT(11) NOT NULL AUTO_INCREMENT,
  `allocation_type` ENUM('scheduled_trip','private_rental','maintenance') NOT NULL,
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME NOT NULL,
  `reference_id` INT(11) NOT NULL COMMENT 'Links to schedule_id or rental_id',
  `status` ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`allocation_id`),
  KEY `idx_alloc_window` (`status`, `start_datetime`, `end_datetime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Scheduled Departures
CREATE TABLE `pst_schedules` (
  `schedule_id` INT(11) NOT NULL AUTO_INCREMENT,
  `route_id` INT(11) NOT NULL,
  `departure_datetime` DATETIME NOT NULL,
  `estimated_arrival_datetime` DATETIME NOT NULL,
  `status` ENUM('scheduled','departed','cancelled') NOT NULL DEFAULT 'scheduled',
  `is_demo` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Demonstration schedule',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`schedule_id`),
  KEY `idx_sched_route_date` (`route_id`, `departure_datetime`),
  CONSTRAINT `pst_fk_sched_route` FOREIGN KEY (`route_id`) REFERENCES `pst_routes` (`route_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Passenger Ticket Bookings
CREATE TABLE `pst_bookings` (
  `booking_id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_ref` VARCHAR(25) NOT NULL,
  `customer_id` INT(11) NOT NULL,
  `schedule_id` INT(11) NOT NULL,
  `passenger_name` VARCHAR(100) NOT NULL,
  `passenger_phone` VARCHAR(20) NOT NULL,
  `passenger_email` VARCHAR(100) NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pending_payment','confirmed','expired','cancelled') NOT NULL DEFAULT 'pending_payment',
  `hold_expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `uq_booking_ref` (`booking_ref`),
  KEY `idx_booking_customer` (`customer_id`),
  KEY `idx_booking_schedule` (`schedule_id`),
  CONSTRAINT `pst_fk_book_customer` FOREIGN KEY (`customer_id`) REFERENCES `pst_customer` (`customer_id`),
  CONSTRAINT `pst_fk_book_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `pst_schedules` (`schedule_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Reserved / Held Seats with Database-Level Double-Booking Lock
CREATE TABLE `pst_booking_seats` (
  `booking_seat_id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) NOT NULL,
  `schedule_id` INT(11) NOT NULL,
  `seat_number` TINYINT(3) UNSIGNED NOT NULL,
  `class_id` INT(11) NOT NULL,
  `seat_price` DECIMAL(10,2) NOT NULL,
  `active_seat_lock` TINYINT(1) DEFAULT 1 COMMENT '1 when held/confirmed, NULL when expired/cancelled',
  `seat_status` ENUM('held','confirmed','expired','cancelled') NOT NULL DEFAULT 'held',
  PRIMARY KEY (`booking_seat_id`),
  UNIQUE KEY `uq_active_schedule_seat` (`schedule_id`, `seat_number`, `active_seat_lock`),
  CONSTRAINT `pst_fk_bs_booking` FOREIGN KEY (`booking_id`) REFERENCES `pst_bookings` (`booking_id`) ON DELETE CASCADE,
  CONSTRAINT `pst_fk_bs_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `pst_schedules` (`schedule_id`),
  CONSTRAINT `pst_fk_bs_class` FOREIGN KEY (`class_id`) REFERENCES `pst_ticket_classes` (`class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Private Bus Rental Requests & Quotes
CREATE TABLE `pst_private_rentals` (
  `rental_id` INT(11) NOT NULL AUTO_INCREMENT,
  `rental_ref` VARCHAR(25) NOT NULL,
  `customer_id` INT(11) NOT NULL,
  `organization_name` VARCHAR(120) DEFAULT NULL,
  `contact_name` VARCHAR(100) NOT NULL,
  `contact_phone` VARCHAR(20) NOT NULL,
  `contact_email` VARCHAR(100) NOT NULL,
  `pickup_location` VARCHAR(150) NOT NULL,
  `destination` VARCHAR(150) NOT NULL,
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME NOT NULL,
  `duration_days` INT(11) NOT NULL DEFAULT 1,
  `driver_required` TINYINT(1) NOT NULL DEFAULT 1,
  `purpose` TEXT NOT NULL,
  `quoted_base_amount` DECIMAL(10,2) DEFAULT NULL,
  `quoted_driver_fee` DECIMAL(10,2) DEFAULT NULL,
  `total_quoted_amount` DECIMAL(10,2) DEFAULT NULL,
  `admin_notes` TEXT DEFAULT NULL,
  `rental_status` ENUM('pending_review','quoted_awaiting_payment','confirmed_paid','completed','rejected','cancelled') NOT NULL DEFAULT 'pending_review',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rental_id`),
  UNIQUE KEY `uq_rental_ref` (`rental_ref`),
  KEY `idx_rental_customer` (`customer_id`),
  CONSTRAINT `pst_fk_rental_customer` FOREIGN KEY (`customer_id`) REFERENCES `pst_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. Verified Paystack Payment Records
CREATE TABLE `pst_payments` (
  `pay_id` INT(11) NOT NULL AUTO_INCREMENT,
  `paystack_reference` VARCHAR(100) NOT NULL,
  `payment_for` ENUM('ticket_booking','private_rental') NOT NULL,
  `booking_id` INT(11) DEFAULT NULL,
  `rental_id` INT(11) DEFAULT NULL,
  `customer_id` INT(11) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'GHS',
  `channel` VARCHAR(30) DEFAULT NULL,
  `gateway_status` VARCHAR(30) NOT NULL,
  `verified_at` DATETIME NOT NULL,
  PRIMARY KEY (`pay_id`),
  UNIQUE KEY `uq_paystack_ref` (`paystack_reference`),
  CONSTRAINT `pst_fk_pay_booking` FOREIGN KEY (`booking_id`) REFERENCES `pst_bookings` (`booking_id`),
  CONSTRAINT `pst_fk_pay_rental` FOREIGN KEY (`rental_id`) REFERENCES `pst_private_rentals` (`rental_id`),
  CONSTRAINT `pst_fk_pay_customer` FOREIGN KEY (`customer_id`) REFERENCES `pst_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. Customer Enquiries & Support Messages
CREATE TABLE `pst_enquiries` (
  `enquiry_id` INT(11) NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `subject` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `admin_reply` TEXT DEFAULT NULL,
  `status` ENUM('open','resolved') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`enquiry_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================================
-- SEED DATA (Admin-Configurable Settings + Clearly Flagged [DEMO] Records)
-- =========================================================================

INSERT INTO `pst_system_settings` (`setting_key`, `setting_value`, `setting_label`) VALUES
('bus_allocation_mutex', '1', 'Internal Transaction Lock Row for Single-Bus Allocations'),
('bus_total_seats', '33', 'Total Physical Seats on PAM-SHEPHERD Bus'),
('seat_hold_minutes', '10', 'Temporary Seat Hold Duration (Minutes)'),
('rental_base_daily_rate', '0', 'Private Rental Base Daily Rate in GHS (0 = Quote Upon Review)'),
('rental_driver_daily_fee', '0', 'Optional Professional Driver Daily Surcharge in GHS'),
('company_phone', '+233 24 000 0000', 'PAM-SHEPHERD Transport Dispatch Phone'),
('company_email', 'info@pamshepherdtransport.com', 'PAM-SHEPHERD Transport Contact Email');

INSERT INTO `pst_routes` (`route_id`, `origin`, `destination`, `distance_km`, `estimated_duration`, `is_active`) VALUES
(1, 'Ho', 'Accra', 165.0, '3 hrs 30 mins', 1),
(2, 'Accra', 'Ho', 165.0, '3 hrs 30 mins', 1),
(3, 'Ho', 'Aflao', 115.0, '2 hrs 15 mins', 1),
(4, 'Aflao', 'Ho', 115.0, '2 hrs 15 mins', 1);

INSERT INTO `pst_ticket_classes` (`class_id`, `class_name`, `description`, `badge_color`, `is_active`) VALUES
(1, 'Standard', 'Comfortable reclining seat, 1 standard luggage piece (15kg), air-conditioned cabin.', '#1e3a5f', 1),
(2, 'Executive', 'Extra legroom, priority boarding, 2 luggage pieces (25kg), complimentary bottled water.', '#0f766e', 1),
(3, 'VIP', 'Front-row panoramic seating, maximum legroom, priority boarding, 30kg luggage allowance, refreshment pack.', '#b45309', 1);

-- Demonstration Fares (is_demo = 1) - Editable by Admin in Dashboard
INSERT INTO `pst_route_class_prices` (`route_id`, `class_id`, `fare_amount`, `is_demo`) VALUES
(1, 1, 95.00, 1), (1, 2, 130.00, 1), (1, 3, 170.00, 1),
(2, 1, 95.00, 1), (2, 2, 130.00, 1), (2, 3, 170.00, 1),
(3, 1, 70.00, 1), (3, 2, 100.00, 1), (3, 3, 135.00, 1),
(4, 1, 70.00, 1), (4, 2, 100.00, 1), (4, 3, 135.00, 1);

-- Default 33-Seater Mapping (Admin-Configurable): Seats 1-4 VIP, 5-16 Executive, 17-33 Standard
INSERT INTO `pst_bus_seat_config` (`seat_number`, `class_id`, `seat_position`) VALUES
(1, 3, 'window'), (2, 3, 'aisle'), (3, 3, 'aisle'), (4, 3, 'window'),
(5, 2, 'window'), (6, 2, 'aisle'), (7, 2, 'aisle'), (8, 2, 'window'),
(9, 2, 'window'), (10, 2, 'aisle'), (11, 2, 'aisle'), (12, 2, 'window'),
(13, 2, 'window'), (14, 2, 'aisle'), (15, 2, 'aisle'), (16, 2, 'window'),
(17, 1, 'window'), (18, 1, 'aisle'), (19, 1, 'aisle'), (20, 1, 'window'),
(21, 1, 'window'), (22, 1, 'aisle'), (23, 1, 'aisle'), (24, 1, 'window'),
(25, 1, 'window'), (26, 1, 'aisle'), (27, 1, 'aisle'), (28, 1, 'window'),
(29, 1, 'back_row'), (30, 1, 'back_row'), (31, 1, 'back_row'), (32, 1, 'back_row'), (33, 1, 'back_row');

-- Sample [DEMO] Upcoming Departures (Relative to current date)
INSERT INTO `pst_schedules` (`schedule_id`, `route_id`, `departure_datetime`, `estimated_arrival_datetime`, `status`, `is_demo`) VALUES
(1, 1, CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 06:30:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 10:00:00'), 'scheduled', 1),
(2, 2, CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 14:00:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 17:30:00'), 'scheduled', 1),
(3, 3, CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), ' 07:30:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), ' 09:45:00'), 'scheduled', 1),
(4, 4, CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), ' 13:30:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), ' 15:45:00'), 'scheduled', 1);

INSERT INTO `pst_bus_allocations` (`allocation_type`, `start_datetime`, `end_datetime`, `reference_id`, `status`) VALUES
('scheduled_trip', CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 06:30:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 10:00:00'), 1, 'active'),
('scheduled_trip', CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 14:00:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 17:30:00'), 2, 'active'),
('scheduled_trip', CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), ' 07:30:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), ' 09:45:00'), 3, 'active'),
('scheduled_trip', CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), ' 13:30:00'), CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), ' 15:45:00'), 4, 'active');
-- AI-assisted migration; preserves existing records.
CREATE TABLE IF NOT EXISTS pst_payment_attempts (
 reference VARCHAR(100) PRIMARY KEY,
 booking_id INT NOT NULL,
 customer_id INT NOT NULL,
 amount_minor INT NOT NULL,
 email VARCHAR(255) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (booking_id) REFERENCES pst_bookings(booking_id),
 FOREIGN KEY (customer_id) REFERENCES pst_customer(customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pst_payment_reviews (
 review_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 pay_id INT NOT NULL UNIQUE,
 review_reason VARCHAR(255) NOT NULL,
 review_status ENUM('pending_review','reassignment','refund_initiated','resolved') NOT NULL DEFAULT 'pending_review',
 admin_notes TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, resolved_at DATETIME NULL,
 FOREIGN KEY (pay_id) REFERENCES pst_payments(pay_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- AI-assisted additive migration; no existing records removed.
CREATE TABLE IF NOT EXISTS pst_rental_payment_attempts (
 reference VARCHAR(100) PRIMARY KEY, rental_id INT NOT NULL, customer_id INT NOT NULL,
 amount_minor BIGINT NOT NULL, email VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (rental_id) REFERENCES pst_private_rentals(rental_id), FOREIGN KEY (customer_id) REFERENCES pst_customer(customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- AI-assisted migration; run once after stage45.sql. Back up first.
ALTER TABLE pst_private_rentals ADD COLUMN quote_expires_at DATETIME NULL;
ALTER TABLE pst_bus_allocations ADD COLUMN notes VARCHAR(255) NULL;
UPDATE pst_private_rentals SET quote_expires_at=LEAST(DATE_ADD(NOW(),INTERVAL 24 HOUR),start_datetime) WHERE rental_status='quoted_awaiting_payment';

-- AI-generated migration; run once after stage6. No historical cancellation reclassification.
ALTER TABLE pst_private_rentals MODIFY rental_status ENUM('pending_review','quoted_awaiting_payment','confirmed_paid','completed','rejected','cancelled','quote_expired') NOT NULL DEFAULT 'pending_review';
ALTER TABLE pst_bus_allocations MODIFY allocation_type ENUM('scheduled_trip','private_rental','maintenance','company_use') NOT NULL;
UPDATE pst_system_settings SET setting_value='0542198325 / 0208166346' WHERE setting_key='company_phone';
UPDATE pst_system_settings SET setting_value='' WHERE setting_key='company_email';
