-- ==============================================================================
-- MOODLE CUSTOM REGISTRATION SYSTEM - DATABASE SCHEMA & SEED DATA
-- Target Database: Moodle Database (e.g., bitnami_moodle)
-- Compatible with: MySQL 5.7+, MySQL 8.0+, MariaDB 10.3+
-- ==============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------------------------
-- 1. Table: reg_admins
-- Manages administrative users with approval workflow and super-admin rights.
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reg_admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `fullname` VARCHAR(150) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `status` ENUM('pending', 'active', 'rejected') NOT NULL DEFAULT 'pending',
    `is_super` TINYINT(1) NOT NULL DEFAULT 0,
    `approved_by` INT NULL,
    `timecreated` BIGINT NOT NULL,
    `timemodified` BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. Table: reg_institutions
-- Stores institutions/colleges with their display names and database codes.
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reg_institutions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `timecreated` BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. Table: reg_departments
-- Stores departments/units with their display names and database codes.
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reg_departments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `timecreated` BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. Table: mdl_user_credentials
-- Stores plain-text passwords for administrator review in the Member Directory.
-- Linked via foreign key to Moodle's primary mdl_user table (deletes automatically with user).
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `mdl_user_credentials` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT NOT NULL,
    `idnumber` VARCHAR(255) NOT NULL,
    `username` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `plain_password` VARCHAR(255) NOT NULL,
    `timecreated` BIGINT NOT NULL,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_idnumber` (`idnumber`),
    INDEX `idx_username` (`username`),
    CONSTRAINT `fk_cred_mdl_user` FOREIGN KEY (`user_id`) REFERENCES `mdl_user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4B. Table: reg_settings
-- Stores portal settings such as show_default_admin_login toggle.
-- ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reg_settings` (
    `setting_key` VARCHAR(100) PRIMARY KEY,
    `setting_value` TEXT NOT NULL,
    `timemodified` BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `reg_settings` (`setting_key`, `setting_value`, `timemodified`)
VALUES
    ('show_default_admin_login', '1', UNIX_TIMESTAMP()),
    ('show_isetting_login_link', '1', UNIX_TIMESTAMP());

-- ==============================================================================
-- SEED DATA INSERTIONS
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- 5. Seed Default Super Administrator
-- Username: admin
-- Password: AdminPassword2026!
-- Status: active (Super Administrator)
-- ------------------------------------------------------------------------------
INSERT INTO `reg_admins` 
    (`username`, `fullname`, `email`, `password`, `status`, `is_super`, `approved_by`, `timecreated`, `timemodified`)
VALUES 
    (
        'admin', 
        'System Administrator', 
        'admin@example.com', 
        -- Standard PHP password_hash for 'AdminPassword2026!' using BCRYPT:
        '$2y$10$w0M8965R9eH6J4Y4e02VbO4e/k3hHkR5u1gQO6aM8iQvA2e4N2w6K', 
        'active', 
        1, 
        NULL, 
        UNIX_TIMESTAMP(), 
        UNIX_TIMESTAMP()
    )
ON DUPLICATE KEY UPDATE `status` = 'active', `is_super` = 1;

-- ------------------------------------------------------------------------------
-- 6. Seed Starter Institutions / Colleges
-- Users select the full name, but only the `code` is saved to mdl_user.institution.
-- ------------------------------------------------------------------------------
INSERT INTO `reg_institutions` (`name`, `code`, `timecreated`) VALUES
    ('College of Health Sciences', 'CHS', UNIX_TIMESTAMP()),
    ('College of Science & Technology', 'CST', UNIX_TIMESTAMP()),
    ('College of Humanities & Social Sciences', 'CHSS', UNIX_TIMESTAMP()),
    ('Faculty of Engineering', 'FENG', UNIX_TIMESTAMP()),
    ('School of Business & Economics', 'SBE', UNIX_TIMESTAMP()),
    ('Faculty of Law', 'LAW', UNIX_TIMESTAMP())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- ------------------------------------------------------------------------------
-- 7. Seed Starter Departments / Units
-- Users select the full name, but only the `code` is saved to mdl_user.department.
-- ------------------------------------------------------------------------------
INSERT INTO `reg_departments` (`name`, `code`, `timecreated`) VALUES
    ('Department of Nursing', 'NUR', UNIX_TIMESTAMP()),
    ('Department of Computer Science', 'CSC', UNIX_TIMESTAMP()),
    ('Department of Biochemistry', 'BCH', UNIX_TIMESTAMP()),
    ('Department of Electrical Engineering', 'EEE', UNIX_TIMESTAMP()),
    ('Department of Business Administration', 'BUS', UNIX_TIMESTAMP()),
    ('Department of Mechanical Engineering', 'MEE', UNIX_TIMESTAMP()),
    ('Department of Accounting', 'ACC', UNIX_TIMESTAMP()),
    ('Department of Commercial Law', 'CML', UNIX_TIMESTAMP())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

SET FOREIGN_KEY_CHECKS = 1;
