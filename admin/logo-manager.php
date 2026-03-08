<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/logos.php';


requireAdminLogin();

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$id = $_POST['id'] ?? $_GET['id'] ?? 0;

// Handle logo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'upload') {
    if (!empty($_FILES['logo_file']['name'])) {
        $upload = uploadLogo($_FILES['logo_file']);
        if ($upload['success']) {
            // Save to database
            $db = getDB();
            $stmt = $db->prepare("INSERT INTO client_logos (filename, alt_text, website_url, display_order) VALUES (?, ?, ?, ?)");
            $alt_text = cleanInput($_POST['alt_text'] ?? '');
            $website_url = cleanInput($_POST['website_url'] ?? '');
            $display_order = intval($_POST['display_order'] ?? 0);
            $stmt->bind_param("sssi", $upload['filename'], $alt_text, $website_url, $display_order);
            if ($stmt->execute()) {
                $_SESSION['success'] = 'Logo uploaded successfully!';
            } else {
                $_SESSION['error'] = 'Failed to save logo to database.';
            }
        } else {
            $_SESSION['error'] = $upload['error'];
        }
    } else {
        $_SESSION['error'] = 'Please select a file to upload.';
    }
    redirect(ADMIN_URL . '/logo-manager.php');
}

// Handle logo update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update') {
    $id = intval($_POST['id']);
    $alt_text = cleanInput($_POST['alt_text'] ?? '');
    $website_url = cleanInput($_POST['website_url'] ?? '');
    $display_order = intval($_POST['display_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $db = getDB();
    
    // Get current logo filename
    $stmt = $db->prepare("SELECT filename FROM client_logos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $current_logo = $result->fetch_assoc();
    
    // Handle file upload if new file selected
    $new_filename = $current_logo['filename'];
    if (!empty($_FILES['logo_file']['name'])) {
        // Delete old file
        $old_file_path = UPLOAD_PATH . 'clientLogos/' . $current_logo['filename'];
        if (file_exists($old_file_path)) {
            @unlink($old_file_path);
        }
        
        // Upload new file
        $upload = uploadLogo($_FILES['logo_file']);
        if ($upload['success']) {
            $new_filename = $upload['filename'];
        } else {
            $_SESSION['error'] = $upload['error'];
            redirect(ADMIN_URL . '/logo-manager.php?action=edit&id=' . $id);
            exit;
        }
    }
    
    // Update database
    $stmt = $db->prepare("UPDATE client_logos SET alt_text = ?, website_url = ?, display_order = ?, is_active = ?, filename = ? WHERE id = ?");
    $stmt->bind_param("sssisi", $alt_text, $website_url, $display_order, $is_active, $new_filename, $id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Logo updated successfully!';
    } else {
        $_SESSION['error'] = 'Failed to update logo.';
    }
    redirect(ADMIN_URL . '/logo-manager.php');
}

// Handle logo delete
if ($action === 'delete' && $id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT filename FROM client_logos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $logo = $result->fetch_assoc();
    
    if ($logo) {
        // Delete file from directory
        $logo_path = UPLOAD_PATH . 'clientLogos/' . $logo['filename'];
        if (file_exists($logo_path)) {
            @unlink($logo_path);
        }
        
        // Delete from database
        $stmt = $db->prepare("DELETE FROM client_logos WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Logo deleted successfully!';
        } else {
            $_SESSION['error'] = 'Failed to delete logo.';
        }
    }
    redirect(ADMIN_URL . '/logo-manager.php');
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $selected_ids = $_POST['selected_ids'] ?? [];
    $bulk_action = $_POST['bulk_action'];
    
    if (!empty($selected_ids) && is_array($selected_ids)) {
        $db = getDB();
        
        if ($bulk_action === 'delete') {
            // First get all filenames to delete files
            $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
            $stmt = $db->prepare("SELECT id, filename FROM client_logos WHERE id IN ($placeholders)");
            $stmt->bind_param(str_repeat('i', count($selected_ids)), ...$selected_ids);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($logo = $result->fetch_assoc()) {
                // Delete file from directory
                $logo_path = UPLOAD_PATH . 'clientLogos/' . $logo['filename'];
                if (file_exists($logo_path)) {
                    @unlink($logo_path);
                }
            }
            
            // Delete from database
            $stmt = $db->prepare("DELETE FROM client_logos WHERE id IN ($placeholders)");
            $stmt->bind_param(str_repeat('i', count($selected_ids)), ...$selected_ids);
            $stmt->execute();
            $_SESSION['success'] = count($selected_ids) . ' logos deleted successfully!';
        } elseif ($bulk_action === 'activate') {
            $stmt = $db->prepare("UPDATE client_logos SET is_active = 1 WHERE id IN (" . implode(',', array_fill(0, count($selected_ids), '?')) . ")");
            $stmt->bind_param(str_repeat('i', count($selected_ids)), ...$selected_ids);
            $stmt->execute();
            $_SESSION['success'] = count($selected_ids) . ' logos activated!';
        } elseif ($bulk_action === 'deactivate') {
            $stmt = $db->prepare("UPDATE client_logos SET is_active = 0 WHERE id IN (" . implode(',', array_fill(0, count($selected_ids), '?')) . ")");
            $stmt->bind_param(str_repeat('i', count($selected_ids)), ...$selected_ids);
            $stmt->execute();
            $_SESSION['success'] = count($selected_ids) . ' logos deactivated!';
        }
    }
    redirect(ADMIN_URL . '/logo-manager.php');
}

// Get all logos
try {
    $db = getDB();
    $result = $db->query("SELECT * FROM client_logos ORDER BY display_order, id");
    if ($result) {
        $logos = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $logos = [];
    }
} catch (Exception $e) {
    $logos = [];
    $_SESSION['error'] = 'Database error loading logos.';
}

$current_page = 'logo-manager.php';
include '../layout/admin/header.php';

$page_title = getAdminPageTitle($action, [
    'upload' => 'Upload Logo',
    'edit' => 'Edit Logo',
    'list' => 'Logo Manager'
]);
?>

<?php if ($action === 'upload'): ?>
<div class="page-header mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <h1 class="page-title mb-0">Upload New Logo</h1>
        <a href="logo-manager.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to Logo Manager</span><span class="d-inline d-md-none">Back</span>
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" action="?action=upload" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label for="logo_file" class="form-label">Logo File *</label>
                        <input type="file" class="form-control" id="logo_file" name="logo_file" accept="image/*" required>
                        <small class="text-muted">Supported formats: JPG, PNG, GIF, SVG, WebP. Max size: 2MB</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="alt_text" class="form-label">Alt Text</label>
                        <input type="text" class="form-control" id="alt_text" name="alt_text" placeholder="Company Name">
                        <small class="text-muted">Description of the logo for accessibility</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="website_url" class="form-label">Website URL</label>
                        <input type="url" class="form-control" id="website_url" name="website_url" placeholder="https://example.com">
                        <small class="text-muted">Clicking on the logo will open this URL</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="display_order" class="form-label">Display Order</label>
                        <input type="number" class="form-control" id="display_order" name="display_order" value="0">
                        <small class="text-muted">Lower numbers appear first</small>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6><i class="fas fa-info-circle me-2"></i>Logo Guidelines</h6>
                            <ul class="mb-0 small">
                                <li>Use transparent PNG or SVG for best results</li>
                                <li>Recommended size: 200x100px</li>
                                <li>Maximum file size: 2MB</li>
                                <li>Use square or rectangular logos</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-upload me-2"></i> Upload Logo
                </button>
                <a href="logo-manager.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-2"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'edit'): ?>
<?php
$logo = null;
if ($id) {
    $stmt = $db->prepare("SELECT * FROM client_logos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $logo = $stmt->get_result()->fetch_assoc();
}
if (!$logo): ?>
    <div class="alert alert-danger">Logo not found!</div>
    <a href="logo-manager.php" class="btn btn-primary">Back to Logo Manager</a>
<?php else: ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">Edit Logo</h1>
        <a href="logo-manager.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Logo Manager
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 text-center mb-3">
                <img src="<?php echo UPLOAD_URL; ?>clientLogos/<?php echo htmlspecialchars($logo['filename']); ?>" 
                     alt="<?php echo htmlspecialchars($logo['alt_text'] ?? 'Logo'); ?>"
                     class="img-fluid" style="max-height:100px;max-width:200px;">
            </div>
            <div class="col-md-9">
                <form method="POST" action="?action=update" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?php echo $logo['id']; ?>">
                    
                    <div class="mb-3">
                        <label for="logo_file" class="form-label">New Logo File (optional)</label>
                        <input type="file" class="form-control" id="logo_file" name="logo_file" accept="image/*">
                        <small class="text-muted">Select a new file to replace the existing logo. Leave empty to keep current logo.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="alt_text" class="form-label">Alt Text</label>
                        <input type="text" class="form-control" id="alt_text" name="alt_text" 
                               value="<?php echo htmlspecialchars($logo['alt_text'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="website_url" class="form-label">Website URL</label>
                        <input type="url" class="form-control" id="website_url" name="website_url" 
                               value="<?php echo htmlspecialchars($logo['website_url'] ?? ''); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="display_order" class="form-label">Display Order</label>
                                <input type="number" class="form-control" id="display_order" name="display_order" 
                                       value="<?php echo $logo['display_order']; ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <div class="form-check mt-2">
                                    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                           <?php echo ($logo['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Update Logo
                        </button>
                        <a href="logo-manager.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-2"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php else: ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">Logo Manager</h1>
        <a href="?action=upload" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> Upload New Logo
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Client Logos (<?php echo count($logos); ?>)</h5>
        <div>
            <select class="form-select form-select-sm d-inline-block w-auto" id="bulk_action" onchange="handleBulkAction(this.value)">
                <option value="">Bulk Actions</option>
                <option value="activate">Activate Selected</option>
                <option value="deactivate">Deactivate Selected</option>
                <option value="delete">Delete Selected</option>
            </select>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($logos)): ?>
            <div class="text-center py-5">
                <i class="fas fa-image fa-4x text-muted mb-3"></i>
                <p class="text-muted">No logos uploaded yet.</p>
                <a href="?action=upload" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i> Upload First Logo
                </a>
            </div>
        <?php else: ?>
            <form method="POST" id="logo_form">
                <div class="table-responsive">
                    <table class="table table-hover" id="logos-table">
                        <thead>
                            <tr>
                                <th style="width:40px;">
                                    <input type="checkbox" class="form-check-input" id="select_all" onchange="toggleSelectAll()">
                                </th>
                                <th style="width:80px;">Preview</th>
                                <th>Alt Text</th>
                                <th>Website URL</th>
                                <th data-sort="number">Order</th>
                                <th>Status</th>
                                <th style="width:120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logos as $logo): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="form-check-input logo-checkbox" name="selected_ids[]" value="<?php echo $logo['id']; ?>">
                                </td>
                                <td>
                                    <img src="<?php echo UPLOAD_URL; ?>clientLogos/<?php echo htmlspecialchars($logo['filename']); ?>"
                                         alt="<?php echo htmlspecialchars($logo['alt_text'] ?? 'Logo'); ?>"
                                         class="img-thumbnail" style="max-height:50px;max-width:80px;">
                                </td>
                                <td><?php echo htmlspecialchars($logo['alt_text'] ?? '-'); ?></td>
                                <td>
                                    <?php if (!empty($logo['website_url'])): ?>
                                        <a href="<?php echo htmlspecialchars($logo['website_url']); ?>" target="_blank" class="text-truncate d-block" style="max-width:200px;">
                                            <?php echo htmlspecialchars($logo['website_url']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $logo['display_order']; ?></td>
                                <td>
                                    <?php if ($logo['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="?action=edit&id=<?php echo $logo['id']; ?>" class="btn btn-primary btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $logo['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Delete"
                                                   onclick="return confirm('Are you sure you want to delete this logo? This will also remove the file from the server.')">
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
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<script>
function toggleSelectAll() {
    var selectAll = document.getElementById('select_all');
    var checkboxes = document.querySelectorAll('.logo-checkbox');
    checkboxes.forEach(function(cb) {
        cb.checked = selectAll.checked;
    });
}

function handleBulkAction(action) {
    if (!action) return;
    
    var checkboxes = document.querySelectorAll('.logo-checkbox:checked');
    if (checkboxes.length === 0) {
        alert('Please select at least one logo.');
        document.getElementById('bulk_action').value = '';
        return;
    }
    
    var message = '';
    if (action === 'delete') {
        message = 'Are you sure you want to delete ' + checkboxes.length + ' logo(s)? This will also remove the files from the server.';
    } else if (action === 'activate') {
        message = 'Are you sure you want to activate ' + checkboxes.length + ' logo(s)?';
    } else if (action === 'deactivate') {
        message = 'Are you sure you want to deactivate ' + checkboxes.length + ' logo(s)?';
    }
    
    if (confirm(message)) {
        var form = document.getElementById('logo_form');
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'bulk_action';
        input.value = action;
        form.appendChild(input);
        form.submit();
    }
    
    document.getElementById('bulk_action').value = '';
}
</script>

<?php include '../layout/admin/footer.php'; ?>
