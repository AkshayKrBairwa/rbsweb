<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/grid-items.php';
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
            $item = getGridItemById($delete_id);
            if (!$item) {
                $_SESSION['error'] = 'Grid item not found.';
            } elseif (deleteGridItem($delete_id)) {
                $_SESSION['success'] = 'Grid item deleted successfully!';
            } else {
                $_SESSION['error'] = 'Failed to delete grid item. Please try again.';
            }
        } else {
            $_SESSION['error'] = 'Invalid grid item ID.';
        }
        redirect(ADMIN_URL . '/grid-items.php?tab=' . urlencode($tab));
        exit;
    }
    
    // Handle create/update actions
    $id = $_POST['id'] ?? 0;
    $data = [
        'title' => cleanInput($_POST['title'] ?? ''),
        'description' => sanitizeHtml($_POST['description'] ?? ''),
        'service_id' => !empty($_POST['service_id']) ? intval($_POST['service_id']) : null,
        'display_order' => intval($_POST['display_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // Handle image upload
    if (!empty($_FILES['image']['name'])) {
        // If updating and existing image, delete the old one first
        if (!empty($id)) {
            $existing_item = getGridItemById($id);
            if ($existing_item && !empty($existing_item['image'])) {
                deleteUploadFile($existing_item['image'], 'grid-items');
            }
        }
        
        $upload = uploadFile($_FILES['image'], 'grid-items');
        if ($upload['success']) {
            $data['image'] = $upload['filename'];
        } else {
            $_SESSION['error'] = 'Upload failed: ' . $upload['error'];
            redirect(ADMIN_URL . '/grid-items.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
            exit;
        }
    } elseif (!empty($_POST['existing_image'])) {
        $data['image'] = cleanInput($_POST['existing_image']);
    }
    
    // Validate required fields
    $validation_errors = [];
    if (empty($data['title'])) {
        $validation_errors[] = 'Title is required';
    }
    
    if (!empty($validation_errors)) {
        $_SESSION['error'] = implode('<br>', $validation_errors);
        redirect(ADMIN_URL . '/grid-items.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
        exit;
    }
    
    if ($id) {
        // Keep existing image if no new upload
        if (empty($data['image'])) {
            $existing = getGridItemById($id);
            $data['image'] = $existing['image'] ?? '';
        }
        
        if (updateGridItem($id, $data)) {
            $_SESSION['success'] = 'Grid item updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update grid item. Please check all required fields.';
        }
    } else {
        if (createGridItem($data)) {
            $_SESSION['success'] = 'Grid item created successfully!';
        } else {
            $_SESSION['error'] = 'Failed to create grid item. Please check all required fields.';
        }
    }
    
    redirect(ADMIN_URL . '/grid-items.php?tab=' . urlencode($tab));
}

if ($action === 'delete' && $id) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        redirect(ADMIN_URL . '/grid-items.php');
        exit;
    }
    
    // GET request delete
    $item = getGridItemById($id);
    if (!$item) {
        $_SESSION['error'] = 'Grid item not found.';
    } elseif (deleteGridItem($id)) {
        $_SESSION['success'] = 'Grid item deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete grid item. Please try again.';
    }
    redirect(ADMIN_URL . '/grid-items.php');
}

$current_page = 'grid-items.php';
include '../layout/admin/header.php';

$page_title = getAdminPageTitle($action, [
    'list' => 'Service Grid Items',
    'create' => 'Add Grid Item',
    'edit' => 'Edit Grid Item'
]);
?>

<?php if ($action === 'list'): ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">Service Grid Items</h1>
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
$active_tab = $_GET['tab'] ?? 'default';

// Get items based on tab
if ($active_tab === 'specific') {
    $items = getServiceSpecificGridItems();
    $tab_title = 'Service-Specific Grid Items';
} else {
    $items = getDefaultGridItems();
    $tab_title = 'Default Grid Items';
}

$services = getAllServices(false);
$services_map = [];
foreach ($services as $s) {
    $services_map[$s['id']] = $s['title'];
}
?>

<!-- Tabs for Default vs Service-Specific items -->
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item">
        <a class="nav-link <?= $active_tab === 'default' ? 'active' : ''; ?>" href="?tab=default">
            <i class="fas fa-home me-1"></i> Default Grid Items
            <span class="badge bg-secondary ms-1"><?= count(getDefaultGridItems()); ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $active_tab === 'specific' ? 'active' : ''; ?>" href="?tab=specific">
            <i class="fas fa-list me-1"></i> Service-Specific Items
            <span class="badge bg-secondary ms-1"><?= count(getServiceSpecificGridItems()); ?></span>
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
        
        <?php if (empty($items)): ?>
            <div class="text-center py-5">
                <p class="text-muted mb-3">No grid items found in this category. Add your first!</p>
                <a href="?action=create&tab=<?= $active_tab; ?>" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Grid Item
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Title</th>
                            <th>Service</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= $item['id']; ?></td>
                            <td>
                                <?php if (!empty($item['image'])): ?>
                                    <img src="../assets/uploads/grid-items/<?= esc($item['image']); ?>" 
                                         alt="<?= esc($item['title']); ?>" 
                                         style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px;">
                                <?php else: ?>
                                    <span class="text-muted">No Image</span>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($item['title']); ?></td>
                            <td>
                                <?php if (!empty($item['service_id']) && isset($services_map[$item['service_id']])): ?>
                                    <?= esc($services_map[$item['service_id']]); ?>
                                <?php else: ?>
                                    <span class="text-muted">All Services</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $item['display_order']; ?></td>
                            <td>
                                <?php if ($item['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?action=edit&id=<?= $item['id']; ?>&tab=<?= $active_tab; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" action="?action=delete&id=<?= $item['id']; ?>"
                                      style="display: inline;"
                                      onsubmit="return confirm('Are you sure you want to delete this item?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $item['id']; ?>">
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
$item = null;
if ($action === 'edit' && $id) {
    $item = getGridItemById($id);
}

$services = getAllServices(false);
$active_tab = $_GET['tab'] ?? 'default';

// For default tab, don't allow selecting a service
$disable_service = ($active_tab === 'default');
?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title"><?= $action === 'create' ? 'Add Grid Item' : 'Edit Grid Item'; ?></h1>
        <div class="action-buttons">
            <a href="grid-items.php?tab=<?= $active_tab; ?>" class="btn btn-outline-secondary">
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
        <form method="POST" enctype="multipart/form-data" class="row g-3">
            <?php if ($action === 'edit'): ?>
                <input type="hidden" name="id" value="<?= $id; ?>">
            <?php endif; ?>
            <input type="hidden" name="tab" value="<?= $active_tab; ?>">
            
            <div class="col-md-6">
                <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="title" name="title" 
                       value="<?= $item ? esc($item['title']) : ''; ?>" required>
            </div>
            
            <div class="col-md-6">
                <label for="service_id" class="form-label">
                    <?php if ($disable_service): ?>
                        Service (Default Item - Shows on All Services)
                    <?php else: ?>
                        Service (Optional)
                    <?php endif; ?>
                </label>
                <?php if ($disable_service): ?>
                    <input type="hidden" name="service_id" value="">
                    <select class="form-select" disabled>
                        <option value="" selected>All Services (Default)</option>
                    </select>
                    <small class="text-muted">This item will show on ALL service pages</small>
                <?php else: ?>
                <select class="form-select" id="service_id" name="service_id">
                    <option value="">All Services</option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?= $service['id']; ?>" 
                                <?= ($item && $item['service_id'] == $service['id']) ? 'selected' : ''; ?>>
                            <?= esc($service['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Select a specific service or leave empty for all services</small>
                <?php endif; ?>
            </div>
            
            <div class="col-md-12">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control editor" id="description" name="description" rows="4"><?= $item ? esc($item['description']) : ''; ?></textarea>
            </div>
            
            <div class="col-md-6">
                <label for="image" class="form-label">Image</label>
                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                <small class="text-muted">Recommended size: 800x450px (16:9 aspect ratio)</small>
                <?php if ($item && !empty($item['image'])): ?>
                    <input type="hidden" name="existing_image" value="<?= esc($item['image']); ?>">
                    <div class="mt-2">
                        <img src="../assets/uploads/grid-items/<?= esc($item['image']); ?>" 
                             alt="Current image" 
                             style="max-width: 200px; border-radius: 4px;">
                        <p class="text-muted small mb-0">Current image</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="col-md-3">
                <label for="display_order" class="form-label">Display Order</label>
                <input type="number" class="form-control" id="display_order" name="display_order" 
                       value="<?= $item ? $item['display_order'] : '0'; ?>" min="0">
            </div>
            
            <div class="col-md-3">
                <label for="is_active" class="form-label">Status</label>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                           <?= (!$item || $item['is_active']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="is_active">
                        Active
                    </label>
                </div>
            </div>
            
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> 
                    <?= $action === 'create' ? 'Create Grid Item' : 'Update Grid Item'; ?>
                </button>
                <a href="grid-items.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php endif; ?>

<?php include '../layout/admin/footer.php'; ?>
