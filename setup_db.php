<?php
declare(strict_types=1);

// Create database and tables
$mysqli = new mysqli('localhost', 'root', '');

if ($mysqli->connect_error) {
    die('Connection failed: ' . $mysqli->connect_error);
}

// Create database
$mysqli->query("CREATE DATABASE IF NOT EXISTS recruitment_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$mysqli->select_db('recruitment_db');

// Create applicants table
$mysqli->query("
CREATE TABLE IF NOT EXISTS applicants (
    id INT NOT NULL AUTO_INCREMENT,
    applicant_id VARCHAR(64) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    date_of_birth DATE NOT NULL,
    personal_address VARCHAR(255) NOT NULL,
    education_level ENUM('High School','Bachelor','Master','PhD') NOT NULL,
    experience_years INT NOT NULL DEFAULT 0,
    criminal_record ENUM('Yes','No') NOT NULL DEFAULT 'No',
    english_level ENUM('Poor','Average','Good','Excellent') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_applicant_id (applicant_id),
    INDEX idx_experience (experience_years),
    INDEX idx_education (education_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Create users table
$mysqli->query("
CREATE TABLE IF NOT EXISTS users (
    id INT NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','applicant') NOT NULL DEFAULT 'applicant',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Insert default admin user (password: admin123)
$hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
$mysqli->query("INSERT IGNORE INTO users (username, password, role) VALUES ('admin', '$hashedPassword', 'admin')");

// Insert sample applicants
$sampleApplicants = [
    ['APP20240001', 'John', 'Doe', '1990-05-15', '123 Main Street, New York, NY', 'Bachelor', 5, 'No', 'Good'],
    ['APP20240002', 'Jane', 'Smith', '1988-08-22', '456 Oak Avenue, Los Angeles, CA', 'Master', 8, 'No', 'Excellent'],
    ['APP20240003', 'Michael', 'Johnson', '1992-12-10', '789 Pine Road, Chicago, IL', 'High School', 3, 'Yes', 'Average'],
    ['APP20240004', 'Sarah', 'Williams', '1985-03-30', '321 Elm Street, Houston, TX', 'PhD', 12, 'No', 'Excellent'],
    ['APP20240005', 'Robert', 'Brown', '1995-07-18', '654 Maple Drive, Phoenix, AZ', 'Bachelor', 2, 'No', 'Good']
];

foreach ($sampleApplicants as $applicant) {
    $stmt = $mysqli->prepare("INSERT IGNORE INTO applicants (applicant_id, first_name, last_name, date_of_birth, personal_address, education_level, experience_years, criminal_record, english_level) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('ssssssiss', $applicant[0], $applicant[1], $applicant[2], $applicant[3], $applicant[4], $applicant[5], $applicant[6], $applicant[7], $applicant[8]);
    $stmt->execute();
    $stmt->close();
}

echo "Database setup completed successfully!<br>";
echo "Admin credentials: username: 'admin', password: 'admin123'<br>";
echo "<a href='login.php'>Go to Login</a>";

$mysqli->close();
?>