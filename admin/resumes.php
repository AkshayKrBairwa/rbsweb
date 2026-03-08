<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/careers.php';

requireAdminLogin();

$page_title = 'Applications Management';
$current_page = 'resumes.php';
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$id = $_POST['id'] ?? $_GET['id'] ?? 0;

// Handle status update
if ($action === 'update_status' && $id) {
    $status = cleanInput($_POST['status'] ?? 'new');
    $notes = cleanInput($_POST['notes'] ?? '');
    
    if (updateResumeStatus($id, $status)) {
        // Update notes if provided
        if ($notes !== '') {
            $db = getDB();
            $stmt = $db->prepare("UPDATE resumes SET notes = ? WHERE id = ?");
            $stmt->bind_param("si", $notes, $id);
            $stmt->execute();
        }
        $_SESSION['success'] = 'Application status updated successfully!';
    } else {
        $_SESSION['error'] = 'Failed to update application status.';
    }
    echo "<script>window.location.href = 'resumes.php';</script>";
    exit;
}

// Handle delete
if ($action === 'delete' && $id) {
    if (deleteResume($id)) {
        $_SESSION['success'] = 'Application deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete application.';
    }
    echo "<script>window.location.href = 'resumes.php';</script>";
    exit;
}

// Filter by status
$status_filter = $_GET['status'] ?? null;

// Get all resumes with optional filter
$resumes = getAllResumes(null, $status_filter);

// Get all vacancies for dropdown
$vacancies = getAllVacancies();

// Count by status
$new_count = getResumeCountByStatus('new');
$reviewed_count = getResumeCountByStatus('reviewed');
$shortlisted_count = getResumeCountByStatus('shortlisted');
$rejected_count = getResumeCountByStatus('rejected');
$hired_count = getResumeCountByStatus('hired');

$page_titles = [
    'list' => 'Applications Management',
    'view' => 'View Application'
];

include '../layout/admin/header.php';
?>

<?php if ($action === 'view' && $id): ?>
<!-- View Single Application -->
<?php 
$resume = getResumeById($id);
if (!$resume):
?>
<div class="alert alert-danger">Application not found.</div>
<a href="resumes.php" class="btn btn-secondary">Back to List</a>
<?php else: ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
    <h1 class="page-title mb-0">Application Details</h1>
    <a href="resumes.php" class="btn btn-outline-primary">
        <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to List</span><span class="d-inline d-md-none">Back</span>
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Applicant Information</h5>
                <span class="badge <?php 
                    echo match($resume['status']) {
                        'new' => 'bg-primary',
                        'reviewed' => 'bg-info',
                        'shortlisted' => 'bg-warning',
                        'rejected' => 'bg-danger',
                        'hired' => 'bg-success',
                        default => 'bg-secondary'
                    };
                ?>"><?php echo ucfirst($resume['status']); ?></span>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="text-muted">Full Name</label>
                        <p class="fw-bold"><?php echo htmlspecialchars($resume['full_name']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted">Email</label>
                        <p><?php echo htmlspecialchars($resume['email']); ?></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="text-muted">Phone</label>
                        <p><?php echo htmlspecialchars($resume['phone'] ?? '-'); ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted">Vacancy</label>
                        <p><?php echo htmlspecialchars($resume['vacancy_title'] ?? 'General Application'); ?></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="text-muted">LinkedIn</label>
                        <p><?php echo $resume['linkedin_url'] ? '<a href="' . htmlspecialchars($resume['linkedin_url']) . '" target="_blank">' . htmlspecialchars($resume['linkedin_url']) . '</a>' : '-'; ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted">Portfolio</label>
                        <p><?php echo $resume['portfolio_url'] ? '<a href="' . htmlspecialchars($resume['portfolio_url']) . '" target="_blank">' . htmlspecialchars($resume['portfolio_url']) . '</a>' : '-'; ?></p>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="text-muted">Cover Letter</label>
                    <div class="p-3 bg-light rounded">
                        <?php echo nl2br(htmlspecialchars($resume['cover_letter'] ?? 'No cover letter provided.')); ?>
                    </div>
                </div>
                <?php if ($resume['resume_file']): ?>
                <div class="mb-3">
                    <label class="text-muted">Resume/CV</label>
                    <p>
                        <a href="<?php echo BASE_URL; ?>/assets/uploads/resumes/<?php echo $resume['resume_file']; ?>" target="_blank" class="btn btn-primary btn-sm">
                            <i class="fas fa-file-download me-2"></i>Download Resume
                        </a>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Update Status</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="resumes.php?action=update_status&id=<?php echo $id; ?>">
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="new" <?php echo $resume['status'] === 'new' ? 'selected' : ''; ?>>New</option>
                            <option value="reviewed" <?php echo $resume['status'] === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                            <option value="shortlisted" <?php echo $resume['status'] === 'shortlisted' ? 'selected' : ''; ?>>Shortlisted</option>
                            <option value="rejected" <?php echo $resume['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            <option value="hired" <?php echo $resume['status'] === 'hired' ? 'selected' : ''; ?>>Hired</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="4" placeholder="Add internal notes..."><?php echo htmlspecialchars($resume['notes'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save me-2"></i>Update Status
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Application Info</h5>
            </div>
            <div class="card-body">
                <p><strong>Submitted:</strong> <?php echo formatDate($resume['created_at']); ?></p>
                <p><strong>IP Address:</strong> <?php echo $resume['ip_address'] ?? '-'; ?></p>
                <?php if ($resume['reviewed_at']): ?>
                <p><strong>Reviewed:</strong> <?php echo formatDate($resume['reviewed_at']); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php else: ?>
<!-- Applications List -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="page-title">Applications Management</h1>
    <a href="careers.php" class="btn btn-primary">
        <i class="fas fa-briefcase me-2"></i>Manage Vacancies
    </a>
</div>

<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<!-- Status Filter Tabs -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?php echo !$status_filter ? 'active' : ''; ?>" href="resumes.php">All <span class="badge bg-secondary"><?php echo getTotalResumeCount(); ?></span></a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status_filter === 'new' ? 'active' : ''; ?>" href="resumes.php?status=new">New <span class="badge bg-primary"><?php echo $new_count; ?></span></a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status_filter === 'reviewed' ? 'active' : ''; ?>" href="resumes.php?status=reviewed">Reviewed <span class="badge bg-info"><?php echo $reviewed_count; ?></span></a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status_filter === 'shortlisted' ? 'active' : ''; ?>" href="resumes.php?status=shortlisted">Shortlisted <span class="badge bg-warning"><?php echo $shortlisted_count; ?></span></a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status_filter === 'rejected' ? 'active' : ''; ?>" href="resumes.php?status=rejected">Rejected <span class="badge bg-danger"><?php echo $rejected_count; ?></span></a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $status_filter === 'hired' ? 'active' : ''; ?>" href="resumes.php?status=hired">Hired <span class="badge bg-success"><?php echo $hired_count; ?></span></a>
    </li>
</ul>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="resumes-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Vacancy</th>
                        <th>Status</th>
                        <th data-sort="date">Applied</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($resumes)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4">No applications found.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($resumes as $r): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar-circle bg-primary text-white me-2">
                                    <?php echo strtoupper(substr($r['full_name'], 0, 1)); ?>
                                </div>
                                <?php echo htmlspecialchars($r['full_name']); ?>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($r['email']); ?></td>
                        <td><?php echo htmlspecialchars($r['vacancy_title'] ?? 'General Application'); ?></td>
                        <td>
                            <span class="badge <?php 
                                echo match($r['status']) {
                                    'new' => 'bg-primary',
                                    'reviewed' => 'bg-info',
                                    'shortlisted' => 'bg-warning',
                                    'rejected' => 'bg-danger',
                                    'hired' => 'bg-success',
                                    default => 'bg-secondary'
                                };
                            ?>"><?php echo ucfirst($r['status']); ?></span>
                        </td>
                        <td><?php echo formatDate($r['created_at']); ?></td>
                        <td>
                            <a href="resumes.php?action=view&id=<?php echo $r['id']; ?>" class="btn btn-sm btn-primary" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php if ($r['resume_file']): ?>
                            <a href="<?php echo BASE_URL; ?>/assets/uploads/resumes/<?php echo $r['resume_file']; ?>" target="_blank" class="btn btn-sm btn-success" title="Download Resume">
                                <i class="fas fa-download"></i>
                            </a>
                            <?php endif; ?>
                            <a href="resumes.php?action=delete&id=<?php echo $r['id']; ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this application?');">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.avatar-circle {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}
</style>

<?php include '../layout/admin/footer.php'; ?>
