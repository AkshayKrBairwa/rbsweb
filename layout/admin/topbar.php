<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';

// Get current admin user info
$admin_id = $_SESSION['admin_id'] ?? 0;
$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$page_title = function_exists('getAdminPageTitle') ? getAdminPageTitle() : 'Dashboard';

// Fetch full user profile
$user_profile = [];
if ($admin_id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, username, full_name, email, profile_image, role FROM users WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user_profile = $result->fetch_assoc() ?: [];
            $stmt->close();
        }
    } catch (Exception $e) {
        // Database connection failed - use session data only
        error_log("Topbar DB error: " . $e->getMessage());
        $user_profile = [];
    }
}

$display_name = !empty($user_profile['full_name']) ? $user_profile['full_name'] : $admin_username;
$profile_image = $user_profile['profile_image'] ?? '';
$user_role = $user_profile['role'] ?? 'admin';
?>
<div class="admin-topbar">
    <div class="d-flex align-items-center">
        <button class="sidebar-toggle" id="sidebar-toggle" type="button" aria-label="Toggle sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="page-title d-none d-sm-block"><?php echo htmlspecialchars($page_title); ?></h1>
    </div>
    
    <div class="topbar-actions">
        <a href="<?php echo BASE_URL; ?>" target="_blank" class="topbar-btn" title="View Site">
            <i class="fas fa-external-link-alt"></i>
        </a>
        
        <div class="dropdown">
            <div class="user-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="user-avatar">
                    <?php if (!empty($profile_image) && file_exists(__DIR__ . '/../../assets/uploads/profile/' . $profile_image)): ?>
                    <img src="<?php echo BASE_URL; ?>/assets/uploads/profile/<?php echo htmlspecialchars($profile_image); ?>" 
                         alt="Profile" class="user-avatar-img">
                    <?php else: ?>
                    <span class="user-avatar-initials"><?php echo strtoupper(substr($display_name, 0, 2)); ?></span>
                    <?php endif; ?>
                </div>
                <div class="user-info d-none d-md-block">
                    <div class="user-name"><?php echo htmlspecialchars($display_name); ?></div>
                    <div class="user-role"><?php echo ucfirst($user_role); ?></div>
                </div>
                <i class="fas fa-chevron-down ms-2 text-muted"></i>
            </div>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <div class="dropdown-item-text">
                        <div class="d-flex align-items-center">
                            <div class="user-avatar-sm me-3">
                                <?php if (!empty($profile_image) && file_exists(__DIR__ . '/../../assets/uploads/profile/' . $profile_image)): ?>
                                <img src="<?php echo BASE_URL; ?>/assets/uploads/profile/<?php echo htmlspecialchars($profile_image); ?>" 
                                     alt="Profile" class="user-avatar-img-sm">
                                <?php else: ?>
                                <div class="user-avatar-placeholder-sm"><?php echo strtoupper(substr($display_name, 0, 2)); ?></div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="fw-bold"><?php echo htmlspecialchars($display_name); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($user_profile['email'] ?? ''); ?></small>
                            </div>
                        </div>
                    </div>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item" href="<?php echo ADMIN_URL; ?>/profile.php">
                        <i class="fas fa-user me-2"></i> My Profile
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="<?php echo ADMIN_URL; ?>/settings.php">
                        <i class="fas fa-cog me-2"></i> Settings
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item text-danger" href="<?php echo ADMIN_URL; ?>/logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>

<style>
.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    overflow: hidden;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 14px;
}

.user-avatar-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.user-avatar-initials {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.user-avatar-sm {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    overflow: hidden;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 12px;
}

.user-avatar-img-sm {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.user-avatar-placeholder-sm {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.user-dropdown {
    display: flex;
    align-items: center;
    cursor: pointer;
    padding: 5px 10px;
    border-radius: 8px;
    transition: background-color 0.3s ease;
}

.user-dropdown:hover {
    background-color: rgba(0, 0, 0, 0.05);
}

.user-info {
    margin-left: 10px;
}

.user-name {
    font-weight: 600;
    font-size: 14px;
    color: #333;
}

.user-role {
    font-size: 12px;
    color: #666;
}
</style>
