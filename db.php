<?php
declare(strict_types=1);

function get_db_connection(): mysqli {
    $host = 'localhost';
    $user = 'root';
    $password = '';
    $database = 'aid_system_tp2';

    $mysqli = new mysqli($host, $user, $password, $database);

    if ($mysqli->connect_error) {
        die('Connection failed: ' . $mysqli->connect_error);
    }

    return $mysqli;
}
?> 
