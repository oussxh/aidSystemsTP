-- Manual database creation script for the Recruitment project

CREATE DATABASE IF NOT EXISTS `recruitment_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `recruitment_db`;

CREATE TABLE IF NOT EXISTS `applicants` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`applicant_id` VARCHAR(64) NOT NULL,
	`first_name` VARCHAR(100) NOT NULL,
	`last_name` VARCHAR(100) NOT NULL,
	`date_of_birth` DATE NOT NULL,
	`personal_address` VARCHAR(255) NOT NULL,
	`education_level` VARCHAR(50) NOT NULL,
	`experience_years` INT NOT NULL DEFAULT 0,
	`criminal_record` ENUM('Yes','No') NOT NULL DEFAULT 'No',
	`english_level` VARCHAR(20) NOT NULL,
	`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (`id`),
	INDEX `idx_applicant_id` (`applicant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


