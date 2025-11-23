<?php
declare(strict_types=1);
session_start();

// Ensure DIR is defined so require_once paths work
if (!defined('DIR')) {
    define('DIR', __DIR__);
}

require_once DIR . '/db.php';

$mysqli = get_db_connection();
$errors = [];
$successMessage = '';

if ($mysqli === null || $mysqli === false) {
    $errors[] = 'Database connection failed. Some features may be unavailable.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = trim($_POST['password'] ?? '');
    if ($password === '') {
        $errors[] = 'Please provide the admin password.';
    } else {
        // كلمة المرور الافتراضية: admin123
        if ($password === 'admin123') {
            $_SESSION['user_id'] = 1;
            $_SESSION['username'] = 'admin';
            $_SESSION['role'] = 'admin';
            header('Location: admin_dashboard.php');
            exit;
        } else {
            $errors[] = 'Invalid password.';
        }
    }
}

$mysqliCloseCandidate = $mysqli;
if ($mysqliCloseCandidate instanceof mysqli) {
    $mysqliCloseCandidate->close();
}
?>

<?php include DIR . '/includes/header.php'; ?>

<section class="card">
    <h2>🔐 Admin Login</h2>
    
    <div class="login-hint">
        <strong>💡 Admin Access Only:</strong> 
        <ul>
            <li>Applicants can apply directly without login</li>
        </ul>
    </div>

    <?php if ($errors): ?>
        <div class="alert error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="">
        <div class="form-row">
            <label for="password">🔒 Admin Password</label>
            <input type="password" id="password" name="password" 
                   placeholder="Enter admin password" required />
            <div class="help-text">
                
            </div>
        </div>
        
        <div class="form-row">
            <button type="submit" class="btn">🚀 Login as Admin</button>
        </div>
    </form>
</section>

<?php include DIR . '/includes/footer.php'; ?>