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

require_once DIR . '/scoring_system.php';

$scoringSystem = new ScoringSystem();
$errors = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newWeights = [
        'experience_weight' => (float)$_POST['experience_weight'] / 100,
        'education_weight' => (float)$_POST['education_weight'] / 100,
        'english_weight' => (float)$_POST['english_weight'] / 100,
        'criminal_weight' => (float)$_POST['criminal_weight'] / 100,
        'age_weight' => (float)$_POST['age_weight'] / 100
    ];
    
    if ($scoringSystem->updateWeights($newWeights)) {
        $successMessage = '✅ Scoring weights updated successfully!';
    } else {
        $totalPercent = array_sum($newWeights) * 100;
        $errors[] = "❌ Total weights must equal 100%. Current total: {$totalPercent}%";
    }
}

$currentWeights = $scoringSystem->getWeights();
$currentTotal = array_sum($currentWeights) * 100;
?>

<?php include DIR . '/includes/header.php'; ?>

<section class="card">
    <h2>⚖️ Manage Scoring Weights</h2>
    <p class="muted">Adjust the scoring system weights (must total 100%)</p>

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
                <label for="experience_weight">
                    💼 Experience Weight 
                    <span id="experience_value" style="font-weight: bold; color: #3498db;">
                        <?php echo (int)round($currentWeights['experience_weight'] * 100); ?>%
                    </span>
                </label>
                <input type="range" id="experience_weight" name="experience_weight" 
                       min="5" max="50" step="5" 
                       value="<?php echo (int)round($currentWeights['experience_weight'] * 100); ?>"
                       oninput="updateValue('experience_value', this.value)"
                       onchange="validateTotal()">
                <div class="help-text">Professional work experience importance</div>
            </div>

            <div class="col-6 form-row">
                <label for="education_weight">
                    🎓 Education Weight 
                    <span id="education_value" style="font-weight: bold; color: #3498db;">
                        <?php echo (int)round($currentWeights['education_weight'] * 100); ?>%
                    </span>
                </label>
                <input type="range" id="education_weight" name="education_weight" 
                       min="5" max="40" step="5" 
                       value="<?php echo (int)round($currentWeights['education_weight'] * 100); ?>"
                       oninput="updateValue('education_value', this.value)"
                       onchange="validateTotal()">
                <div class="help-text">Academic qualifications and degrees</div>
            </div>

            <div class="col-6 form-row">
                <label for="english_weight">
                    🌐 English Level Weight 
                    <span id="english_value" style="font-weight: bold; color: #3498db;">
                        <?php echo (int)round($currentWeights['english_weight'] * 100); ?>%
                    </span>
                </label>
                <input type="range" id="english_weight" name="english_weight"
min="5" max="30" step="5" 
                       value="<?php echo (int)round($currentWeights['english_weight'] * 100); ?>"
                       oninput="updateValue('english_value', this.value)"
                       onchange="validateTotal()">
                <div class="help-text">English language proficiency level</div>
            </div>

            <div class="col-6 form-row">
                <label for="criminal_weight">
                    ⚖️ Criminal Record Weight 
                    <span id="criminal_value" style="font-weight: bold; color: #3498db;">
                        <?php echo (int)round($currentWeights['criminal_weight'] * 100); ?>%
                    </span>
                </label>
                <input type="range" id="criminal_weight" name="criminal_weight" 
                       min="5" max="25" step="5" 
                       value="<?php echo (int)round($currentWeights['criminal_weight'] * 100); ?>"
                       oninput="updateValue('criminal_value', this.value)"
                       onchange="validateTotal()">
                <div class="help-text">Clean criminal record importance</div>
            </div>

            <div class="col-6 form-row">
                <label for="age_weight">
                    🎂 Age Weight 
                    <span id="age_value" style="font-weight: bold; color: #3498db;">
                        <?php echo (int)round($currentWeights['age_weight'] * 100); ?>%
                    </span>
                </label>
                <input type="range" id="age_weight" name="age_weight" 
                       min="5" max="20" step="5" 
                       value="<?php echo (int)round($currentWeights['age_weight'] * 100); ?>"
                       oninput="updateValue('age_value', this.value)"
                       onchange="validateTotal()">
                <div class="help-text">Age factor in candidate evaluation</div>
            </div>

            <div class="col-6 form-row">
                <label>📊 Total Weight</label>
                <div id="total_weight" style="font-size: 2rem; font-weight: bold; padding: 1rem; text-align: center; border-radius: 10px; background: #f8f9fa;">
                    <?php echo (int)round($currentTotal); ?>%
                </div>
                <div id="total_message" class="help-text" style="text-align: center; margin-top: 0.5rem;"></div>
            </div>

            <div class="col-12 form-row" style="text-align: center; margin-top: 2rem;">
                <button type="submit" class="btn" id="saveBtn" style="padding: 1rem 2rem; font-size: 1.1rem;">💾 Save Weights</button>
                <a href="view_applicants.php" class="btn btn-secondary">← Back to Applicants</a>
            </div>
        </div>
    </form>
</section>

<script>
function updateValue(spanId, value) {
    document.getElementById(spanId).textContent = value + '%';
    validateTotal();
}

function validateTotal() {
    const experience = parseInt(document.getElementById('experience_weight').value) || 0;
    const education = parseInt(document.getElementById('education_weight').value) || 0;
    const english = parseInt(document.getElementById('english_weight').value) || 0;
    const criminal = parseInt(document.getElementById('criminal_weight').value) || 0;
    const age = parseInt(document.getElementById('age_weight').value) || 0;
    
    const total = experience + education + english + criminal + age;
    const totalElement = document.getElementById('total_weight');
    const messageElement = document.getElementById('total_message');
    const saveBtn = document.getElementById('saveBtn');
    
    totalElement.textContent = total + '%';
    
    if (total === 100) {
        totalElement.style.color = '#27ae60';
        totalElement.style.background = '#d5f4e6';
        messageElement.textContent = '✅ Perfect! Weights total 100% - Ready to save';
        messageElement.style.color = '#27ae60';
        saveBtn.disabled = false;
        saveBtn.style.opacity = '1';
    } else {
        totalElement.style.color = '#e74c3c';
        totalElement.style.background = '#fadbd8';
        const difference = 100 - total;
        messageElement.textContent = `❌ Weights must total 100%. Adjust by ${difference}%`;
        messageElement.style.color = '#e74c3c';
        saveBtn.disabled = true;
        saveBtn.style.opacity = '0.6';
    }
}

// التهيئة الأولية
document.addEventListener('DOMContentLoaded', function() {
    validateTotal();
});
</script>

<?php include DIR . '/includes/footer.php'; ?>