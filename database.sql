 CREATE DATABASE IF NOT EXISTS aid_system_tp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aid_system_tp;

CREATE TABLE IF NOT EXISTS applicants (
    id INT NOT NULL AUTO_INCREMENT,
    applicant_id INT NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    date_of_birth DATE NOT NULL,
    personal_address TEXT NOT NULL,
    education_level ENUM('High School','Bachelor','Master','PhD') NOT NULL,
    experience_years INT NOT NULL,
    criminal_record ENUM('Yes','No') NOT NULL,
    english_level ENUM('Poor','Average','Good','Excellent') NOT NULL,
    is_featured BOOLEAN DEFAULT FALSE,
    featured_reason VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS scoring_weights (
    id INT AUTO_INCREMENT PRIMARY KEY,
    experience_weight DECIMAL(3,2) DEFAULT 0.30,
    education_weight DECIMAL(3,2) DEFAULT 0.25,
    english_weight DECIMAL(3,2) DEFAULT 0.20,
    criminal_weight DECIMAL(3,2) DEFAULT 0.15,
    age_weight DECIMAL(3,2) DEFAULT 0.10,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO scoring_weights (experience_weight, education_weight, english_weight, criminal_weight, age_weight) 
VALUES (0.30, 0.25, 0.20, 0.15, 0.10);