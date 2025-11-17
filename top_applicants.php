<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/db.php';

$mysqli = get_db_connection();

// Get top applicants by experience
$stmt = $mysqli->prepare('SELECT applicant_id, first_name, last_name, experience_years, education_level, english_level FROM applicants ORDER BY experience_years DESC LIMIT 10');
$stmt->execute();
$result = $stmt->get_result();
$topApplicants = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$mysqli->close();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<section class="card">
    <h2>Top Applicants</h2>
    <p class="muted">Top 10 applicants ranked by years of experience.</p>

    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Experience (Years)</th>
                <th>Education</th>
                <th>English Level</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($topApplicants as $applicant): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string)$applicant['applicant_id']); ?></td>
                    <td><?php echo htmlspecialchars($applicant['first_name'] . ' ' . $applicant['last_name']); ?></td>
                    <td><?php echo htmlspecialchars((string)$applicant['experience_years']); ?></td>
                    <td><?php echo htmlspecialchars($applicant['education_level']); ?></td>
                    <td><?php echo htmlspecialchars($applicant['english_level']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
