<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'applicant') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/db.php';

$mysqli = get_db_connection();

$errors = [];
$successMessage = '';

$userId = $_SESSION['user_id'];

// Load existing data
$stmt = $mysqli->prepare('SELECT applicant_id, first_name, last_name, date_of_birth, personal_address, education_level, experience_years, criminal_record, english_level FROM applicants WHERE id = ?');
if (!$stmt) {
    $errors[] = 'Failed to prepare select statement: ' . $mysqli->error;
} else {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        header('Location: login.php');
        exit;
    }
    $row = $result->fetch_assoc();
    $stmt->close();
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
    if ($first_name === '' || !preg_match('/^[A-Za-z\s\-\']{2,}$/', $first_name)) {
        $errors[] = 'Please provide a valid first name.';
    }
    if ($last_name === '' || !preg_match('/^[A-Za-z\s\-\']{2,}$/', $last_name)) {
        $errors[] = 'Please provide a valid last name.';
    }
    if ($date_of_birth === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_of_birth)) {
        $errors[] = 'Please provide a valid date of birth (YYYY-MM-DD).';
    }
    if ($personal_address === '' || strlen($personal_address) < 5) {
        $errors[] = 'Please provide a valid personal address (min 5 characters).';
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

    if (!$errors) {
        $stmt = $mysqli->prepare('UPDATE applicants SET first_name = ?, last_name = ?, date_of_birth = ?, personal_address = ?, education_level = ?, experience_years = ?, criminal_record = ?, english_level = ? WHERE id = ?');
        if (!$stmt) {
            $errors[] = 'Failed to prepare update statement: ' . $mysqli->error;
        } else {
            $stmt->bind_param('sssssissii', $first_name, $last_name, $date_of_birth, $personal_address, $education_level, $experience_years, $criminal_record, $english_level, $userId);
            if ($stmt->execute()) {
                $successMessage = 'Profile updated successfully!';
                // Reload data
                $stmt_select = $mysqli->prepare('SELECT applicant_id, first_name, last_name, date_of_birth, personal_address, education_level, experience_years, criminal_record, english_level FROM applicants WHERE id = ?');
                $stmt_select->bind_param('i', $userId);
                $stmt_select->execute();
                $result_select = $stmt_select->get_result();
                $row = $result_select->fetch_assoc();
                $stmt_select->close();
            } else {
                $errors[] = 'Failed to update data: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

$mysqli->close();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<section class="card">
    <h2>My Profile</h2>
    <p class="muted">Update your profile information.</p>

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
                <label for="first_name">First name</label>
                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ($row['first_name'] ?? '')); ?>" required />
            </div>
            <div class="col-6 form-row">
                <label for="last_name">Last name</label>
                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ($row['last_name'] ?? '')); ?>" required />
            </div>
            <div class="col-6 form-row">
                <label for="date_of_birth">Date of birth</label>
                <input type="text" id="date_of_birth" name="date_of_birth" placeholder="YYYY-MM-DD" value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ($row['date_of_birth'] ?? '')); ?>" required />
            </div>
            <div class="col-6 form-row">
                <label for="personal_address">Personal address</label>
                <input type="text" id="personal_address" name="personal_address" value="<?php echo htmlspecialchars($_POST['personal_address'] ?? ($row['personal_address'] ?? '')); ?>" required />
            </div>
            <div class="col-6 form-row">
                <label for="education_level">Educational level</label>
                <select id="education_level" name="education_level" required>
                    <?php
                    $eduOptions = ['High School','Bachelor','Master','PhD'];
                    $selEdu = $_POST['education_level'] ?? $row['education_level'];
                    foreach ($eduOptions as $opt) {
                        $selected = ($selEdu === $opt) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($opt) . "\" $selected>" . htmlspecialchars($opt) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-6 form-row">
                <label for="experience_years">Years of experience</label>
                <input type="number" id="experience_years" name="experience_years" min="0" max="60" value="<?php echo htmlspecialchars($_POST['experience_years'] ?? ($row['experience_years'] ?? '')); ?>" required />
            </div>
            <div class="col-6 form-row">
                <label for="criminal_record">Criminal record</label>
                <div class="inline-group">
                    <label><input type="radio" name="criminal_record" value="No" <?php echo (($_POST['criminal_record'] ?? $row['criminal_record']) === 'No') ? 'checked' : ''; ?> /> No</label>
                    <label><input type="radio" name="criminal_record" value="Yes" <?php echo (($_POST['criminal_record'] ?? $row['criminal_record']) === 'Yes') ? 'checked' : ''; ?> /> Yes</label>
                </div>
            </div>
            <div class="col-6 form-row">
                <label for="english_level">English proficiency</label>
                <select id="english_level" name="english_level" required>
                    <?php
                    $engOptions = ['Poor','Average','Good','Excellent'];
                    $selEng = $_POST['english_level'] ?? $row['english_level'];
                    foreach ($engOptions as $opt) {
                        $selected = ($selEng === $opt) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($opt) . "\" $selected>" . htmlspecialchars($opt) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-12 form-row">
                <button type="submit" class="btn" onclick="return confirm('Are you sure you want to update your profile?');">Update Profile</button>
            </div>
        </div>
    </form>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
