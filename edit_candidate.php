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

$mysqli = get_db_connection();
$errors = [];
$successMessage = '';

if (!($mysqli instanceof mysqli)) {
    die('Database connection error. Please check configuration.');
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: view_applicants.php');
    exit;
}

// Load applicant data
$stmt = $mysqli->prepare('SELECT id, applicant_id, first_name, last_name, date_of_birth, personal_address, education_level, experience_years, criminal_record, english_level FROM applicants WHERE id = ?');
if ($stmt) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        header('Location: view_applicants.php');
        exit;
    }
    $row = $result->fetch_assoc();
    $stmt->close();
} else {
    $errors[] = 'Failed to load applicant data: ' . $mysqli->error;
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

    // Validation
    if ($first_name === '' || !preg_match('/^[A-Za-z\s\-]{2,}$/', $first_name)) {
        $errors[] = 'Please provide a valid first name.';
    }
    if ($last_name === '' || !preg_match('/^[A-Za-z\s\-]{2,}$/', $last_name)) {
        $errors[] = 'Please provide a valid last name.';
    }
    if ($date_of_birth === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_of_birth)) {
        $errors[] = 'Please provide a valid date of birth (YYYY-MM-DD).';
    }
    if ($personal_address === '' || strlen($personal_address) < 5) {
        $errors[] = 'Please provide a valid personal address.';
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
        $stmt = $mysqli->prepare('UPDATE applicants SET first_name = ?, last_name = ?, date_of_birth = ?, personal_address = ?, education_level = ?, experience_years = ?, criminal_record = ?, english_level = ? WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('sssssissi', $first_name, $last_name, $date_of_birth, $personal_address, $education_level, $experience_years, $criminal_record, $english_level, $id);
            if ($stmt->execute()) {
                $successMessage = '✅ Candidate updated successfully!';

                // Reload updated data
                $stmt_select = $mysqli->prepare('SELECT applicant_id, first_name, last_name, date_of_birth, personal_address, education_level, experience_years, criminal_record, english_level FROM applicants WHERE id = ?');
                if ($stmt_select) {
                    $stmt_select->bind_param('i', $id);
                    $stmt_select->execute();
                    $result_select = $stmt_select->get_result();
                    $row = $result_select->fetch_assoc();
                    $stmt_select->close();
                } else {
                    $errors[] = 'Failed to reload updated data: ' . $mysqli->error;
                }
            } else {
                $errors[] = 'Failed to update data: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $errors[] = 'Database error: ' . $mysqli->error;
        }
    }
}

$mysqli->close();
?>

<?php include DIR . '/includes/header.php'; ?>

<section class="card">
    <h2>✏️ Edit Candidate</h2>
    <p class="muted">Edit candidate information for Applicant ID: <strong><?php echo htmlspecialchars((string)($row['applicant_id'])); ?></strong></p>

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
            <!-- First Name -->
            <div class="col-6 form-row">
                <label for="first_name">👤 First Name</label>
                <input type="text" id="first_name" name="first_name"
                       value="<?php echo htmlspecialchars($_POST['first_name'] ?? $row['first_name']); ?>"
                       required placeholder="Enter first name" />
            </div>

            <!-- Last Name -->
            <div class="col-6 form-row">
                <label for="last_name">👤 Last Name</label>
                <input type="text" id="last_name" name="last_name"
                       value="<?php echo htmlspecialchars($_POST['last_name'] ?? $row['last_name']); ?>"
                       required placeholder="Enter last name" />
            </div>

            <!-- Date of Birth -->
            <div class="col-6 form-row">
                <label for="date_of_birth">🎂 Date of Birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth"
                       value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? $row['date_of_birth']); ?>"
                       required />
            </div>

            <!-- Personal Address -->
            <div class="col-6 form-row">
                <label for="personal_address">🏠 Personal Address</label>
                <input type="text" id="personal_address" name="personal_address"
                       value="<?php echo htmlspecialchars($_POST['personal_address'] ?? $row['personal_address']); ?>"
                       required placeholder="Enter complete address" />
            </div>

            <!-- Education Level -->
            <div class="col-6 form-row">
                <label for="education_level">🎓 Education Level</label>
                <select id="education_level" name="education_level" required>
                    <option value="">Select education level</option>
                    <?php
                    $eduOptions = [
                        'High School' => 'High School',
                        'Bachelor' => 'Bachelor\'s Degree',
                        'Master' => 'Master\'s Degree',
                        'PhD' => 'PhD'
                    ];
                    $selEdu = $_POST['education_level'] ?? $row['education_level'];

                    foreach ($eduOptions as $value => $label) {
                        $selected = ($selEdu === $value) ? 'selected' : '';
                        printf(
                            '<option value="%s" %s>%s</option>',
                            htmlspecialchars($value, ENT_QUOTES),
                            $selected,
                            htmlspecialchars($label, ENT_QUOTES)
                        );
                    }
                    ?>
                </select>
            </div>

            <div class="col-6 form-row">
                <label for="experience_years">💼 Years of Experience</label>
                <input type="number" id="experience_years" name="experience_years"
                       min="0" max="60"
                       value="<?php echo htmlspecialchars($_POST['experience_years'] ?? $row['experience_years']); ?>"
                       required placeholder="0-60 years" />
            </div>

            <div class="col-6 form-row">
                <label>⚖️ Criminal Record</label>
                <div class="inline-group">
                    <?php
                    $selectedCriminal = $_POST['criminal_record'] ?? $row['criminal_record'];
                    ?>
                    <label>
                        <input type="radio" name="criminal_record" value="No" <?= ($selectedCriminal === 'No' ? 'checked' : '') ?>>
                        No Criminal Record
                    </label>
                    <label>
                        <input type="radio" name="criminal_record" value="Yes" <?= ($selectedCriminal === 'Yes' ? 'checked' : '') ?>>
                        Has Criminal Record
                    </label>
                </div>
            </div>

            <!-- English Level -->
            <div class="col-6 form-row">
                <label for="english_level">🌐 English Proficiency</label>
                <select id="english_level" name="english_level" required>
                    <option value="">Select English level</option>
                    <?php
                    $engOptions = ['Poor','Average','Good','Excellent'];
                    $selEng = $_POST['english_level'] ?? $row['english_level'];

                    foreach ($engOptions as $level) {
                        $selected = ($selEng === $level) ? 'selected' : '';
                        printf(
                            '<option value="%s" %s>%s</option>',
                            htmlspecialchars($level, ENT_QUOTES),
                            $selected,
                            htmlspecialchars($level, ENT_QUOTES)
                        );
                    }
                    ?>
                </select>
            </div>
        </div>

        <!-- Submit Buttons -->
        <div class="form-row" style="text-align: center; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #ecf0f1;">
            <button type="submit" class="btn" style="padding: 0.75rem 2rem; font-size: 1.1rem; background: linear-gradient(135deg, #27ae60, #2ecc71);">💾 Save Changes</button>
            <a href="view_applicants.php" class="btn btn-secondary">← Back to Applicants</a>
        </div>
    </form>
</section>

<?php include DIR . '/includes/footer.php'; ?>