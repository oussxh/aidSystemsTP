<?php
declare(strict_types=1);

// Ensure DIR is defined for require paths
if (!defined('DIR')) {
    define('DIR', __DIR__);
}

// Create initial connection to create database if needed
$initMysqli = new mysqli('localhost', 'root', '');
if ($initMysqli->connect_error) {
    die('Connection failed: ' . $initMysqli->connect_error);
}

$initMysqli->query("CREATE DATABASE IF NOT EXISTS aid_system_tp2");
$initMysqli->select_db('aid_system_tp2');

// Load db helper and try to get configured connection
require_once DIR . '/db.php';
$mysqli = null;
if (function_exists('get_db_connection')) {
    $mysqli = get_db_connection();
}

// Fallback to the initial connection if get_db_connection() failed
if (!($mysqli instanceof mysqli)) {
    $mysqli = $initMysqli;
} else {
    // we will not need the initial connection anymore
    if ($initMysqli instanceof mysqli) {
        $initMysqli->close();
    }
}

// Ensure charset
$mysqli->set_charset('utf8mb4');

// Create applicants table
$mysqli->query("
    CREATE TABLE IF NOT EXISTS applicants (
        id INT AUTO_INCREMENT PRIMARY KEY,
        applicant_id INT UNIQUE NOT NULL,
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
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// Create scoring_weights table
$mysqli->query("
    CREATE TABLE IF NOT EXISTS scoring_weights (
        id INT AUTO_INCREMENT PRIMARY KEY,
        experience_weight DECIMAL(3,2) DEFAULT 0.30,
        education_weight DECIMAL(3,2) DEFAULT 0.25,
        english_weight DECIMAL(3,2) DEFAULT 0.20,
        criminal_weight DECIMAL(3,2) DEFAULT 0.15,
        age_weight DECIMAL(3,2) DEFAULT 0.10,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )
");

// Insert default weights (ignore duplicates)
$mysqli->query("
    INSERT IGNORE INTO scoring_weights 
    (experience_weight, education_weight, english_weight, criminal_weight, age_weight) 
    VALUES (0.30, 0.25, 0.20, 0.15, 0.10)
");

// Sample data
$sampleApplicants = [
    [1001, 'John', 'Doe', '1990-01-15', '123 Main St, New York', 'Bachelor', 5, 'No', 'Good'],
    [1002, 'Jane', 'Smith', '1985-05-20', '456 Elm St, Los Angeles', 'Master', 10, 'No', 'Excellent'],
    [1003, 'Bob', 'Johnson', '1992-08-10', '789 Oak St, Chicago', 'High School', 3, 'Yes', 'Average'],
    [1004, 'Alice', 'Williams', '1988-12-05', '321 Pine St, Houston', 'PhD', 15, 'No', 'Excellent'],
    [1005, 'Charlie', 'Brown', '1995-03-25', '654 Maple St, Phoenix', 'Bachelor', 2, 'No', 'Good'],
];

$insertSql = "
    INSERT IGNORE INTO applicants 
    (applicant_id, first_name, last_name, date_of_birth, personal_address, 
     education_level, experience_years, criminal_record, english_level) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
";

foreach ($sampleApplicants as $applicant) {
    $stmt = $mysqli->prepare($insertSql);
    if ($stmt === false) {
        error_log('Prepare failed (insert applicant): ' . $mysqli->error);
        continue;
    }

    // assign to local variables for bind_param
    $applicant_id = (int)$applicant[0];
    $first_name = $applicant[1];
    $last_name = $applicant[2];
    $date_of_birth = $applicant[3];
    $personal_address = $applicant[4];
    $education_level = $applicant[5];
    $experience_years = (int)$applicant[6];
    $criminal_record = $applicant[7];
    $english_level = $applicant[8];

    if (! $stmt->bind_param('isssssiss',
        $applicant_id, $first_name, $last_name, $date_of_birth,
        $personal_address, $education_level, $experience_years,
        $criminal_record, $english_level
    )) {
        error_log('bind_param failed: ' . $stmt->error);
        $stmt->close();
        continue;
    }

    if (! $stmt->execute()) {
        error_log('Execute failed (insert applicant): ' . $stmt->error);
    }

    $stmt->close();
}

$mysqli->close();

echo "✅ Database setup completed successfully!<br>";
echo "📊 Sample data inserted: " . count($sampleApplicants) . " applicants<br>";
echo "⚖️ Default scoring weights configured<br>";
echo "🚀 You can now <a href='login.php'>login to the system</a>";
?>
