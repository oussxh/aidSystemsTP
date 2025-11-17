<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/db.php';

$mysqli = get_db_connection();
$errors = [];
$successMessage = '';

function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function generateApplicantId(mysqli $mysqli): string {
    $prefix = 'APP';
    $year = date('Y');
    
    // Get the latest applicant ID for this year
    $stmt = $mysqli->prepare('SELECT applicant_id FROM applicants WHERE applicant_id LIKE ? ORDER BY id DESC LIMIT 1');
    $pattern = $prefix . $year . '%';
    $stmt->bind_param('s', $pattern);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $lastId = $result->fetch_assoc()['applicant_id'];
        $lastNumber = (int)substr($lastId, -4);
        $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $newNumber = '0001';
    }
    
    return $prefix . $year . $newNumber;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $date_of_birth = sanitize($_POST['date_of_birth'] ?? '');
    $personal_address = sanitize($_POST['personal_address'] ?? '');
    $education_level = sanitize($_POST['education_level'] ?? '');
    $experience_years_raw = $_POST['experience_years'] ?? '';
    $criminal_record = sanitize($_POST['criminal_record'] ?? 'No');
    $english_level = sanitize($_POST['english_level'] ?? 'Average');

    // Enhanced validation
    if (empty($first_name) || !preg_match('/^[A-Za-z\s\-\']{2,50}$/', $first_name)) {
        $errors[] = 'Please provide a valid first name (2-50 characters, letters only).';
    }
    
    if (empty($last_name) || !preg_match('/^[A-Za-z\s\-\']{2,50}$/', $last_name)) {
        $errors[] = 'Please provide a valid last name (2-50 characters, letters only).';
    }
    
    if (empty($date_of_birth) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_of_birth)) {
        $errors[] = 'Please provide a valid date of birth in YYYY-MM-DD format.';
    } else {
        $dob = DateTime::createFromFormat('Y-m-d', $date_of_birth);
        $today = new DateTime();
        $age = $today->diff($dob)->y;
        
        if ($age < 18 || $age > 100) {
            $errors[] = 'Applicant must be between 18 and 100 years old.';
        }
    }
    
    if (empty($personal_address) || strlen($personal_address) < 10) {
        $errors[] = 'Please provide a valid personal address (minimum 10 characters).';
    }
    
    $allowedEducation = ['High School', 'Bachelor', 'Master', 'PhD'];
    if (!in_array($education_level, $allowedEducation, true)) {
        $errors[] = 'Please select a valid education level.';
    }
    
    if (!is_numeric($experience_years_raw) || $experience_years_raw === '') {
        $errors[] = 'Please provide years of experience as a number.';
    } else {
        $experience_years = (int)$experience_years_raw;
        if ($experience_years < 0 || $experience_years > 60) {
            $errors[] = 'Experience years must be between 0 and 60.';
        }
    }
    
    $allowedCriminal = ['Yes', 'No'];
    if (!in_array($criminal_record, $allowedCriminal, true)) {
        $errors[] = 'Please select a valid criminal record option.';
    }
    
    $allowedEnglish = ['Poor', 'Average', 'Good', 'Excellent'];
    if (!in_array($english_level, $allowedEnglish, true)) {
        $errors[] = 'Please select a valid English proficiency level.';
    }

    if (empty($errors)) {
        try {
            $applicant_id = generateApplicantId($mysqli);
            $experience_years = (int)$experience_years_raw;
            
            $stmt = $mysqli->prepare('INSERT INTO applicants (applicant_id, first_name, last_name, date_of_birth, personal_address, education_level, experience_years, criminal_record, english_level) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            
            if ($stmt) {
                $stmt->bind_param('ssssssiss', $applicant_id, $first_name, $last_name, $date_of_birth, $personal_address, $education_level, $experience_years, $criminal_record, $english_level);
                
                if ($stmt->execute()) {
                    $successMessage = "Candidate added successfully! Applicant ID: {$applicant_id}";
                    // Clear form
                    $_POST = [];
                } else {
                    $errors[] = 'Failed to add candidate: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $errors[] = 'Database error: Could not prepare statement.';
            }
        } catch (Exception $e) {
            $errors[] = 'An error occurred while adding the candidate. Please try again.';
        }
    }
}

$mysqli->close();
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="main-container">
    <div class="card">
        <div class="card-header">
            <h1 class="card-title"><i class="fas fa-user-plus"></i> Add New Candidate</h1>
            <p class="card-subtitle">Fill in the candidate's information below</p>
        </div>

        <?php if ($successMessage): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successMessage); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Please fix the following errors:</strong>
                <ul style="margin-top: 0.5rem; margin-left: 1.5rem;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="" class="grid grid-2">
            <div class="form-group">
                <label for="first_name" class="form-label">
                    <i class="fas fa-user"></i> First Name
                </label>
                <input type="text" id="first_name" name="first_name" 
                       class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" 
                       required 
                       maxlength="50"
                       oninput="validateField(this, /^[A-Za-z\s\-\']{2,50}$/, 'Please enter a valid first name (2-50 characters)')">
            </div>

            <div class="form-group">
                <label for="last_name" class="form-label">
                    <i class="fas fa-user"></i> Last Name
                </label>
                <input type="text" id="last_name" name="last_name" 
                       class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" 
                       required 
                       maxlength="50"
                       oninput="validateField(this, /^[A-Za-z\s\-\']{2,50}$/, 'Please enter a valid last name (2-50 characters)')">
            </div>

            <div class="form-group">
                <label for="date_of_birth" class="form-label">
                    <i class="fas fa-calendar"></i> Date of Birth
                </label>
                <input type="text" id="date_of_birth" name="date_of_birth" 
                       class="form-control" 
                       placeholder="YYYY-MM-DD"
                       value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>" 
                       required
                       pattern="\d{4}-\d{2}-\d{2}">
            </div>

            <div class="form-group">
                <label for="personal_address" class="form-label">
                    <i class="fas fa-home"></i> Personal Address
                </label>
                <input type="text" id="personal_address" name="personal_address" 
                       class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['personal_address'] ?? ''); ?>" 
                       required 
                       minlength="10"
                       maxlength="255">
            </div>

            <div class="form-group">
                <label for="education_level" class="form-label">
                    <i class="fas fa-graduation-cap"></i> Education Level
                </label>
                <select id="education_level" name="education_level" class="form-control form-select" required>
                    <option value="">Select Education Level</option>
                    <?php
                    $eduOptions = ['High School' => 'High School', 'Bachelor' => 'Bachelor\'s Degree', 'Master' => 'Master\'s Degree', 'PhD' => 'PhD'];
                    $selEdu = $_POST['education_level'] ?? '';
                    foreach ($eduOptions as $value => $label):
                    ?>
                        <option value="<?php echo htmlspecialchars($value); ?>" 
                            <?php echo ($selEdu === $value) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="experience_years" class="form-label">
                    <i class="fas fa-briefcase"></i> Years of Experience
                </label>
                <input type="number" id="experience_years" name="experience_years" 
                       class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['experience_years'] ?? ''); ?>" 
                       required 
                       min="0" 
                       max="60"
                       step="1">
            </div>

            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-gavel"></i> Criminal Record
                </label>
                <div class="radio-group">
                    <label class="radio-label">
                        <input type="radio" name="criminal_record" value="No" 
                            <?php echo (($_POST['criminal_record'] ?? 'No') === 'No') ? 'checked' : ''; ?>>
                        <span>No Criminal Record</span>
                    </label>
                    <label class="radio-label">
                        <input type="radio" name="criminal_record" value="Yes" 
                            <?php echo (($_POST['criminal_record'] ?? 'No') === 'Yes') ? 'checked' : ''; ?>>
                        <span>Has Criminal Record</span>
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label for="english_level" class="form-label">
                    <i class="fas fa-language"></i> English Proficiency
                </label>
                <select id="english_level" name="english_level" class="form-control form-select" required>
                    <?php
                    $engOptions = ['Poor' => 'Poor', 'Average' => 'Average', 'Good' => 'Good', 'Excellent' => 'Excellent'];
                    $selEng = $_POST['english_level'] ?? 'Average';
                    foreach ($engOptions as $value => $label):
                    ?>
                        <option value="<?php echo htmlspecialchars($value); ?>" 
                            <?php echo ($selEng === $value) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="grid-column: 1 / -1;">
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Candidate
                    </button>
                    <a href="view_applicants.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                    <button type="reset" class="btn" style="background: var(--gray-300);">
                        <i class="fas fa-undo"></i> Reset Form
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>