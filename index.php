<?php
declare(strict_types=1);
session_start();

// Redirect to application form as the first page
header('Location: add_candidate.php');
exit;
?>