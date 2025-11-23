<?php
declare(strict_types=1);
session_start();

// Ensure DIR is defined for includes
if (!defined('DIR')) {
    define('DIR', __DIR__);
}

require_once DIR . '/db.php';

$mysqli = get_db_connection();
$errors = [];
$applicantData = null;
$applicantId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $applicantId = trim($_POST['applicant_id'] ?? '');
    
    if ($applicantId === '') {
        $errors[] = 'Please enter your Applicant ID.';
    } elseif (!is_numeric($applicantId) || (int)$applicantId <= 0) {
        $errors[] = 'Please enter a valid Applicant ID (numbers only).';
    } else {
        // Search for applicant data
        $stmt = $mysqli->prepare('
            SELECT applicant_id, first_name, last_name, date_of_birth, personal_address, 
                   education_level, experience_years, criminal_record, english_level, created_at
            FROM applicants 
            WHERE applicant_id = ?
        ');
        
        if ($stmt) {
            $stmt->bind_param('i', $applicantId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $applicantData = $result->fetch_assoc();
            } else {
                $errors[] = 'No application found with ID: ' . htmlspecialchars($applicantId);
            }
            $stmt->close();
        } else {
            $errors[] = 'Database error: ' . $mysqli->error;
        }
    }
}

if ($mysqli instanceof mysqli) {
    $mysqli->close();
}
?>

<?php include DIR . '/includes/header.php'; ?>

<section class="card">
    <h2>👤 My Application Profile</h2>
    <p class="muted">Enter your Applicant ID to view your application details.</p>

    <?php if ($errors): ?>
        <div class="alert error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!$applicantData): ?>
        <form method="post" action="">
            <div class="form-row">
                <label for="applicant_id">🔢 Applicant ID</label>
                <input type="text" id="applicant_id" name="applicant_id" 
                       value="<?php echo htmlspecialchars($applicantId); ?>" 
                       required placeholder="Enter your Applicant ID" 
                       pattern="[0-9]+" title="Please enter numbers only" />
                <div class="help-text">
                    Enter the Applicant ID you received when you submitted your application.
                </div>
            </div>
            
            <div class="form-row">
                <button type="submit" class="btn">🔍 View My Application</button>
                <a href="add_candidate.php" class="btn btn-secondary">📝 Submit New Application</a>
            </div>
        </form>
    <?php else: ?>
        <div class="alert success">
            ✅ Application found! Here are your details:
        </div>

        <div class="application-details">
            <div class="grid">
                <div class="col-6 form-row">
                    <label>Applicant ID</label>
                    <div class="display-field">
                        <strong><?php echo htmlspecialchars((string)$applicantData['applicant_id']); ?></strong>
                    </div>
                </div>
                
                <div class="col-6 form-row">
                    <label>Application Date</label>
                    <div class="display-field">
                        <?php echo htmlspecialchars(date('F j, Y', strtotime($applicantData['created_at']))); ?>
                    </div>
                </div>
                
                <div class="col-6 form-row">
                    <label>First Name</label>
                    <div class="display-field">
                        <?php echo htmlspecialchars($applicantData['first_name']); ?>
                    </div>
                </div>
                
                <div class="col-6 form-row">
                    <label>Last Name</label>
                    <div class="display-field">
                        <?php echo htmlspecialchars($applicantData['last_name']); ?>
                    </div>
                </div>
                
                <div class="col-6 form-row">
                    <label>Date of Birth</label>
                    <div class="display-field">
                        <?php echo htmlspecialchars(date('F j, Y', strtotime($applicantData['date_of_birth']))); ?>
                    </div>
                </div>
                
                <div class="col-6 form-row">
                    <label>Personal Address</label>
                    <div class="display-field">
                        <?php echo htmlspecialchars($applicantData['personal_address']); ?>
                    </div>
                </div>
                
                <div class="col-6 form-row">
                    <label>Education Level</label>
                    <div class="display-field">
                        <?php echo htmlspecialchars($applicantData['education_level']); ?>
                    </div>
                </div>
                
                <div class="col-6 form-row">
                    <label>Years of Experience</label>
                    <div class="display-field">
                        <?php echo htmlspecialchars((string)$applicantData['experience_years']); ?> years
                    </div>
                </div>
                
                <div class="col-6 form-row">
                    <label>Criminal Record</label>
                    <div class="display-field">
                        <span class="status-badge <?php echo $applicantData['criminal_record'] === 'No' ? 'status-clean' : 'status-record'; ?>">
                            <?php echo htmlspecialchars($applicantData['criminal_record']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="col-6 form-row">
                    <label>English Proficiency</label>
                    <div class="display-field">
                        <span class="english-badge english-<?php echo strtolower(htmlspecialchars($applicantData['english_level'])); ?>">
                            <?php echo htmlspecialchars($applicantData['english_level']); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="form-row" style="text-align: center; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #ecf0f1;">
                <a href="my_profile.php" class="btn">🔍 Check Another Application</a>
                <a href="add_candidate.php" class="btn btn-secondary">📝 Submit New Application</a>
            </div>
        </div>
    <?php endif; ?>
</section>

<style>
.display-field {
    padding: 0.75rem;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    min-height: 2.75rem;
    display: flex;
    align-items: center;
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-weight: 600;
    font-size: 0.85rem;
}

.status-clean {
    background: #d4edda;
    color: #155724;
}

.status-record {
    background: #f8d7da;
    color: #721c24;
}

.english-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    color: white;
    font-weight: 600;
    font-size: 0.85rem;
}

.english-excellent { background: #27ae60; }
.english-good { background: #3498db; }
.english-average { background: #f39c12; color: #000; }
.english-poor { background: #e74c3c; }
</style>

<?php include DIR . '/includes/footer.php'; ?>