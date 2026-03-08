<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';

// Require superadmin access to manage users
requireSuperAdmin();

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$id = $_POST['id'] ?? $_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'save') {
        $data = [
            'username' => cleanInput($_POST['username'] ?? ''),
            'email' => cleanInput($_POST['email'] ?? ''),
            'full_name' => cleanInput($_POST['full_name'] ?? ''),
            'role' => cleanInput($_POST['role'] ?? ''),
            'status' => isset($_POST['status']) && $_POST['status'] == '1' ? 1 : 0
        ];
        
        // Only set password if provided
        if (!empty($_POST['password'])) {
            $data['password'] = $_POST['password'];
        }
        
        if ($id) {
            // Update existing user
            if (updateUser($id, $data)) {
                $_SESSION['success'] = 'User updated successfully!';
            } else {
                $_SESSION['error'] = 'Failed to update user.';
            }
        } else {
            // Create new user
            if (empty($_POST['password'])) {
                $_SESSION['error'] = 'Password is required for new users.';
            } elseif (createUser($data)) {
                $_SESSION['success'] = 'User created successfully!';
            } else {
                $_SESSION['error'] = 'Failed to create user.';
            }
        }
        
        redirect(ADMIN_URL . '/users.php');
    }
}

if ($action === 'delete' && $id) {
    if (deleteUser($id)) {
        $_SESSION['success'] = 'User deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete user. You cannot delete yourself or superadmin.';
    }
    redirect(ADMIN_URL . '/users.php');
}

$current_page = 'users.php';

include '../layout/admin/header.php';

$page_title = getAdminPageTitle($action, [
    'list' => 'Users Management',
    'create' => 'Add New User',
    'edit' => 'Edit User'
]);
?>

<?php if ($action === 'list'): ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">Users Management</h1>
        <div class="action-buttons">
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <?php if (isSuperAdmin()): ?>
            <a href="?action=create" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New
            </a>
            <?php endif; ?>
        </div>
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
        <div class="table-responsive">
            <table class="table table-hover" id="users-table">
                <thead>
                    <tr>
                        <th data-sort="number">ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th data-sort="date">Last Login</th>
                        <th data-sort="date">Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $users = getAllAdminUsers();
                    $serial = 1;
                    foreach ($users as $user):
                        $currentUserId = $_SESSION['admin_id'];
                        $canEdit = isSuperAdmin() || $user['id'] == $currentUserId;
                        $canDelete = isSuperAdmin() && $user['id'] != $currentUserId && $user['role'] != 'superadmin';
                    ?>
                    <tr>
                        <td><?php echo $serial++; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                            <?php if ($user['id'] == $currentUserId): ?>
                                <span class="badge bg-info ms-1">You</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <?php
                            $roleClass = match($user['role']) {
                                'superadmin' => 'bg-danger',
                                'admin' => 'bg-warning',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $roleClass; ?>"><?php echo ucfirst($user['role']); ?></span>
                        </td>
                        <td>
                            <?php if ($user['status']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $user['last_login'] ? formatDate($user['last_login'], 'M j, Y g:i A') : 'Never'; ?></td>
                        <td><?php echo formatDate($user['created_at']); ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <?php if ($canEdit): ?>
                                <a href="?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" 
                                            onclick="return confirm('Are you sure you want to delete this user?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($action === 'create' || $action === 'edit'): ?>
<?php
$user = $id ? getUserById($id) : null;
$isEdit = $id && $user;
?>
<div class="page-header mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <h1 class="page-title mb-0"><?php echo $isEdit ? 'Edit User' : 'Add New User'; ?></h1>
        <a href="users.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to List</span><span class="d-inline d-md-none">Back</span>
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="?action=save&id=<?php echo $id; ?>">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username *</label>
                        <input type="text" class="form-control" id="username" name="username" 
                               value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <?php echo $isEdit ? 'New Password (leave blank to keep current)' : 'Password *'; ?>
                        </label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password" name="password" 
                                   <?php echo $isEdit ? '' : 'required'; ?>>
                            <button type="button" class="btn btn-outline-secondary toggle-password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" 
                               value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="role" class="form-label">Role *</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="editor" <?php echo ($user['role'] ?? '') === 'editor' ? 'selected' : ''; ?>>Editor</option>
                            <option value="admin" <?php echo ($user['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            <?php if (isSuperAdmin()): ?>
                            <option value="superadmin" <?php echo ($user['role'] ?? '') === 'superadmin' ? 'selected' : ''; ?>>Superadmin</option>
                            <?php endif; ?>
                        </select>
                        <small class="text-muted">
                            <strong>Editor:</strong> Can only edit content<br>
                            <strong>Admin:</strong> Can manage all content<br>
                            <strong>Superadmin:</strong> Full access including user management
                        </small>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="status_cb" name="status_cb" value="1"
                                   <?php echo isset($user['status']) && $user['status'] == 1 ? 'checked' : ''; ?>
                                   onchange="document.getElementById('status_hidden').value = this.checked ? '1' : '0'">
                            <input type="hidden" name="status" id="status_hidden" value="<?php echo isset($user['status']) && $user['status'] == 1 ? '1' : '0'; ?>">
                            <label class="form-check-label" for="status_cb">Active</label>
                        </div>
                    </div>
                    
                    <?php if ($isEdit && $user['id'] == $_SESSION['admin_id']): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        You are editing your own account. Be careful when changing your role.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i> Save User
                </button>
                <button type="reset" class="btn btn-outline-secondary">
                    <i class="fas fa-undo me-2"></i> Reset
                </button>
            </div>
        </form>
    </div>
</div>

<?php endif; ?>

<?php include '../layout/admin/footer.php'; ?>
