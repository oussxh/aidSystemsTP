<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<section class="card">
    <h2>Admin Dashboard</h2>
    <p class="muted">Welcome, Admin. Choose an option below.</p>
    <div class="grid">
        <div class="col-6">
            <a href="view_applicants.php" class="btn">View All Applicants</a>
        </div>
        <div class="col-6">
            <a href="top_applicants.php" class="btn">View Top Applicants</a>
        </div>
        <div class="col-12">
            <a href="add_candidate.php" class="btn">Add Candidate</a>
        </div>
        <div class="col-12">
            <a href="logout.php" class="btn">Logout</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
