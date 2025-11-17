<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/db.php';

$mysqli = get_db_connection();
$errors = [];
$successMessage = '';
$applicantData = null;
$submittedApplicantId = '';

// Check for stored success message from session
if (isset($_SESSION['success_message'])) {
    $successMessage = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['submitted_applicant_id'])) {
    $submittedApplicantId = $_SESSION['submitted_applicant_id'];
    unset($_SESSION['submitted_applicant_id']);
}

// Handle application lookup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lookup_applicant'])) {
    $applicant_id = trim($_POST['applicant_id'] ?? '');
    
    if (empty($applicant_id)) {
        $errors[] = 'Please enter your Applicant ID.';
    } else {
        $stmt = $mysqli->prepare('SELECT * FROM applicants WHERE applicant_id = ?');
        $stmt->bind_param('s', $applicant_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $applicantData = $result->fetch_assoc();
            $successMessage = 'Application found!';
        } else {
            $errors[] = 'No application found with this ID. Please check your Applicant ID.';
        }
        $stmt->close();
    }
}

// Handle new application submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_application'])) {
    function sanitize(string $value): string {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }

    function generateApplicantId(mysqli $mysqli): string {
        $prefix = 'APP';
        $year = date('Y');
        
        $stmt = $mysqli->prepare('SELECT applicant_id FROM applicants WHERE applicant_id LIKE ? ORDER BY id DESC LIMIT 1');
        $pattern = $prefix . $year . '%';
        $stmt->bind_param('s', $pattern);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $lastId = $result->fetch_assoc()['applicant_id'];
            $lastNumber = (int)substr($lastId, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        // Convert to string and pad with zeros
        $newNumberStr = str_pad((string)$newNumber, 4, '0', STR_PAD_LEFT);
        return $prefix . $year . $newNumberStr;
    }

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
                $stmt->bind_param('ssssssiss', $applicant_id, $prevent_refresh_first_name, $prevent_refresh_last_name, $prevent_refresh_date_of_birth, $prevent_refresh_personal_address, $prevent_refresh_education_level, $prevent_refresh_experience_years, $prevent_refresh_criminal_record, $prevent_refresh_english_level);
                
                // Use the sanitized variables
                $prevent_refresh_first_name = $first_name;
                $prevent_refresh_last_name = $last_name;
                $prevent_refresh_date_of_birth = $date_of_birth;
                $prevent_refresh_personal_address = $personal_address;
                $prevent_refresh_education_level = $education_level;
                $prevent_refresh_experience_years = $experience_years;
                $prevent_refresh_criminal_record = $criminal_record;
                $prevent_refresh_english_level = $english_level;
                
                if ($stmt->execute()) {
                    // Store success message and applicant ID in session to persist across redirect
                    $_SESSION['success_message'] = "Application submitted successfully! Your Applicant ID: <strong>{$applicant_id}</strong> - Please save this ID to check your application status later.";
                    $_SESSION['submitted_applicant_id'] = $applicant_id;
                    
                    // Redirect to prevent form resubmission on refresh
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
                } else {
                    $errors[] = 'Failed to submit application: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $errors[] = 'Database error: Could not prepare statement.';
            }
        } catch (Exception $e) {
            $errors[] = 'An error occurred while submitting your application. Please try again.';
        }
    }
}

$mysqli->close();
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="main-container">
    <!-- Hero Section -->
    <section class="card hero-section">
        <div class="hero-content">
            <h1>Welcome to Our Recruitment Portal</h1>
            <p class="hero-subtitle">Join our team and build your career with us</p>
            <!--
            <div class="hero-stats">
                <div class="stat-item">
                    <div class="stat-number">500+</div>
                    <div class="stat-label">Successful Hires</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">98%</div>
                    <div class="stat-label">Satisfaction Rate</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">24h</div>
                    <div class="stat-label">Average Response Time</div>
                </div>
            </div>
            -->
        </div>
    </section>

    <!-- Success Message Banner (Fixed at top) -->
    <?php if ($successMessage && !$applicantData): ?>
        <div class="alert alert-success success-banner">
            <div class="success-content">
                <i class="fas fa-check-circle"></i> 
                <div class="message"><?php echo $successMessage; ?></div>
                <?php if ($submittedApplicantId): ?>
                    <div class="applicant-id-highlight">
                        <strong>Your Applicant ID: <?php echo htmlspecialchars($submittedApplicantId); ?></strong>
                        <button class="copy-btn" onclick="copyToClipboard('<?php echo htmlspecialchars($submittedApplicantId); ?>')">
                            <i class="fas fa-copy"></i> Copy
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            <button class="close-btn" onclick="closeBanner()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    <?php endif; ?>

    <!-- Application Lookup Section -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-search"></i> Check Your Application Status</h2>
            <p class="card-subtitle">Already applied? Enter your Applicant ID to view your application details</p>
        </div>

        <?php if ($successMessage && $applicantData): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $successMessage; ?>
            </div>
            
            <div class="application-details">
                <h3>Your Application Details</h3>
                <div class="details-grid">
                    <div class="detail-item">
                        <label>Applicant ID:</label>
                        <span><?php echo htmlspecialchars($applicantData['applicant_id']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Name:</label>
                        <span><?php echo htmlspecialchars($applicantData['first_name'] . ' ' . $applicantData['last_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Date of Birth:</label>
                        <span><?php echo htmlspecialchars($applicantData['date_of_birth']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Education Level:</label>
                        <span><?php echo htmlspecialchars($applicantData['education_level']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Experience:</label>
                        <span><?php echo htmlspecialchars((string)$applicantData['experience_years']); ?> years</span>
                    </div>
                    <div class="detail-item">
                        <label>English Level:</label>
                        <span><?php echo htmlspecialchars($applicantData['english_level']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Application Date:</label>
                        <span><?php echo htmlspecialchars($applicantData['created_at']); ?></span>
                    </div>
                </div>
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

        <form method="post" action="" class="lookup-form">
            <input type="hidden" name="lookup_applicant" value="1">
            <div class="form-group">
                <label for="applicant_id" class="form-label">
                    <i class="fas fa-id-card"></i> Applicant ID
                </label>
                <input type="text" id="applicant_id" name="applicant_id" 
                       class="form-control" 
                       placeholder="Enter your Applicant ID (e.g., APP20240001)"
                       value="<?php echo htmlspecialchars($_POST['applicant_id'] ?? $submittedApplicantId); ?>" 
                       required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Check Application
                </button>
            </div>
        </form>
    </section>

    <!-- New Application Section -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-user-plus"></i> New Application</h2>
            <p class="card-subtitle">Fill out the form below to submit your application</p>
        </div>

        <form method="post" action="" class="grid grid-2">
            <input type="hidden" name="submit_application" value="1">
            
            <div class="form-group">
                <label for="first_name" class="form-label">
                    <i class="fas fa-user"></i> First Name
                </label>
                <input type="text" id="first_name" name="first_name" 
                       class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" 
                       required 
                       maxlength="50">
            </div>

            <div class="form-group">
                <label for="last_name" class="form-label">
                    <i class="fas fa-user"></i> Last Name
                </label>
                <input type="text" id="last_name" name="last_name" 
                       class="form-control" 
                       value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" 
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
                        <i class="fas fa-paper-plane"></i> Submit Application
                    </button>
                    <button type="reset" class="btn" style="background: var(--gray-300);">
                        <i class="fas fa-undo"></i> Reset Form
                    </button>
                </div>
            </div>
        </form>
    </section>

    <!-- Features Section -->
    <section class="card">
        <h2>Why Apply With Us?</h2>
        <div class="features-grid">
            <div class="feature-item">
                <i class="fas fa-bolt"></i>
                <h3>Quick Process</h3>
                <p>Our application process is streamlined and efficient, with fast response times.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-shield-alt"></i>
                <h3>Secure & Private</h3>
                <p>Your personal information is protected with enterprise-level security.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-headset"></i>
                <h3>24/7 Support</h3>
                <p>Our support team is available around the clock to assist you.</p>
            </div>
            <div class="feature-item">
                <i class="fas fa-chart-line"></i>
                <h3>Career Growth</h3>
                <p>Opportunities for professional development and career advancement.</p>
            </div>
        </div>
    </section>
</div>

<style>
.hero-section {
    background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
    color: white;
    text-align: center;
    padding: 3rem 2rem;
}

.hero-section h1 {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    color: white;
}

.hero-subtitle {
    font-size: 1.2rem;
    margin-bottom: 2rem;
    opacity: 0.9;
}

.hero-stats {
    display: flex;
    justify-content: center;
    gap: 3rem;
    margin-top: 2rem;
}

.stat-item {
    text-align: center;
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
}

.stat-label {
    font-size: 0.9rem;
    opacity: 0.8;
}

.lookup-form {
    max-width: 500px;
    margin: 0 auto;
}

.application-details {
    background: var(--gray-100);
    padding: 1.5rem;
    border-radius: var(--border-radius);
    margin-bottom: 1.5rem;
}

.application-details h3 {
    margin-bottom: 1rem;
    color: var(--primary);
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    padding: 0.5rem 0;
    border-bottom: 1px solid var(--gray-300);
}

.detail-item label {
    font-weight: 600;
    color: var(--gray-700);
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    margin-top: 2rem;
}

.feature-item {
    text-align: center;
    padding: 1.5rem;
}

.feature-item i {
    font-size: 2.5rem;
    color: var(--primary);
    margin-bottom: 1rem;
}

.feature-item h3 {
    margin-bottom: 1rem;
    color: var(--gray-800);
}

.feature-item p {
    color: var(--gray-600);
    line-height: 1.6;
}

/* Success Banner Styles */
.success-banner {
    position: sticky;
    top: 0;
    z-index: 1000;
    margin: 0;
    border-radius: 0;
    border-left: none;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.success-content {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}

.success-content .message {
    flex: 1;
}

.applicant-id-highlight {
    display: flex;
    align-items: center;
    gap: 1rem;
    background: rgba(255,255,255,0.2);
    padding: 0.5rem 1rem;
    border-radius: var(--border-radius);
    margin-top: 0.5rem;
}

.copy-btn {
    background: rgba(255,255,255,0.3);
    border: 1px solid rgba(255,255,255,0.5);
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: var(--border-radius);
    cursor: pointer;
    font-size: 0.8rem;
    transition: var(--transition);
}

.copy-btn:hover {
    background: rgba(255,255,255,0.4);
}

.close-btn {
    background: none;
    border: none;
    color: inherit;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 50%;
    transition: var(--transition);
}

.close-btn:hover {
    background: rgba(255,255,255,0.2);
}

@media (max-width: 768px) {
    .hero-stats {
        flex-direction: column;
        gap: 1.5rem;
    }
    
    .hero-section h1 {
        font-size: 2rem;
    }
    
    .details-grid {
        grid-template-columns: 1fr;
    }
    
    .success-content {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .applicant-id-highlight {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
}
</style>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        // Show copied feedback
        const btn = event.target.closest('.copy-btn');
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
        btn.style.background = 'rgba(76, 201, 240, 0.3)';
        
        setTimeout(() => {
            btn.innerHTML = originalHtml;
            btn.style.background = 'rgba(255,255,255,0.3)';
        }, 2000);
    }).catch(function(err) {
        console.error('Failed to copy: ', err);
        alert('Failed to copy Applicant ID. Please copy it manually.');
    });
}

function closeBanner() {
    const banner = document.querySelector('.success-banner');
    if (banner) {
        banner.style.display = 'none';
    }
}

// Auto-hide success banner after 30 seconds
setTimeout(() => {
    closeBanner();
}, 30000);
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
