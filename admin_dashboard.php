<?php
declare(strict_types=1);
session_start();

// Ensure DIR is defined for includes
if (!defined('DIR')) {
    define('DIR', __DIR__);
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once DIR . '/db.php';
require_once DIR . '/scoring_system.php';

$mysqli = get_db_connection();
$scoringSystem = new ScoringSystem();

// Get current weights
$weights = $scoringSystem->getWeights();

// إحصائيات للمسؤول
$stmt = $mysqli->prepare('SELECT COUNT(*) as total FROM applicants');
if ($stmt === false) {
    error_log('DB prepare failed (count): ' . $mysqli->error);
    $totalApplicants = 0;
} else {
    $stmt->execute();
    $result = $stmt->get_result();
    $totalApplicants = ($result) ? (int)$result->fetch_assoc()['total'] : 0;
    $stmt->close();
}

// أفضل المتقدمين حسب النقاط باستخدام الأوزان الحالية
$sql = "
    SELECT a.*, 
           (a.experience_years * 5 * ? +
            CASE a.education_level 
               WHEN 'High School' THEN 60 WHEN 'Bachelor' THEN 75 
               WHEN 'Master' THEN 85 WHEN 'PhD' THEN 100 END * ? +
            CASE a.english_level 
               WHEN 'Poor' THEN 40 WHEN 'Average' THEN 65 
               WHEN 'Good' THEN 80 WHEN 'Excellent' THEN 100 END * ? +
            CASE a.criminal_record WHEN 'No' THEN 100 ELSE 0 END * ? +
            CASE WHEN TIMESTAMPDIFF(YEAR, a.date_of_birth, CURDATE()) BETWEEN 25 AND 35 THEN 100
                 WHEN TIMESTAMPDIFF(YEAR, a.date_of_birth, CURDATE()) BETWEEN 20 AND 45 THEN 70
                 ELSE 30 END * ?) as score
    FROM applicants a 
    ORDER BY score DESC 
    LIMIT 5
";

$stmt = $mysqli->prepare($sql);
if ($stmt === false) {
    error_log('DB prepare failed (top applicants): ' . $mysqli->error);
    $topApplicants = [];
} else {
    $stmt->bind_param('ddddd', 
        $weights['experience_weight'],
        $weights['education_weight'], 
        $weights['english_weight'],
        $weights['criminal_weight'],
        $weights['age_weight']
    );
    $stmt->execute();
    $result = $stmt->get_result();
    $topApplicants = ($result) ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
}

$mysqli->close();
?>

<?php include DIR . '/includes/header.php'; ?>

<section class="card">
    <h2>📊 Admin Dashboard</h2>
    <p class="muted">Welcome to the Recruitment System admin dashboard.</p>

    <div class="grid">
        <div class="col-6">
            <div class="card">
                <h3>📈 Total Applicants</h3>
                <p style="font-size: 2rem; font-weight: bold; color: #3498db;">
                    <?php echo htmlspecialchars((string)$totalApplicants); ?>
                </p>
            </div>
        </div>
        <div class="col-6">
            <div class="card">
                <h3>⭐ Top Applicants by Score</h3>
                <ul style="list-style: none; padding: 0;">
                    <?php foreach ($topApplicants as $applicant): ?>
                        <li style="padding: 0.5rem 0; border-bottom: 1px solid #ecf0f1;">
                            <strong><?php echo htmlspecialchars($applicant['first_name'] . ' ' . $applicant['last_name']); ?></strong>
                            <span class="badge badge-success" style="float: right;">
                                <?php
                                    $scoreVal = isset($applicant['score']) ? (float)$applicant['score'] : 0.0;
                                    echo htmlspecialchars((string)round($scoreVal, 1));
                                ?>%
                            </span>
                            <br>
                            <small><?php echo htmlspecialchars((string)$applicant['experience_years']); ?> years experience</small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="grid" style="margin-top: 2rem;">
        <div class="col-6">
            <a href="view_applicants.php" class="btn" style="display: block; text-align: center;">
                👥 View All Applicants
            </a>
        </div>
        <div class="col-6">
            <a href="manage_weights.php" class="btn btn-secondary" style="display: block; text-align: center;">
                ⚖️ Manage Scoring
            </a>
        </div>
    </div>
</section>

<?php include DIR . '/includes/footer.php'; ?>