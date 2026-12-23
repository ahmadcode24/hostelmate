-- =====================================================================
-- HostelMate - Hostel & Mess Management System (NUML / Pakistan Edition)
-- Dual-Portal System: Admin Portal + Student Portal
--
-- Room Number Format:
--   G = Ground Floor (e.g. G12, G15)
--   F = First Floor  (e.g. F08, F14)
--   S = Second Floor (e.g. S18, S22)
--
-- Student Roll Number Format:
--   numl-f24-12345
--
-- Default Logins:
--   Admin   : admin / admin123
--   Student : numl-f24-12345 / student123
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `hostelmate`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hostelmate`;

-- Drop existing tables in reverse foreign-key order for clean re-imports
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `notices`;
DROP TABLE IF EXISTS `fees`;
DROP TABLE IF EXISTS `mess_menu`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `admins`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. Admins Table
-- Default login: admin / admin123
-- ---------------------------------------------------------------------
CREATE TABLE `admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `admins` (`username`, `password_hash`, `full_name`) VALUES
('admin', SHA2('admin123', 256), 'Hostel Warden');

-- ---------------------------------------------------------------------
-- 2. Rooms Table (G = Ground, F = First, S = Second Floor | Rent in Rs.)
-- ---------------------------------------------------------------------
CREATE TABLE `rooms` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `room_number` VARCHAR(20) NOT NULL UNIQUE,
    `room_type` ENUM('Single', 'Double', 'Triple', 'Four-Bed') NOT NULL DEFAULT 'Double',
    `capacity` INT NOT NULL DEFAULT 2,
    `monthly_rent` DECIMAL(10, 2) NOT NULL DEFAULT 12000.00,
    `status` ENUM('Available', 'Full', 'Maintenance') NOT NULL DEFAULT 'Available',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `rooms` (`room_number`, `room_type`, `capacity`, `monthly_rent`, `status`) VALUES
('G12', 'Single',   1, 18000.00, 'Full'),
('G15', 'Double',   2, 12000.00, 'Full'),
('F08', 'Double',   2, 12000.00, 'Available'),
('F14', 'Triple',   3,  9500.00, 'Available'),
('S18', 'Double',   2, 12000.00, 'Available'),
('S22', 'Four-Bed', 4,  8000.00, 'Maintenance');

-- ---------------------------------------------------------------------
-- 3. Students Table (NUML Roll Number Format + Student Portal Login)
-- Default student password: student123
-- ---------------------------------------------------------------------
CREATE TABLE `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `roll_number` VARCHAR(30) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `department` VARCHAR(80) NOT NULL,
    `room_id` INT NULL,
    `admission_date` DATE NOT NULL,
    `status` ENUM('Active', 'Checked Out') NOT NULL DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_students_room`
        FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO `students` (`roll_number`, `password_hash`, `full_name`, `email`, `phone`, `department`, `room_id`, `admission_date`, `status`) VALUES
('numl-f24-12345', SHA2('student123', 256), 'Hamza Tariq',     'hamza.tariq@numl.edu.pk',     '0300-4521890', 'Computer Science',        1, '2025-09-01', 'Active'),
('numl-f24-12346', SHA2('student123', 256), 'Ayesha Siddiqui', 'ayesha.siddiqui@numl.edu.pk', '0321-7845123', 'Software Engineering',    2, '2025-09-01', 'Active'),
('numl-f24-12347', SHA2('student123', 256), 'Bilal Ahmed',     'bilal.ahmed@numl.edu.pk',     '0333-9124567', 'Electrical Engineering',  2, '2025-09-03', 'Active'),
('numl-f24-12348', SHA2('student123', 256), 'Fatima Zahra',    'fatima.zahra@numl.edu.pk',    '0345-6712345', 'Artificial Intelligence', 3, '2025-09-05', 'Active'),
('numl-f24-12349', SHA2('student123', 256), 'Usman Farooq',    'usman.farooq@numl.edu.pk',    '0301-8894321', 'Information Technology',  4, '2025-09-10', 'Active'),
('numl-f24-12350', SHA2('student123', 256), 'Hira Nawaz',      'hira.nawaz@numl.edu.pk',      '0312-5567890', 'International Relations', 4, '2025-09-12', 'Active'),
('numl-f24-12351', SHA2('student123', 256), 'Zainab Malik',    'zainab.malik@numl.edu.pk',    '0302-3349012', 'Business Administration', 5, '2025-09-15', 'Active');

-- ---------------------------------------------------------------------
-- 4. Weekly Mess Menu Table (7 Days - Pakistani Hostel Menu)
-- ---------------------------------------------------------------------
CREATE TABLE `mess_menu` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `day_of_week` ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL UNIQUE,
    `breakfast` VARCHAR(255) NOT NULL,
    `lunch` VARCHAR(255) NOT NULL,
    `dinner` VARCHAR(255) NOT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `mess_menu` (`day_of_week`, `breakfast`, `lunch`, `dinner`) VALUES
('Monday',    'Aloo Paratha, Dahi & Chai',           'Daal Chawal, Achar & Fresh Salad',          'Chicken Karahi, Tandoori Roti & Raita'),
('Tuesday',   'Anda Paratha, Omelette & Chai',       'Kari Pakora, White Rice & Chapati',         'Aloo Gosht, Roti & Green Salad'),
('Wednesday', 'Channay, Paratha & Doodh Patti',      'Daal Mash, Chapati & Mint Raita',           'Chicken Biryani, Raita & Kheer'),
('Thursday',  'Bread Omelette, Jam Toast & Chai',    'Mix Sabzi, Daal Chana & Roti',              'Beef Qeema, Chapati & Fresh Salad'),
('Friday',    'Naan Channay & Chai',                 'Special Chicken Pulao, Shami Kabab & Raita','Daal Makhani, Roti & Zarda'),
('Saturday',  'Aloo Paratha, Pickle & Chai',         'Lobia Chawal, Raita & Salad',               'Chicken Qorma, Naan & Raita'),
('Sunday',    'Halwa Puri, Channay & Lassi',         'Special Chicken Handi, Naan & Raita',       'Chicken Corn Soup & Egg Fried Rice');

-- ---------------------------------------------------------------------
-- 5. Notice Board Table (Updated by Admin, Viewed by Students)
-- ---------------------------------------------------------------------
CREATE TABLE `notices` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(160) NOT NULL,
    `category` ENUM('General', 'Mess', 'Hostel Rules', 'Urgent') NOT NULL DEFAULT 'General',
    `content` TEXT NOT NULL,
    `posted_by` VARCHAR(100) NOT NULL DEFAULT 'Hostel Warden',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `notices` (`title`, `category`, `content`, `posted_by`) VALUES
('Winter Hostel Gate Closing Timings', 'Hostel Rules', 'All hostel residents are informed that the main gate will close strictly at 10:00 PM during the winter semester. Late entry requires prior written permission from the Warden.', 'Hostel Warden'),
('Sunday Special Halwa Puri Breakfast', 'Mess', 'This Sunday breakfast will be served from 8:30 AM to 10:30 AM featuring Halwa Puri, Channay, and Lassi in the main mess hall.', 'Hostel Warden'),
('Scheduled Water Tank Cleaning (Second Floor)', 'Urgent', 'Water supply on the Second Floor (S-series rooms) will remain suspended on Saturday from 11:00 AM to 1:30 PM for overhead tank cleaning. Please store water accordingly.', 'Hostel Warden'),
('High-Speed Wi-Fi Router Upgrade Completed', 'General', 'New dual-band routers have been installed on the Ground (G), First (F), and Second (S) floors. Please reconnect using the updated hostel credentials available at the reception desk.', 'Hostel Warden');

-- ---------------------------------------------------------------------
-- 6. Student Complaints Table (Submitted by Students -> Handled by Admin)
-- ---------------------------------------------------------------------
CREATE TABLE `complaints` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `category` ENUM('Plumbing', 'Electrical', 'Wi-Fi', 'Mess Food', 'Cleaning', 'Furniture', 'Other') NOT NULL DEFAULT 'Other',
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `priority` ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
    `status` ENUM('Pending', 'In Progress', 'Resolved') NOT NULL DEFAULT 'Pending',
    `admin_remarks` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_complaints_student`
        FOREIGN KEY (`student_id`) REFERENCES `students`(`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO `complaints` (`student_id`, `category`, `title`, `description`, `priority`, `status`, `admin_remarks`) VALUES
(1, 'Wi-Fi',      'Weak Wi-Fi signal near Room G12',   'Internet disconnects frequently in the evening during online classes.',             'High',   'In Progress', 'Technician scheduled to check Ground Floor router.'),
(3, 'Electrical', 'Ceiling fan dimmer not working',    'Fan in Room G15 only runs at full speed; dimmer knob needs replacement.',         'Medium', 'Pending',     NULL),
(4, 'Plumbing',   'Leaking washbasin tap in Room F08', 'Water drips continuously from the washbasin tap in Room F08.',                      'High',   'Pending',     NULL),
(5, 'Mess Food',  'Breakfast served late on Tuesday',  'Breakfast counter opened 20 minutes late causing students to rush for 8 AM class.', 'Low',    'Resolved',    'Mess contractor instructed to open strictly at 7:15 AM.');
