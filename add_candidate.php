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
$successMessage = '';

if (!($mysqli instanceof mysqli)) {
    $errors[] = 'Database connection error. Please contact the administrator.';
} else {
    $mysqli->set_charset('utf8mb4');
}

function sanitize(string $value): string {
    return trim($value);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $date_of_birth = sanitize($_POST['date_of_birth'] ?? '');
    $personal_address = sanitize($_POST['personal_address'] ?? '');
    $education_level = sanitize($_POST['education_level'] ?? '');
    $experience_years_raw = $_POST['experience_years'] ?? '';
    $criminal_record = sanitize($_POST['criminal_record'] ?? 'No');
    $english_level = sanitize($_POST['english_level'] ?? 'Average');

    // التحقق من الصحة
    if ($first_name === '' || !preg_match('/^[A-Za-z\s\-\']{2,}$/', $first_name)) {
        $errors[] = 'Please provide a valid first name (letters and spaces only).';
    }
    if ($last_name === '' || !preg_match('/^[A-Za-z\s\-\']{2,}$/', $last_name)) {
        $errors[] = 'Please provide a valid last name (letters and spaces only).';
    }
    if ($date_of_birth === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_of_birth)) {
        $errors[] = 'Please provide a valid date of birth (YYYY-MM-DD).';
    }
    if ($personal_address === '' || strlen($personal_address) < 5) {
        $errors[] = 'Please provide a valid personal address (minimum 5 characters).';
    }
    $allowedEducation = ['High School','Bachelor','Master','PhD'];
    if (!in_array($education_level, $allowedEducation, true)) {
        $errors[] = 'Please choose a valid education level.';
    }
    if ($experience_years_raw === '' || !is_numeric($experience_years_raw)) {
        $errors[] = 'Please provide years of experience as a number.';
    }
    $experience_years = (int)$experience_years_raw;
    if ($experience_years < 0 || $experience_years > 60) {
        $errors[] = 'Experience years must be between 0 and 60.';
    }
    $allowedCriminal = ['Yes','No'];
    if (!in_array($criminal_record, $allowedCriminal, true)) {
        $errors[] = 'Please select a valid criminal record option.';
    }
    $allowedEnglish = ['Poor','Average','Good','Excellent'];
    if (!in_array($english_level, $allowedEnglish, true)) {
        $errors[] = 'Please select a valid English level.';
    }

    if (empty($errors)) {
        // توليد رقم متقدم جديد (defensive: check prepare and result)
        $maxId = 1000;
        if ($mysqli instanceof mysqli) {
            $stmt = $mysqli->prepare('SELECT MAX(applicant_id) as max_id FROM applicants');
            if ($stmt) {
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result) {
                    $rowMax = $result->fetch_assoc();
                    if (!empty($rowMax['max_id'])) {
                        $maxId = (int)$rowMax['max_id'];
                    }
                }
                $stmt->close();
            }
        }

        $newApplicantId = $maxId + 1;

        $stmt = ($mysqli instanceof mysqli) ? $mysqli->prepare('
            INSERT INTO applicants 
            (applicant_id, first_name, last_name, date_of_birth, personal_address, 
             education_level, experience_years, criminal_record, english_level) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ') : false;

        if ($stmt) {
            // ensure experience_years is int
            $experience_years = (int)$experience_years;
            $stmt->bind_param('isssssiss', $newApplicantId, $first_name, $last_name, 
                             $date_of_birth, $personal_address, $education_level, 
                             $experience_years, $criminal_record, $english_level);
            if ($stmt->execute()) {
                $successMessage = '✅ Application submitted successfully! Your applicant ID is: ' . $newApplicantId;
                // مسح الحقول بعد الإرسال الناجح
                $_POST = [];
            } else {
                $errors[] = 'Failed to submit application: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $errors[] = 'Database error: ' . ($mysqli instanceof mysqli ? $mysqli->error : 'no DB connection');
        }
    }
}

// Close connection only if valid mysqli instance
if ($mysqli instanceof mysqli) {
    $mysqli->close();
}
?>

<?php include DIR . '/includes/header.php'; ?>

<section class="card">
    <h2>📝 Job Application</h2>
    <p class="muted">Complete the form below to submit your application.</p>
<?php if ($successMessage): ?>
        <div class="alert success"><?php echo htmlspecialchars($successMessage); ?></div>
    <?php endif; ?>
    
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
        <div class="grid">
            <div class="col-6 form-row">
                <label for="first_name">👤 First Name</label>
                <input type="text" id="first_name" name="first_name" 
                       value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" 
                       required placeholder="Enter your first name" />
            </div>
            <div class="col-6 form-row">
                <label for="last_name">👤 Last Name</label>
                <input type="text" id="last_name" name="last_name" 
                       value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" 
                       required placeholder="Enter your last name" />
            </div>
            <div class="col-6 form-row">
                <label for="date_of_birth">🎂 Date of Birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth" 
                       value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>" 
                       required />
            </div>
            <div class="col-6 form-row">
                <label for="personal_address">🏠 Personal Address</label>
                <input type="text" id="personal_address" name="personal_address" 
                       value="<?php echo htmlspecialchars($_POST['personal_address'] ?? ''); ?>" 
                       required placeholder="Enter your complete address" />
            </div>
            <div class="col-6 form-row">
                <label for="education_level">🎓 Education Level</label>
                <select id="education_level" name="education_level" required>
                    <option value="">Select education level</option>
                    <option value="High School" <?php echo (($_POST['education_level'] ?? '') === 'High School') ? 'selected' : ''; ?>>High School</option>
                    <option value="Bachelor" <?php echo (($_POST['education_level'] ?? '') === 'Bachelor') ? 'selected' : ''; ?>>Bachelor's Degree</option>
                    <option value="Master" <?php echo (($_POST['education_level'] ?? '') === 'Master') ? 'selected' : ''; ?>>Master's Degree</option>
                    <option value="PhD" <?php echo (($_POST['education_level'] ?? '') === 'PhD') ? 'selected' : ''; ?>>PhD</option>
                </select>
            </div>
            <div class="col-6 form-row">
                <label for="experience_years">💼 Years of Experience</label>
                <input type="number" id="experience_years" name="experience_years" 
                       min="0" max="60" 
                       value="<?php echo htmlspecialchars($_POST['experience_years'] ?? ''); ?>" 
                       required placeholder="0-60 years" />
            </div>
            <div class="col-6 form-row">
                <label for="criminal_record">⚖️ Criminal Record</label>
                <div class="inline-group">
                    <label>
                        <input type="radio" name="criminal_record" value="No" 
                               <?php echo (($_POST['criminal_record'] ?? 'No') === 'No') ? 'checked' : ''; ?> /> 
                        No Criminal Record
                    </label>
                    <label>
                        <input type="radio" name="criminal_record" value="Yes"
<?php echo (($_POST['criminal_record'] ?? 'No') === 'Yes') ? 'checked' : ''; ?> /> 
                        Has Criminal Record
                    </label>
                </div>
            </div>
            <div class="col-6 form-row">
                <label for="english_level">🌐 English Proficiency</label>
                <select id="english_level" name="english_level" required>
                    <option value="">Select English level</option>
                    <option value="Poor" <?php echo (($_POST['english_level'] ?? '') === 'Poor') ? 'selected' : ''; ?>>Poor</option>
                    <option value="Average" <?php echo (($_POST['english_level'] ?? 'Average') === 'Average') ? 'selected' : ''; ?>>Average</option>
                    <option value="Good" <?php echo (($_POST['english_level'] ?? '') === 'Good') ? 'selected' : ''; ?>>Good</option>
                    <option value="Excellent" <?php echo (($_POST['english_level'] ?? '') === 'Excellent') ? 'selected' : ''; ?>>Excellent</option>
                </select>
            </div>
            <div class="col-12 form-row">
        <button type="submit" class="btn">✅ Submit Application</button>

        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="view_applicants.php" class="btn btn-secondary">← Back to List</a>
        <?php endif; ?>
    </div>
        </div>
    </form>
</section>

<?php include DIR . '/includes/footer.php'; ?>