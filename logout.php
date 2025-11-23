<?php
declare(strict_types=1);
session_start();

// Unset all session variables
$_SESSION = [];

// Delete session cookie if present
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// Destroy session data on the server
session_destroy();

// Regenerate session id for safety
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
session_regenerate_id(true);

// Redirect to login
header('Location: login.php');
exit;
?>
