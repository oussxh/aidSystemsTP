<?php
declare(strict_types=1);
session_start();

// Ensure DIR is defined for includes
if (!defined('DIR')) {
    define('DIR', __DIR__);
}

if (!isset($_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

require_once DIR . '/db.php';
require_once DIR . '/scoring_system.php';

$scoringSystem = new ScoringSystem();
$mysqli = get_db_connection();

// Ensure we have a valid mysqli connection
if (!($mysqli instanceof mysqli)) {
    die('Database connection error. Please check configuration.');
}

// Get current weights
$weights = $scoringSystem->getWeights();

// Build dynamic SQL with current weights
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
                 ELSE 30 END * ?) as calculated_score
    FROM applicants a 
    ORDER BY calculated_score DESC 
    LIMIT 10
";

$stmt = $mysqli->prepare($sql);

$topApplicants = [];
if ($stmt === false) {
    error_log('DB prepare failed (top applicants): ' . $mysqli->error);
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
    $topApplicants = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
}

$mysqli->close();
?>


<?php include DIR . '/includes/header.php'; ?>

<section class="card">
    <h2>⭐ Top Applicants</h2>
    <p class="muted">Top 10 applicants ranked by comprehensive scoring system.</p>

    <div style="margin-bottom: 20px;">
        <a href="view_applicants.php" class="btn">👥 View All Applicants</a>
        <a href="manage_weights.php" class="btn btn-secondary">⚖️ Adjust Weights</a>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Rank</th>
                <th>ID</th>
                <th>Name</th>
                <th>Total Score</th>
                <th>Experience</th>
                <th>Education</th>
                <th>English</th>
                <th>Criminal Record</th>
                <th>Age</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($topApplicants as $index => $applicant): 
                // safe numeric and string handling
                $dob = $applicant['date_of_birth'] ?? null;
                $age = $dob ? (int)date_diff(date_create($dob), date_create('today'))->y : 0;
                $scoreVal = isset($applicant['calculated_score']) && is_numeric($applicant['calculated_score'])
                    ? (float)$applicant['calculated_score'] : 0.0;
                $scoreColor = (string)$scoringSystem->getScoreColor($scoreVal);
                $englishClass = htmlspecialchars(strtolower((string)($applicant['english_level'] ?? 'average')));
            ?>
                <tr>
                    <td>
                        <strong>
                            <?php if ($index === 0): ?>🥇
                            <?php elseif ($index === 1): ?>🥈
                            <?php elseif ($index === 2): ?>🥉
                            <?php else: ?>
                                #<?php echo $index + 1; ?>
                            <?php endif; ?>
                        </strong>
                    </td>
                    <td><?php echo htmlspecialchars((string)($applicant['applicant_id'] ?? '')); ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars((string)($applicant['first_name'] . ' ' . $applicant['last_name'])); ?></strong>
                    </td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars($scoreColor); ?>">
                            <?php echo htmlspecialchars((string)round($scoreVal, 1)); ?>%
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars((string)($applicant['experience_years'] ?? '0')); ?> years</td>
                    <td>
                        <span class="education-badge"><?php echo htmlspecialchars((string)($applicant['education_level'] ?? '')); ?></span>
                    </td>
                    <td>
                        <span class="english-badge english-<?php echo $englishClass; ?>">
                            <?php echo htmlspecialchars((string)($applicant['english_level'] ?? '')); ?>
                        </span>
                    </td>
                    <td>
                        <span class="criminal-badge <?php echo ($applicant['criminal_record'] ?? 'Yes') === 'No' ? 'clean' : 'has-record'; ?>">
                            <?php echo htmlspecialchars((string)($applicant['criminal_record'] ?? '')); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars((string)$age); ?> years</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top: 2rem; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
        <h4>📊 Scoring Breakdown</h4>
        <p><strong>Experience:</strong> 30% (5 points per year, max 100 points)</p>
        <p><strong>Education:</strong> 25% (High School: 60, Bachelor: 75, Master: 85, PhD: 100)</p>
        <p><strong>English Level:</strong> 20% (Poor: 40, Average: 65, Good: 80, Excellent: 100)</p>
        <p><strong>Criminal Record:</strong> 15% (No: 100, Yes: 0)</p>
        <p><strong>Age:</strong> 10% (25-35: 100, 20-24: 80, 36-45: 70, 46-55: 50, other: 30)</p>
    </div>
</section>

<?php include DIR . '/includes/footer.php'; ?>