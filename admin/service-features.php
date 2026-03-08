<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/service-features.php';
require_once '../modules/services.php';

requireAdminLogin();

$action = $_GET['action'] ?? 'list';
$id     = $_GET['id']     ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle form actions (delete / save)
    $post_action = $_POST['action'] ?? '';
    $tab         = $_POST['tab'] ?? 'default';

    if ($post_action === 'delete') {
        $delete_id = intval($_POST['id'] ?? 0);
        if ($delete_id) {
            $feature = getServiceFeatureById($delete_id);
            if (!$feature) {
                $_SESSION['error'] = 'Service feature not found.';
            } elseif (deleteServiceFeature($delete_id)) {
                $_SESSION['success'] = 'Service feature deleted successfully!';
            } else {
                $_SESSION['error'] = 'Failed to delete service feature. Please try again.';
            }
        } else {
            $_SESSION['error'] = 'Invalid service feature ID.';
        }
        redirect(ADMIN_URL . '/service-features.php?tab=' . urlencode($tab));
        exit;
    }
    
    // Handle create/update actions
    $id = $_POST['id'] ?? 0;
    
    // Process feature points
    $feature_points = [];
    if (!empty($_POST['feature_points'])) {
        foreach ($_POST['feature_points'] as $point) {
            if (!empty(trim($point))) {
                $feature_points[] = cleanInput(trim($point));
            }
        }
    }
    
    $data = [
        'title' => cleanInput($_POST['title'] ?? ''),
        'description' => sanitizeHtml($_POST['description'] ?? ''),
        'icon' => cleanInput($_POST['icon'] ?? 'fas fa-star'),
        'icon_type' => cleanInput($_POST['icon_type'] ?? 'icon'),
        'feature_points' => $feature_points,
        'service_id' => !empty($_POST['service_id']) ? intval($_POST['service_id']) : null,
        'display_order' => intval($_POST['display_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // Handle icon image upload
    if (!empty($_FILES['icon_image']['name'])) {
        // If updating and existing image, delete the old one first
        if (!empty($id)) {
            $existing_feature = getServiceFeatureById($id);
            if ($existing_feature && !empty($existing_feature['icon_image'])) {
                deleteServiceFeatureIconImage($existing_feature['icon_image']);
            }
        }
        
        $upload = uploadFile($_FILES['icon_image'], 'services');
        if ($upload['success']) {
            $data['icon_image'] = $upload['filename'];
        } else {
            $_SESSION['error'] = 'Upload failed: ' . $upload['error'];
            redirect(ADMIN_URL . '/service-features.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
            exit;
        }
    } elseif (!empty($_POST['existing_icon_image'])) {
        $data['icon_image'] = cleanInput($_POST['existing_icon_image']);
    } elseif (isset($_POST['delete_icon_image']) && $_POST['delete_icon_image'] == '1') {
        // Delete existing image if checkbox is checked
        if (!empty($id)) {
            $existing_feature = getServiceFeatureById($id);
            if ($existing_feature && !empty($existing_feature['icon_image'])) {
                deleteServiceFeatureIconImage($existing_feature['icon_image']);
            }
        }
        $data['icon_image'] = '';
    } else {
        $data['icon_image'] = null; // Don't update this field
    }
    
    // Validate required fields
    $validation_errors = [];
    if (empty($data['title'])) {
        $validation_errors[] = 'Title is required';
    }
    
    if (!empty($validation_errors)) {
        $_SESSION['error'] = implode('<br>', $validation_errors);
        redirect(ADMIN_URL . '/service-features.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
        exit;
    }
    
    if ($id) {
        // Keep existing icon image if no new upload or delete
        if (empty($data['icon_image'])) {
            $existing = getServiceFeatureById($id);
            if ($existing) {
                // Check if delete was not requested
                if (!isset($_POST['delete_icon_image']) || $_POST['delete_icon_image'] != '1') {
                    $data['icon_image'] = $existing['icon_image'] ?? '';
                }
            }
        }
        
        if (updateServiceFeature($id, $data)) {
            $_SESSION['success'] = 'Service feature updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update service feature. Please check all required fields.';
        }
    } else {
        if (createServiceFeature($data)) {
            $_SESSION['success'] = 'Service feature created successfully!';
        } else {
            $_SESSION['error'] = 'Failed to create service feature. Please check all required fields.';
        }
    }
    
    redirect(ADMIN_URL . '/service-features.php?tab=' . urlencode($tab));
}

if ($action === 'delete' && $id) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        redirect(ADMIN_URL . '/service-features.php');
        exit;
    }
    
    // GET request delete
    $feature = getServiceFeatureById($id);
    if (!$feature) {
        $_SESSION['error'] = 'Service feature not found.';
    } elseif (deleteServiceFeature($id)) {
        $_SESSION['success'] = 'Service feature deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete service feature. Please try again.';
    }
    redirect(ADMIN_URL . '/service-features.php');
}

$current_page = 'service-features.php';
include '../layout/admin/header.php';

$page_title = getAdminPageTitle($action, [
    'list' => 'Service Features',
    'create' => 'Add Service Feature',
    'edit' => 'Edit Service Feature'
]);
?>

<?php if ($action === 'list'): ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">Service Features</h1>
        <div class="action-buttons">
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
           
        </div>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= $_SESSION['success']; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['success']); endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= $_SESSION['error']; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['error']); endif; ?>

<?php
$active_tab = $_GET['tab'] ?? 'specific';

// Get features based on tab - only service-specific features
$all_features = getAllServiceFeatures(false);
$features = array_filter($all_features, function($f) { return !empty($f['service_id']); });
$tab_title = 'Service-Specific Features';

$services = getAllServices(false);
$services_map = [];
foreach ($services as $s) {
    $services_map[$s['id']] = $s['title'];
}
?>

<!-- Tab for Service-Specific items only -->
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" href="?tab=specific">
            <i class="fas fa-list me-1"></i> Service-Specific Features
            <span class="badge bg-secondary ms-1"><?php $specific_features = getAllServiceFeatures(false); $specific_count = count(array_filter($specific_features, function($f) { return !empty($f['service_id']); })); echo $specific_count; ?></span>
        </a>
    </li>
</ul>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= $tab_title; ?></h5>
        <a href="?action=create&tab=<?= $active_tab; ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Add New
        </a>
    </div>
    <div class="card-body">
        
        <?php if (empty($features)): ?>
            <div class="text-center py-5">
                <p class="text-muted mb-3">No service features found in this category. Add your first!</p>
                <a href="?action=create&tab=<?= $active_tab; ?>" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Service Feature
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Icon</th>
                            <th>Title</th>
                            <th>Service</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($features as $feature): ?>
                        <tr>
                            <td><?= $feature['id']; ?></td>
                            <td style="text-align: center;">
                                <?php if ($feature['icon_type'] === 'image' && !empty($feature['icon_image'])): ?>
                                    <img src="<?php echo UPLOAD_URL . 'services/' . $feature['icon_image']; ?>" alt="Icon" style="width:40px;height:40px;object-fit:contain;border-radius:4px;">
                                <?php else: ?>
                                    <i class="<?php echo htmlspecialchars($feature['icon'] ?? 'fas fa-star'); ?> fa-lg"></i>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($feature['title']); ?></td>
                            <td>
                                <?php if (!empty($feature['service_id']) && isset($services_map[$feature['service_id']])): ?>
                                    <?= esc($services_map[$feature['service_id']]); ?>
                                <?php else: ?>
                                    <span class="text-muted">All Services</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $feature['display_order']; ?></td>
                            <td>
                                <?php if ($feature['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?action=edit&id=<?= $feature['id']; ?>&tab=<?= $active_tab; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" action="?action=delete&id=<?= $feature['id']; ?>"
                                      style="display: inline;"
                                      onsubmit="return confirm('Are you sure you want to delete this feature?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $feature['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action === 'create' || $action === 'edit'): ?>
<?php
$feature = null;
if ($action === 'edit' && $id) {
    $feature = getServiceFeatureById($id);
}

$services = getAllServices(false);
$active_tab = 'specific';
?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title"><?= $action === 'create' ? 'Add Service Feature' : 'Edit Service Feature'; ?></h1>
        <div class="action-buttons">
            <a href="service-features.php?tab=<?= $active_tab; ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= $_SESSION['error']; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['error']); endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" class="row g-3" enctype="multipart/form-data">
            <?php if ($action === 'edit'): ?>
                <input type="hidden" name="id" value="<?= $id; ?>">
            <?php endif; ?>
            <input type="hidden" name="tab" value="<?= $active_tab; ?>">
            
            <div class="mb-3">
                <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="title" name="title" 
                       value="<?= $feature ? esc($feature['title']) : ''; ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Icon Type *</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="icon_type" id="icon_type_icon" value="icon" 
                           <?php echo ($feature['icon_type'] ?? 'icon') === 'icon' ? 'checked' : ''; ?> autocomplete="off">
                    <label class="btn btn-outline-primary" for="icon_type_icon">
                        <i class="fas fa-icons me-1"></i> Icon Class
                    </label>
                    
                    <input type="radio" class="btn-check" name="icon_type" id="icon_type_image" value="image" 
                           <?php echo ($feature['icon_type'] ?? '') === 'image' ? 'checked' : ''; ?> autocomplete="off">
                    <label class="btn btn-outline-primary" for="icon_type_image">
                        <i class="fas fa-image me-1"></i> Image
                    </label>
                </div>
            </div>
            
            <!-- Icon Class Input (shown when icon type is 'icon') -->
            <div class="mb-3" id="icon_class_container">
                <label for="icon" class="form-label">Icon Class</label>
                <div class="input-group">
                    <span class="input-group-text"><i id="icon-preview" class="<?= $feature ? esc($feature['icon']) : 'fas fa-star'; ?>"></i></span>
                    <input type="text" class="form-control" id="icon" name="icon" 
                           value="<?= $feature ? esc($feature['icon']) : 'fas fa-star'; ?>" 
                           placeholder="fas fa-star" oninput="updateIconPreview(this.value)">
                    <a href="https://fontawesome.com/icons" target="_blank" class="btn btn-outline-secondary">
                        <i class="fas fa-external-link-alt"></i>
                    </a>
                </div>
                <small class="text-muted">Enter Font Awesome icon class (e.g., fas fa-star, fas fa-user-plus)</small>
            </div>
            
            <!-- Icon Image Upload (shown when icon type is 'image') -->
            <div class="mb-3" id="icon_image_container" style="display:none;">
                <label for="icon_image" class="form-label">Icon Image</label>
                <div class="image-upload-container">
                    <?php if ($feature && !empty($feature['icon_image'])): ?>
                        <img src="<?php echo UPLOAD_URL . 'services/' . $feature['icon_image']; ?>" 
                             alt="Icon Image" class="img-fluid mb-3 icon-preview" 
                             style="max-width:100px;max-height:100px;object-fit:contain;">
                        <input type="hidden" name="existing_icon_image" value="<?php echo htmlspecialchars($feature['icon_image']); ?>">
                    <?php else: ?>
                        <div class="upload-placeholder">
                            <i class="fas fa-cloud-upload-alt fa-3x mb-3 text-muted"></i>
                            <p class="text-muted">Click to upload icon image</p>
                        </div>
                        <img src="" alt="" class="img-fluid mb-3 icon-preview" 
                             style="max-width:100px;max-height:100px;object-fit:contain;display:none;">
                    <?php endif; ?>
                    <input type="file" class="form-control icon-upload" name="icon_image" accept="image/*">
                </div>
                <small class="text-muted">Recommended size: 64x64px (transparent PNG/SVG works best)</small>
                <?php if ($feature && !empty($feature['icon_image'])): ?>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="delete_icon_image" name="delete_icon_image" value="1">
                        <label class="form-check-label text-danger" for="delete_icon_image">
                            Remove icon image
                        </label>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="mb-3">
                <label for="service_id" class="form-label">
                    Service (Optional)
                </label>
                <select class="form-select" id="service_id" name="service_id">
                    <option value="">All Services</option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?= $service['id']; ?>" 
                                <?= ($feature && $feature['service_id'] == $service['id']) ? 'selected' : ''; ?>>
                            <?= esc($service['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Select a specific service or leave empty for all services</small>
            </div>
            
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?= $feature ? esc($feature['description']) : ''; ?></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Feature Points</label>
                <div id="feature-points-container">
                    <?php 
                    $feature_points = $feature && !empty($feature['feature_points']) ? $feature['feature_points'] : [];
                    if (empty($feature_points)) {
                        $feature_points = ['', '', ''];
                    }
                    foreach ($feature_points as $index => $point): ?>
                    <div class="input-group mb-2">
                        <span class="input-group-text"><i class="fas fa-circle-check text-success"></i></span>
                        <input type="text" class="form-control" name="feature_points[]" 
                               value="<?= esc($point); ?>" placeholder="Feature point <?= $index + 1; ?>">
                        <button type="button" class="btn btn-outline-danger" onclick="removeFeaturePoint(this)">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="addFeaturePoint()">
                    <i class="fas fa-plus"></i> Add Feature Point
                </button>
            </div>
            
            <div class="mb-3">
                <label for="display_order" class="form-label">Display Order</label>
                <input type="number" class="form-control" id="display_order" name="display_order" 
                       value="<?= $feature ? $feature['display_order'] : '0'; ?>" min="0">
            </div>
            
            <div class="mb-3">
                <label for="is_active" class="form-label">Status</label>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                           <?= (!$feature || $feature['is_active']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="is_active">
                        Active
                    </label>
                </div>
            </div>
            
            <div class="mb-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> 
                    <?= $action === 'create' ? 'Create Service Feature' : 'Update Service Feature'; ?>
                </button>
                <a href="service-features.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
function updateIconPreview(iconClass) {
    var preview = document.getElementById('icon-preview');
    if (preview) {
        preview.className = iconClass || 'fas fa-star';
    }
}

// Toggle between icon and image based on icon_type selection
document.addEventListener('DOMContentLoaded', function() {
    var iconTypeRadios = document.querySelectorAll('input[name="icon_type"]');
    var iconClassContainer = document.getElementById('icon_class_container');
    var iconImageContainer = document.getElementById('icon_image_container');
    
    function toggleIconFields() {
        var selectedType = document.querySelector('input[name="icon_type"]:checked').value;
        if (selectedType === 'icon') {
            if (iconClassContainer) iconClassContainer.style.display = 'block';
            if (iconImageContainer) iconImageContainer.style.display = 'none';
        } else {
            if (iconClassContainer) iconClassContainer.style.display = 'none';
            if (iconImageContainer) iconImageContainer.style.display = 'block';
        }
    }
    
    iconTypeRadios.forEach(function(radio) {
        radio.addEventListener('change', toggleIconFields);
    });
    
    // Initial state
    toggleIconFields();
});

function addFeaturePoint() {
    var container = document.getElementById('feature-points-container');
    var count = container.children.length + 1;
    var html = '<div class="input-group mb-2">' +
        '<span class="input-group-text"><i class="fas fa-circle-check text-success"></i></span>' +
        '<input type="text" class="form-control" name="feature_points[]" placeholder="Feature point ' + count + '">' +
        '<button type="button" class="btn btn-outline-danger" onclick="removeFeaturePoint(this)">' +
        '<i class="fas fa-times"></i></button>' +
        '</div>';
    container.insertAdjacentHTML('beforeend', html);
}

function removeFeaturePoint(btn) {
    var container = document.getElementById('feature-points-container');
    if (container.children.length > 1) {
        btn.closest('.input-group').remove();
        // Re-number placeholders
        var inputs = container.querySelectorAll('input[name="feature_points[]"]');
        inputs.forEach(function(input, index) {
            input.placeholder = 'Feature point ' + (index + 1);
        });
    }
}
</script>

<?php endif; ?>

<?php include '../layout/admin/footer.php'; ?>
