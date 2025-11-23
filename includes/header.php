<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recruitment System</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="container nav-inner">
            <a href="add_candidate.php" class="brand">🏢 Recruitment System</a>
            <ul class="nav-links">
                <li><a href="add_candidate.php">📝 Apply Now</a></li>
                <li><a href="my_profile.php">🔍 Check Application</a></li>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <li class="dropdown">
                        <div class="dropdown-toggle admin-badge">
                            ⚙️ Admin (<?php echo htmlspecialchars($_SESSION['username']); ?>)
                        </div>
                        <div class="dropdown-menu">
                            <a href="admin_dashboard.php">
                                📊 Dashboard
                            </a>
                            <a href="view_applicants.php">
                                👥 View Applicants
                            </a>
                            <a href="top_applicants.php">
                                ⭐ Top Applicants
                            </a>
                            <a href="manage_weights.php">
                                ⚖️ Manage Weights
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="logout.php">
                                🚪 Logout
                            </a>
                        </div>
                    </li>
                <?php else: ?>
                    <li><a href="login.php" class="login-icon">🔐 Admin Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    <main class="container">