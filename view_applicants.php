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

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = (int)$_POST['delete_id'];
    
    try {
        $stmt = $mysqli->prepare('DELETE FROM applicants WHERE id = ?');
        if (!$stmt) {
            throw new Exception('Failed to prepare delete statement: ' . $mysqli->error);
        }
        
        $stmt->bind_param('i', $deleteId);
        if ($stmt->execute()) {
            $successMessage = 'Applicant deleted successfully!';
        } else {
            throw new Exception('Failed to delete applicant: ' . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $bulkAction = $_POST['bulk_action'];
    $selectedApplicants = $_POST['selected_applicants'] ?? [];
    
    if (empty($selectedApplicants)) {
        $errors[] = 'Please select at least one applicant.';
    } else {
        $placeholders = str_repeat('?,', count($selectedApplicants) - 1) . '?';
        
        if ($bulkAction === 'delete') {
            try {
                $stmt = $mysqli->prepare("DELETE FROM applicants WHERE id IN ($placeholders)");
                $stmt->bind_param(str_repeat('i', count($selectedApplicants)), ...$selectedApplicants);
                
                if ($stmt->execute()) {
                    $deletedCount = $stmt->affected_rows;
                    $successMessage = "Successfully deleted $deletedCount applicant(s)!";
                } else {
                    throw new Exception('Failed to delete applicants: ' . $stmt->error);
                }
                $stmt->close();
            } catch (Exception $e) {
                $errors[] = $e->getMessage();
            }
        }
    }
}

// Get all applicants with search and filter functionality
$search = $_GET['search'] ?? '';
$educationFilter = $_GET['education'] ?? '';
$experienceFilter = $_GET['experience'] ?? '';

$query = 'SELECT id, applicant_id, first_name, last_name, date_of_birth, personal_address, education_level, experience_years, criminal_record, english_level, created_at FROM applicants';
$whereClauses = [];
$params = [];
$types = '';

// Build search and filter conditions
if (!empty($search)) {
    $whereClauses[] = '(first_name LIKE ? OR last_name LIKE ? OR applicant_id LIKE ? OR personal_address LIKE ?)';
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $types .= 'ssss';
}

if (!empty($educationFilter)) {
    $whereClauses[] = 'education_level = ?';
    $params[] = $educationFilter;
    $types .= 's';
}

if (!empty($experienceFilter)) {
    $whereClauses[] = 'experience_years >= ?';
    $params[] = (int)$experienceFilter;
    $types .= 'i';
}

if (!empty($whereClauses)) {
    $query .= ' WHERE ' . implode(' AND ', $whereClauses);
}

$query .= ' ORDER BY created_at DESC';

// Prepare and execute query
$stmt = $mysqli->prepare($query);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $applicants = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $errors[] = 'Failed to fetch applicants: ' . $mysqli->error;
    $applicants = [];
}

$totalApplicants = count($applicants);
$mysqli->close();
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="main-container">
    <div class="card">
        <div class="card-header">
            <h1 class="card-title"><i class="fas fa-users"></i> View Applicants</h1>
            <p class="card-subtitle">Manage all applicants in the system</p>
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

        <!-- Search and Filter Section -->
        <div class="card" style="margin-bottom: 2rem;">
            <h3 style="margin-bottom: 1rem;"><i class="fas fa-search"></i> Search & Filter</h3>
            <form method="GET" action="" class="grid grid-3">
                <div class="form-group">
                    <label for="search" class="form-label">Search Applicants</label>
                    <input type="text" id="search" name="search" class="form-control" 
                           placeholder="Search by name, ID, or address..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group">
                    <label for="education" class="form-label">Education Level</label>
                    <select id="education" name="education" class="form-control form-select">
                        <option value="">All Education Levels</option>
                        <?php
                        $eduOptions = ['High School', 'Bachelor', 'Master', 'PhD'];
                        foreach ($eduOptions as $option):
                        ?>
                            <option value="<?php echo htmlspecialchars($option); ?>" 
                                <?php echo ($educationFilter === $option) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($option); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="experience" class="form-label">Min Experience</label>
                    <select id="experience" name="experience" class="form-control form-select">
                        <option value="">Any Experience</option>
                        <option value="1" <?php echo ($experienceFilter === '1') ? 'selected' : ''; ?>>1+ Years</option>
                        <option value="3" <?php echo ($experienceFilter === '3') ? 'selected' : ''; ?>>3+ Years</option>
                        <option value="5" <?php echo ($experienceFilter === '5') ? 'selected' : ''; ?>>5+ Years</option>
                        <option value="10" <?php echo ($experienceFilter === '10') ? 'selected' : ''; ?>>10+ Years</option>
                    </select>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="view_applicants.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Applicants Table -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3><i class="fas fa-list"></i> Applicants List</h3>
                <span class="card-subtitle">Total: <?php echo $totalApplicants; ?> applicants</span>
            </div>

            <?php if ($totalApplicants > 0): ?>
                <form method="POST" action="" id="bulkForm">
                    <div class="table-container" style="overflow-x: auto;">
                        <table class="table" style="min-width: 1000px;">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">
                                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                                    </th>
                                    <th style="min-width: 120px;">ID</th>
                                    <th style="min-width: 200px;">Name</th>
                                    <th style="min-width: 120px;">Date of Birth</th>
                                    <th style="min-width: 120px;">Education</th>
                                    <th style="min-width: 120px;">Experience</th>
                                    <th style="min-width: 120px;">Criminal Record</th>
                                    <th style="min-width: 120px;">English Level</th>
                                    <th style="min-width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applicants as $index => $applicant): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="selected_applicants[]" 
                                                   value="<?php echo htmlspecialchars((string)$applicant['id']); ?>" 
                                                   class="applicant-checkbox">
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($applicant['applicant_id']); ?></strong>
                                        </td>
                                        <td>
                                            <div style="font-weight: 600;"><?php echo htmlspecialchars($applicant['first_name'] . ' ' . $applicant['last_name']); ?></div>
                                            <small style="color: var(--gray-600); font-size: 0.8rem; display: block; margin-top: 4px;">
                                                <?php 
                                                $address = $applicant['personal_address'];
                                                if (strlen($address) > 50) {
                                                    echo htmlspecialchars(substr($address, 0, 50) . '...');
                                                } else {
                                                    echo htmlspecialchars($address);
                                                }
                                                ?>
                                            </small>
                                        </td>
                                        <td><?php echo htmlspecialchars($applicant['date_of_birth']); ?></td>
                                        <td>
                                            <span class="badge badge-education"><?php echo htmlspecialchars($applicant['education_level']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge badge-experience"><?php echo htmlspecialchars((string)$applicant['experience_years']); ?> years</span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $applicant['criminal_record'] === 'Yes' ? 'badge-danger' : 'badge-success'; ?>">
                                                <?php echo htmlspecialchars($applicant['criminal_record']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-info"><?php echo htmlspecialchars($applicant['english_level']); ?></span>
                                        </td>
                                        <td>
                                            <div class="btn-group" style="flex-wrap: nowrap;">
                                                <!-- Edit Button -->
                                                <a href="edit_candidate.php?id=<?php echo htmlspecialchars((string)$applicant['id']); ?>" 
                                                   class="btn btn-secondary" 
                                                   style="padding: 0.4rem 0.6rem; font-size: 0.8rem;"
                                                   title="Edit Applicant">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                
                                                <!-- Delete Button -->
                                                <form method="POST" action="" style="display: inline;" 
                                                      onsubmit="return confirmDelete('<?php echo htmlspecialchars(addslashes($applicant['first_name'] . ' ' . $applicant['last_name'])); ?>')">
                                                    <input type="hidden" name="delete_id" value="<?php echo htmlspecialchars((string)$applicant['id']); ?>">
                                                    <button type="submit" class="btn btn-danger" style="padding: 0.4rem 0.6rem; font-size: 0.8rem;" title="Delete Applicant">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Bulk Actions -->
                    <div style="margin-top: 1rem; padding: 1rem; background: var(--gray-100); border-radius: var(--border-radius);">
                        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                            <span style="font-weight: 600;">Bulk Actions:</span>
                            <select name="bulk_action" class="form-control" style="width: auto; min-width: 150px;">
                                <option value="">Choose action...</option>
                                <option value="delete">Delete Selected</option>
                            </select>
                            <button type="submit" class="btn btn-danger" onclick="return confirmBulkDelete()">
                                <i class="fas fa-play"></i> Apply
                            </button>
                            <span id="selectedCount" style="color: var(--gray-600); font-size: 0.9rem;">
                                0 applicants selected
                            </span>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; color: var(--gray-600);">
                    <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <h3>No Applicants Found</h3>
                    <p>No applicants match your search criteria.</p>
                    <a href="view_applicants.php" class="btn btn-primary" style="margin-top: 1rem;">
                        <i class="fas fa-refresh"></i> View All Applicants
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.badge {
    padding: 0.25rem 0.5rem;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    white-space: nowrap;
}

.badge-education {
    background: linear-gradient(135deg, #4cc9f0, #4895ef);
    color: white;
}

.badge-experience {
    background: linear-gradient(135deg, #f8961e, #f3722c);
    color: white;
}

.badge-success {
    background: linear-gradient(135deg, #4ade80, #22c55e);
    color: white;
}

.badge-danger {
    background: linear-gradient(135deg, #f72585, #b5179e);
    color: white;
}

.badge-info {
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    color: white;
}

.table th {
    white-space: nowrap;
    font-size: 0.9rem;
    padding: 0.75rem 0.5rem;
}

.table td {
    padding: 0.75rem 0.5rem;
    font-size: 0.9rem;
    vertical-align: middle;
}

.btn-group .btn {
    margin: 0;
    white-space: nowrap;
}

.table-container {
    max-width: 100%;
    border-radius: var(--border-radius);
    background: white;
}

@media (max-width: 768px) {
    .table {
        min-width: 800px;
    }
    
    .badge {
        font-size: 0.65rem;
        padding: 0.2rem 0.4rem;
    }
    
    .btn-group .btn {
        padding: 0.3rem 0.5rem;
        font-size: 0.75rem;
    }
}
</style>

<script>
function confirmDelete(applicantName) {
    return confirm(`Are you sure you want to delete "${applicantName}"? This action cannot be undone.`);
}

function confirmBulkDelete() {
    const selectedCount = document.querySelectorAll('.applicant-checkbox:checked').length;
    if (selectedCount === 0) {
        alert('Please select at least one applicant.');
        return false;
    }
    return confirm(`Are you sure you want to delete ${selectedCount} selected applicant(s)? This action cannot be undone.`);
}

function toggleSelectAll(checkbox) {
    const checkboxes = document.querySelectorAll('.applicant-checkbox');
    checkboxes.forEach(cb => cb.checked = checkbox.checked);
    updateSelectedCount();
}

function updateSelectedCount() {
    const selectedCount = document.querySelectorAll('.applicant-checkbox:checked').length;
    document.getElementById('selectedCount').textContent = `${selectedCount} applicant(s) selected`;
}

// Update selected count when checkboxes change
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.applicant-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedCount);
    });
    
    updateSelectedCount();
});

// Add row hover effects
document.addEventListener('DOMContentLoaded', function() {
    const rows = document.querySelectorAll('.table tbody tr');
    rows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.01)';
            this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
            this.style.boxShadow = 'none';
        });
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>