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

$scoringSystem = new ScoringSystem();
$mysqli = get_db_connection();
$errors = [];
$successMessage = '';

// Ensure we have a valid mysqli connection
if (!($mysqli instanceof mysqli)) {
    die('Database connection error. Please check configuration and try again.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = (int)$_POST['delete_id'];
    $stmt = $mysqli->prepare('DELETE FROM applicants WHERE id = ?');
    if ($stmt === false) {
        $errors[] = 'Failed to prepare delete statement: ' . $mysqli->error;
    } else {
        $stmt->bind_param('i', $deleteId);
        if ($stmt->execute()) {
            $successMessage = '✅ Applicant deleted successfully!';
        } else {
            $errors[] = 'Failed to delete applicant: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// الحصول على جميع المتقدمين
$stmt = $mysqli->prepare('
    SELECT id, applicant_id, first_name, last_name, date_of_birth, 
           personal_address, education_level, experience_years, 
           criminal_record, english_level, is_featured 
    FROM applicants 
    ORDER BY id DESC
');

$applicants = [];
if ($stmt === false) {
    $errors[] = 'Failed to prepare applicants query: ' . $mysqli->error;
} else {
    $stmt->execute();
    $result = $stmt->get_result();
    $applicants = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
}

// حساب النقاط لكل متقدم
$applicantsWithScores = [];
foreach ($applicants as $applicant) {
    $scoreRaw = $scoringSystem->calculateScore($applicant);
    $scoreVal = is_numeric($scoreRaw) ? (float)$scoreRaw : 0.0;
    $applicant['score'] = round($scoreVal, 1);
    $applicant['score_color'] = (string)$scoringSystem->getScoreColor($scoreVal);
    $applicantsWithScores[] = $applicant;
}

$mysqli->close();
?>

<?php include DIR . '/includes/header.php'; ?>

<section class="card">
    <h2>👥 View Applicants</h2>
    <p class="muted">Manage all applicants with intelligent scoring system</p>

    <?php if ($successMessage): ?>
        <div class="alert success"><?php echo htmlspecialchars((string)$successMessage); ?></div>
    <?php endif; ?>
    
    <?php if ($errors): ?>
        <div class="alert error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars((string)$err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="manage_weights.php" class="btn">⚖️ Manage Scoring Weights</a>
        <a href="top_applicants.php" class="btn btn-secondary">⭐ Top Applicants</a>
        <a href="add_candidate.php" class="btn">➕ Add New Applicant</a>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Score</th>
                <th>Experience</th>
                <th>Education</th>
                <th>English</th>
                <th>Criminal Record</th>
                <th>Featured</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($applicantsWithScores as $applicant): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string)$applicant['applicant_id']); ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($applicant['first_name'] . ' ' . $applicant['last_name']); ?></strong>
                        <br><small><?php echo htmlspecialchars((string)$applicant['date_of_birth']); ?></small>
                    </td>
                    <td>
                        <span class="badge badge-<?php echo htmlspecialchars((string)$applicant['score_color']); ?>">
                            <?php echo htmlspecialchars((string)$applicant['score']); ?>%
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars((string)$applicant['experience_years']); ?> years</td>
                    <td>
                        <span class="education-badge"><?php echo htmlspecialchars((string)$applicant['education_level']); ?></span>
                    </td>
                    <td>
                        <span class="english-badge english-<?php echo htmlspecialchars(strtolower((string)$applicant['english_level'])); ?>">
                            <?php echo htmlspecialchars((string)$applicant['english_level']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="criminal-badge <?php echo ($applicant['criminal_record'] === 'No') ? 'clean' : 'has-record'; ?>">
                            <?php echo htmlspecialchars((string)$applicant['criminal_record']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if (!empty($applicant['is_featured'])): ?>
                            <span class="featured-star">⭐</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="edit_candidate.php?id=<?php echo htmlspecialchars((string)$applicant['id']); ?>" class="btn btn-secondary">Edit</a>
                        <form method="post" action="" style="display: inline;">
                            <input type="hidden" name="delete_id" value="<?php echo htmlspecialchars((string)$applicant['id']); ?>" />
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this applicant?');">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<style>
.badge { 
    padding: 6px 12px; 
    border-radius: 15px; 
    color: white; 
    font-weight: bold;
    font-size: 0.85rem;
}
.badge-success { background: #27ae60; }
.badge-warning { background: #f39c12; color: #000; }
.badge-danger { background: #e74c3c; }

.education-badge { 
    background: #e9ecef; 
    padding: 4px 10px; 
    border-radius: 8px; 
    font-size: 0.85rem;
    font-weight: 500;
}

.english-badge { 
    padding: 4px 10px; 
    border-radius: 8px; 
    color: white;
    font-size: 0.85rem;
    font-weight: 500;
}
.english-excellent { background: #27ae60; }
.english-good { background: #3498db; }
.english-average { background: #f39c12; color: #000; }
.english-poor { background: #e74c3c; }

.criminal-badge { 
    padding: 4px 10px; 
    border-radius: 8px; 
    color: white;
    font-size: 0.85rem;
    font-weight: 500;
}
.criminal-badge.clean { background: #27ae60; }
.criminal-badge.has-record { background: #e74c3c; }

.featured-star {
    font-size: 1.2rem;
    color: #f39c12;
    text-align: center;
    display: block;
}
</style>

<?php include DIR . '/includes/footer.php'; ?>