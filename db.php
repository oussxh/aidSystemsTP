<?php
declare(strict_types=1);

function get_db_connection(): mysqli {
    $host = 'localhost';
    $user = 'root';
    $password = '';
    $database = 'recruitment_db';

    $mysqli = new mysqli($host, $user, $password, $database);

    if ($mysqli->connect_error) {
        // More detailed error information for debugging
        error_log('Database connection failed: ' . $mysqli->connect_error);
        throw new Exception('Database connection failed. Please check if the database exists and credentials are correct.');
    }

    $mysqli->set_charset('utf8mb4');
    return $mysqli;
}

// Test function to check database status
function check_database_status(): array {
    $status = [
        'connected' => false,
        'tables_exist' => false,
        'applicants_count' => 0,
        'error' => ''
    ];
    
    try {
        $mysqli = get_db_connection();
        $status['connected'] = true;
        
        // Check if applicants table exists
        $result = $mysqli->query("SHOW TABLES LIKE 'applicants'");
        if ($result->num_rows > 0) {
            $status['tables_exist'] = true;
            
            // Count applicants
            $countResult = $mysqli->query("SELECT COUNT(*) as count FROM applicants");
            $row = $countResult->fetch_assoc();
            $status['applicants_count'] = $row['count'];
        }
        
        $mysqli->close();
    } catch (Exception $e) {
        $status['error'] = $e->getMessage();
    }
    
    return $status;
}
?>