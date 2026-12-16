-- ============================================================
-- Blood Search & Donation Portal - MySQL Schema & Seed Data
-- IWT Project (HTML, CSS, PHP, JavaScript, MySQL)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `blood_portal`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `blood_portal`;

-- 1. Donors Table
CREATE TABLE IF NOT EXISTS `donors` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL DEFAULT '',
  `phone` VARCHAR(20) NOT NULL,
  `blood_group` ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `age` TINYINT UNSIGNED NOT NULL,
  `gender` ENUM('Male','Female','Other') NOT NULL,
  `city` VARCHAR(80) NOT NULL,
  `state` VARCHAR(80) NOT NULL,
  `last_donation_date` DATE DEFAULT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_donors_email` (`email`),
  KEY `idx_donors_search` (`blood_group`, `city`, `is_available`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Blood Bank Stock Table
CREATE TABLE IF NOT EXISTS `blood_stock` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `blood_group` ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `units_available` INT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_blood_stock_group` (`blood_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Blood Requests Table
CREATE TABLE IF NOT EXISTS `blood_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_name` VARCHAR(100) NOT NULL,
  `blood_group` ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `units_needed` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `hospital_name` VARCHAR(150) NOT NULL,
  `city` VARCHAR(80) NOT NULL,
  `contact_phone` VARCHAR(20) NOT NULL,
  `urgency` ENUM('Normal','Urgent','Critical') NOT NULL DEFAULT 'Normal',
  `status` ENUM('Pending','Fulfilled','Cancelled') NOT NULL DEFAULT 'Pending',
  `requester_email` VARCHAR(120) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_requests_status_group` (`status`, `blood_group`, `city`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Seed Initial Blood Bank Stock
-- ============================================================
INSERT INTO `blood_stock` (`blood_group`, `units_available`) VALUES
  ('A+', 24),
  ('A-', 8),
  ('B+', 31),
  ('B-', 6),
  ('AB+', 14),
  ('AB-', 4),
  ('O+', 29),
  ('O-', 11)
ON DUPLICATE KEY UPDATE `units_available` = VALUES(`units_available`);

-- ============================================================
-- Seed Sample Donors (Directory Demo Records)
-- Note: Register via register.php to create a login-enabled donor account.
-- ============================================================
INSERT INTO `donors`
  (`full_name`, `email`, `password_hash`, `phone`, `blood_group`, `age`, `gender`, `city`, `state`, `last_donation_date`, `is_available`)
VALUES
  ('Aarav Sharma', 'aarav.sharma@example.com', '', '9876543210', 'O+', 26, 'Male', 'New Delhi', 'Delhi', '2026-08-12', 1),
  ('Priya Nair', 'priya.nair@example.com', '', '9823456712', 'A+', 24, 'Female', 'Mumbai', 'Maharashtra', '2026-07-05', 1),
  ('Rohan Verma', 'rohan.verma@example.com', '', '9911223344', 'B+', 29, 'Male', 'Bengaluru', 'Karnataka', '2026-11-20', 0),
  ('Sneha Kulkarni', 'sneha.k@example.com', '', '9765432109', 'O-', 31, 'Female', 'Pune', 'Maharashtra', '2026-06-18', 1),
  ('Vikram Singh', 'vikram.singh@example.com', '', '9810098100', 'AB+', 27, 'Male', 'Jaipur', 'Rajasthan', '2026-05-10', 1),
  ('Ananya Chatterjee', 'ananya.c@example.com', '', '9830123456', 'A-', 23, 'Female', 'Kolkata', 'West Bengal', NULL, 1),
  ('Karthik Reddy', 'karthik.r@example.com', '', '9848012345', 'B-', 34, 'Male', 'Hyderabad', 'Telangana', '2026-04-22', 1),
  ('Meera Krishnan', 'meera.k@example.com', '', '9444123456', 'AB-', 28, 'Female', 'Chennai', 'Tamil Nadu', NULL, 1)
ON DUPLICATE KEY UPDATE `city` = VALUES(`city`);

-- ============================================================
-- Seed Sample Blood Requests
-- ============================================================
INSERT INTO `blood_requests`
  (`patient_name`, `blood_group`, `units_needed`, `hospital_name`, `city`, `contact_phone`, `urgency`, `status`, `requester_email`, `notes`)
VALUES
  ('Rajesh Kumar', 'O-', 2, 'AIIMS Hospital', 'New Delhi', '9811122233', 'Critical', 'Pending', 'family.kumar@example.com', 'Scheduled emergency surgery tomorrow morning.'),
  ('Sunita Deshmukh', 'A+', 3, 'KEM Hospital', 'Mumbai', '9820011223', 'Urgent', 'Pending', 'care.deshmukh@example.com', 'Thalassemia transfusion support required.'),
  ('Arjun Mehta', 'B+', 1, 'Manipal Hospital', 'Bengaluru', '9900112233', 'Normal', 'Pending', 'arjun.care@example.com', 'Planned orthopedic procedure this week.'),
  ('Kavita Iyer', 'AB+', 2, 'Apollo Hospital', 'Chennai', '9444099887', 'Urgent', 'Fulfilled', 'iyer.family@example.com', 'Donor matched and units arranged.');
