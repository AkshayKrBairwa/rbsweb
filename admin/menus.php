<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/menus.php';

requireAdminLogin();

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$id = $_POST['id'] ?? $_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'title' => cleanInput($_POST['title'] ?? ''),
        'url' => cleanInput($_POST['url'] ?? ''),
        'parent_id' => intval($_POST['parent_id'] ?? 0),
        'menu_type' => cleanInput($_POST['menu_type'] ?? ''),
        'sort_order' => intval($_POST['sort_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    if ($id) {
        if (updateMenu($id, $data)) {
            $_SESSION['success'] = 'Menu item updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update menu item.';
        }
    } else {
        if (createMenu($data)) {
            $_SESSION['success'] = 'Menu item created successfully!';
        } else {
            $_SESSION['error'] = 'Failed to create menu item.';
        }
    }
    
    redirect(ADMIN_URL . '/menus.php');
}

if ($action === 'delete' && $id) {
    if (deleteMenu($id)) {
        $_SESSION['success'] = 'Menu item deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete menu item.';
    }
    redirect(ADMIN_URL . '/menus.php');
}

$current_page = 'menus.php';
include '../layout/admin/header.php';

$page_title = getAdminPageTitle($action, [
    'list' => 'Menu Management',
    'create' => 'Add Menu Item',
    'edit' => 'Edit Menu Item'
]);
?>

<?php if ($action === 'list'): ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">Menu Management</h1>
        <a href="?action=create" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> Add Menu Item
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
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs" id="menuTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="header-tab" data-bs-toggle="tab" data-bs-target="#header" type="button">
                    Header Menu
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="footer-tab" data-bs-toggle="tab" data-bs-target="#footer" type="button">
                    Footer Menu
                </button>
            </li>
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content" id="menuContent">
            <?php foreach (['header', 'footer'] as $index => $type): ?>
                <div class="tab-pane fade <?php echo $index === 0 ? 'show active' : ''; ?>" 
                     id="<?php echo $type; ?>" role="tabpanel">
                    
                    <?php
                    $menus = getAllMenus($type, false);
                    $menu_hierarchy = [];
                    
                    // Build hierarchy
                    foreach ($menus as $menu) {
                        if ($menu['parent_id'] == 0) {
                            $menu_hierarchy[$menu['id']] = $menu;
                            $menu_hierarchy[$menu['id']]['children'] = [];
                        }
                    }
                    
                    foreach ($menus as $menu) {
                        if ($menu['parent_id'] != 0 && isset($menu_hierarchy[$menu['parent_id']])) {
                            $menu_hierarchy[$menu['parent_id']]['children'][] = $menu;
                        }
                    }
                    ?>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>URL</th>
                                    <th data-sort="number">Order</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($menu_hierarchy as $menu): ?>
                                    <tr class="table-primary">
                                        <td>
                                            <strong><?php echo htmlspecialchars($menu['title']); ?></strong>
                                            <?php if ($menu['parent_id'] == 0): ?>
                                                <span class="badge bg-info">Parent</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($menu['url']); ?></td>
                                        <td><?php echo $menu['sort_order']; ?></td>
                                        <td>
                                            <?php if ($menu['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a href="?action=edit&id=<?php echo $menu['id']; ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo $menu['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm" 
                                                            onclick="return confirm('Are you sure? This will also delete all sub-items.')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <?php foreach ($menu['children'] as $child): ?>
                                        <tr>
                                            <td style="padding-left: 40px;">
                                                <i class="fas fa-arrow-right text-muted me-2"></i>
                                                <?php echo htmlspecialchars($child['title']); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($child['url']); ?></td>
                                            <td><?php echo $child['sort_order']; ?></td>
                                            <td>
                                                <?php if ($child['is_active']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <a href="?action=edit&id=<?php echo $child['id']; ?>" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?php echo $child['id']; ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm" 
                                                                onclick="return confirm('Are you sure you want to delete this menu item?')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php elseif ($action === 'create' || $action === 'edit'): ?>
<?php
$menu = $id ? getMenuById($id) : null;
$parent_menus = getParentMenus($menu['menu_type'] ?? 'header', $id);
?>
<div class="page-header mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <h1 class="page-title mb-0"><?php echo $id ? 'Edit Menu Item' : 'Add Menu Item'; ?></h1>
        <a href="menus.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to List</span><span class="d-inline d-md-none">Back</span>
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="title" class="form-label">Menu Title *</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo htmlspecialchars($menu['title'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="url" class="form-label">URL *</label>
                        <input type="text" class="form-control" id="url" name="url" 
                               value="<?php echo htmlspecialchars($menu['url'] ?? ''); ?>" required>
                        <small class="text-muted">Use / for home page, /about for about page, etc.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="parent_id" class="form-label">Parent Menu</label>
                        <select class="form-control" id="parent_id" name="parent_id">
                            <option value="0">No Parent (Top Level)</option>
                            <?php foreach ($parent_menus as $parent): ?>
                                <option value="<?php echo $parent['id']; ?>" 
                                    <?php echo ($menu['parent_id'] ?? 0) == $parent['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($parent['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="menu_type" class="form-label">Menu Type *</label>
                        <select class="form-control" id="menu_type" name="menu_type" required>
                            <option value="header" <?php echo ($menu['menu_type'] ?? 'header') == 'header' ? 'selected' : ''; ?>>Header Menu</option>
                            <option value="footer" <?php echo ($menu['menu_type'] ?? 'header') == 'footer' ? 'selected' : ''; ?>>Footer Menu</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="sort_order" class="form-label">Sort Order</label>
                        <input type="number" class="form-control" id="sort_order" name="sort_order" 
                               value="<?php echo $menu['sort_order'] ?? 0; ?>">
                        <small class="text-muted">Lower numbers appear first</small>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                   <?php echo ($menu['is_active'] ?? 1) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i> Save Menu Item
                </button>
                <button type="reset" class="btn btn-outline-secondary">
                    <i class="fas fa-undo me-2"></i> Reset
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Update parent menu options when menu type changes
    $('#menu_type').on('change', function() {
        var menuType = $(this).val();
        window.location.href = '?action=<?php echo $action; ?>&id=<?php echo $id; ?>&type=' + menuType;
    });
});
</script>
<?php endif; ?>

<?php include '../layout/admin/footer.php'; ?>