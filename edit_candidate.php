<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/db.php';

$mysqli = get_db_connection();
$errors = [];
$successMessage = '';

// Get applicant ID from URL
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: view_applicants.php');
    exit;
}

// Load existing applicant data
$applicant = null;
$stmt = $mysqli->prepare('SELECT id, applicant_id, first_name, last_name, date_of_birth, personal_address, education_level, experience_years, criminal_record, english_level FROM applicants WHERE id = ?');
if ($stmt) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        header('Location: view_applicants.php');
        exit;
    }
    
    $applicant = $result->fetch_assoc();
    $stmt->close();
} else {
    $errors[] = 'Failed to load applicant data: ' . $mysqli->error;
}

function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

// Handle form submission for UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if it's a delete request
    if (isset($_POST['delete_applicant'])) {
        try {
            $stmt = $mysqli->prepare('DELETE FROM applicants WHERE id = ?');
            if (!$stmt) {
                throw new Exception('Failed to prepare delete statement: ' . $mysqli->error);
            }
            
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                $stmt->close();
                $mysqli->close();
                $_SESSION['success_message'] = 'Applicant deleted successfully!';
                header('Location: view_applicants.php');
                exit;
            } else {
                throw new Exception('Failed to delete applicant: ' . $stmt->error);
            }
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    } 
    // Handle update request
    else if ($applicant) {
        $first_name = sanitize($_POST['first_name'] ?? '');
        $last_name = sanitize($_POST['last_name'] ?? '');
        $date_of_birth = sanitize($_POST['date_of_birth'] ?? '');
        $personal_address = sanitize($_POST['personal_address'] ?? '');
        $education_level = sanitize($_POST['education_level'] ?? '');
        $experience_years_raw = $_POST['experience_years'] ?? '';
        $criminal_record = sanitize($_POST['criminal_record'] ?? 'No');
        $english_level = sanitize($_POST['english_level'] ?? 'Average');

        // Validation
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
                $experience_years = (int)$experience_years_raw;
                
                $stmt = $mysqli->prepare('UPDATE applicants SET first_name = ?, last_name = ?, date_of_birth = ?, personal_address = ?, education_level = ?, experience_years = ?, criminal_record = ?, english_level = ? WHERE id = ?');
                
                if ($stmt) {
                    $stmt->bind_param('sssssissi', $first_name, $last_name, $date_of_birth, $personal_address, $education_level, $experience_years, $criminal_record, $english_level, $id);
                    
                    if ($stmt->execute()) {
                        $successMessage = 'Applicant updated successfully!';
                        // Reload the updated data
                        $stmt_select = $mysqli->prepare('SELECT applicant_id, first_name, last_name, date_of_birth, personal_address, education_level, experience_years, criminal_record, english_level FROM applicants WHERE id = ?');
                        $stmt_select->bind_param('i', $id);
                        $stmt_select->execute();
                        $result_select = $stmt_select->get_result();
                        $applicant = $result_select->fetch_assoc();
                        $stmt_select->close();
                    } else {
                        $errors[] = 'Failed to update applicant: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $errors[] = 'Database error: Could not prepare update statement.';
                }
            } catch (Exception $e) {
                $errors[] = 'An error occurred while updating the applicant. Please try again.';
            }
        }
    }
}

$mysqli->close();
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="main-container">
    <div class="card">
        <div class="card-header">
            <h1 class="card-title"><i class="fas fa-user-edit"></i> Edit Candidate</h1>
            <p class="card-subtitle">
                Update information for: 
                <strong><?php echo htmlspecialchars($applicant['first_name'] . ' ' . $applicant['last_name']); ?></strong>
                (ID: <?php echo htmlspecialchars($applicant['applicant_id']); ?>)
            </p>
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

        <?php if ($applicant): ?>
            <form method="post" action="" class="grid grid-2">
                <div class="form-group">
                    <label for="first_name" class="form-label">
                        <i class="fas fa-user"></i> First Name
                    </label>
                    <input type="text" id="first_name" name="first_name" 
                           class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['first_name'] ?? $applicant['first_name']); ?>" 
                           required 
                           maxlength="50">
                </div>

                <div class="form-group">
                    <label for="last_name" class="form-label">
                        <i class="fas fa-user"></i> Last Name
                    </label>
                    <input type="text" id="last_name" name="last_name" 
                           class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['last_name'] ?? $applicant['last_name']); ?>" 
                           required 
                           maxlength="50">
                </div>

                <div class="form-group">
                    <label for="date_of_birth" class="form-label">
                        <i class="fas fa-calendar"></i> Date of Birth
                    </label>
                    <input type="text" id="date_of_birth" name="date_of_birth" 
                           class="form-control" 
                           placeholder="YYYY-MM-DD"
                           value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? $applicant['date_of_birth']); ?>" 
                           required
                           pattern="\d{4}-\d{2}-\d{2}">
                </div>

                <div class="form-group">
                    <label for="personal_address" class="form-label">
                        <i class="fas fa-home"></i> Personal Address
                    </label>
                    <input type="text" id="personal_address" name="personal_address" 
                           class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['personal_address'] ?? $applicant['personal_address']); ?>" 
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
                        $selEdu = $_POST['education_level'] ?? $applicant['education_level'];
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
                           value="<?php echo htmlspecialchars((string)($_POST['experience_years'] ?? $applicant['experience_years'])); ?>" 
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
                                <?php echo (($_POST['criminal_record'] ?? $applicant['criminal_record']) === 'No') ? 'checked' : ''; ?>>
                            <span>No Criminal Record</span>
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="criminal_record" value="Yes" 
                                <?php echo (($_POST['criminal_record'] ?? $applicant['criminal_record']) === 'Yes') ? 'checked' : ''; ?>>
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
                        $selEng = $_POST['english_level'] ?? $applicant['english_level'];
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
                    <div class="btn-group" style="justify-content: space-between;">
                        <div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Candidate
                            </button>
                            <a href="view_applicants.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to List
                            </a>
                            <button type="reset" class="btn" style="background: var(--gray-300);">
                                <i class="fas fa-undo"></i> Reset Changes
                            </button>
                        </div>
                        <div>
                            <button type="submit" name="delete_applicant" class="btn btn-danger" onclick="return confirmDelete()">
                                <i class="fas fa-trash"></i> Delete Applicant
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> Applicant not found.
            </div>
            <div class="btn-group">
                <a href="view_applicants.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Back to Applicants List
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Form validation and confirmation for update
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            // Only check for changes if it's not a delete request
            if (!e.submitter?.name === 'delete_applicant') {
                const hasChanges = checkFormChanges();
                if (hasChanges) {
                    const confirmed = confirm('Are you sure you want to update this candidate?');
                    if (!confirmed) {
                        e.preventDefault();
                    }
                } else {
                    alert('No changes detected.');
                    e.preventDefault();
                }
            }
        });
    }
});

function confirmDelete() {
    const applicantName = '<?php echo htmlspecialchars(addslashes($applicant['first_name'] . ' ' . $applicant['last_name'])); ?>';
    return confirm(`Are you sure you want to delete "${applicantName}"? This action cannot be undone.`);
}

function checkFormChanges() {
    const originalValues = {
        first_name: '<?php echo htmlspecialchars($applicant['first_name']); ?>',
        last_name: '<?php echo htmlspecialchars($applicant['last_name']); ?>',
        date_of_birth: '<?php echo htmlspecialchars($applicant['date_of_birth']); ?>',
        personal_address: '<?php echo htmlspecialchars($applicant['personal_address']); ?>',
        education_level: '<?php echo htmlspecialchars($applicant['education_level']); ?>',
        experience_years: '<?php echo htmlspecialchars((string)$applicant['experience_years']); ?>',
        criminal_record: '<?php echo htmlspecialchars($applicant['criminal_record']); ?>',
        english_level: '<?php echo htmlspecialchars($applicant['english_level']); ?>'
    };

    const currentValues = {
        first_name: document.getElementById('first_name').value,
        last_name: document.getElementById('last_name').value,
        date_of_birth: document.getElementById('date_of_birth').value,
        personal_address: document.getElementById('personal_address').value,
        education_level: document.getElementById('education_level').value,
        experience_years: document.getElementById('experience_years').value,
        criminal_record: document.querySelector('input[name="criminal_record"]:checked')?.value || '',
        english_level: document.getElementById('english_level').value
    };

    for (const key in originalValues) {
        if (originalValues[key] !== currentValues[key]) {
            return true;
        }
    }
    return false;
}
</script>

<style>
.btn-group {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.btn-group > div {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

@media (max-width: 768px) {
    .btn-group {
        flex-direction: column;
    }
    
    .btn-group > div {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>