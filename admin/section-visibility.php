<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../modules/section-visibility.php';

requireAdminLogin();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_sections') {
    $sections = $_POST['sections'] ?? [];
    
    $all_sections = getServicePageSections();
    foreach ($all_sections as $key => $section) {
        $visible = isset($sections[$key]) ? true : false;
        setSectionVisibility($key, $visible);
    }
    
    $_SESSION['success'] = 'Section visibility updated successfully!';
    redirect(ADMIN_URL . '/section-visibility.php');
}

$current_page = 'section-visibility.php';
include '../layout/admin/header.php';

$page_title = 'Section Visibility';
$sections = getServicePageSections();
?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title">Section Visibility</h1>
            <p class="text-muted mb-0">Show or hide sections on the service pages</p>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>
    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-eye me-2"></i>Service Page Sections</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <input type="hidden" name="action" value="update_sections">
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th style="width: 50px;">Status</th>
                            <th>Section</th>
                            <th>Key</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sections as $key => $section): ?>
                        <tr>
                            <td>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" 
                                           name="sections[<?php echo $key; ?>]" 
                                           id="section_<?php echo $key; ?>"
                                           <?php echo $section['enabled'] ? 'checked' : ''; ?>>
                                </div>
                            </td>
                            <td>
                                <label for="section_<?php echo $key; ?>" class="fw-medium">
                                    <?php echo $section['label']; ?>
                                </label>
                            </td>
                            <td><code class="text-muted"><?php echo $key; ?></code></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Save Changes
                </button>
                <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<div class="alert alert-info mt-4">
    <i class="fas fa-info-circle me-2"></i>
    <strong>Note:</strong> Changes here will affect all service pages. Toggle sections on or off to control what visitors see.
</div>

<?php include '../layout/admin/footer.php'; ?>
