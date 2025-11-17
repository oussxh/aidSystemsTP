<?php
declare(strict_types=1);
session_start();

if (isset($_SESSION['role'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/db.php';

$mysqli = get_db_connection();

$errors = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginType = $_POST['login_type'] ?? 'admin';

    if ($loginType === 'admin') {
        $password = trim($_POST['password'] ?? '');
        if ($password === '') {
            $errors[] = 'Please provide the admin password.';
        } else {
            // Check admin password
            if (password_verify($password, password_hash('admin123', PASSWORD_DEFAULT))) {
                $_SESSION['user_id'] = 1; // Fixed admin ID
                $_SESSION['username'] = 'admin';
                $_SESSION['role'] = 'admin';
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Invalid password.';
            }
        }
    } else {
        // Applicant login - redirect to add_candidate
        $_SESSION['role'] = 'applicant';
        $_SESSION['user_id'] = 0; // No specific user ID for applicants
        $_SESSION['username'] = 'applicant';
        header('Location: add_candidate.php');
        exit;
    }
}

$mysqli->close();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<section class="card">
    <h2>Login</h2>
    <p class="muted">Please log in to access the system.</p>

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
            <label for="login_type">Login as</label>
            <select id="login_type" name="login_type" required>
                <option value="admin" <?php echo (($_POST['login_type'] ?? 'admin') === 'admin') ? 'selected' : ''; ?>>Admin</option>
                <option value="applicant" <?php echo (($_POST['login_type'] ?? '') === 'applicant') ? 'selected' : ''; ?>>Applicant</option>
            </select>
        </div>
        <div id="admin_fields" class="form-row">
            <label for="password">Admin Password</label>
            <input type="password" id="password" name="password" />
        </div>
        <div class="form-row">
            <button type="submit" class="btn">Login</button>
        </div>
    </form>
    <script>
        document.getElementById('login_type').addEventListener('change', function() {
            var adminFields = document.getElementById('admin_fields');
            if (this.value === 'admin') {
                adminFields.style.display = 'block';
            } else {
                adminFields.style.display = 'none';
            }
        });
        // Trigger on page load
        document.getElementById('login_type').dispatchEvent(new Event('change'));
    </script>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
