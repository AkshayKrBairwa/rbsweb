<?php
require_once '../app/auth.php';
require_once '../modules/settings.php';

// Use existing $current_page if set, otherwise default to current file
if (!isset($current_page)) {
    $current_page = basename($_SERVER['PHP_SELF']);
}

// Get admin info for sidebar
$sidebar_admin_name = 'Admin';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['admin_id'])) {
    try {
        $db = getDB();
        $admin_id = $_SESSION['admin_id'];
        $stmt = $db->prepare("SELECT full_name, username FROM users WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $sidebar_admin_name = !empty($row['full_name']) ? $row['full_name'] : $row['username'];
            }
            $stmt->close();
        }
    } catch (Exception $e) {
        // Database connection failed - use default name
        error_log("Sidebar DB error: " . $e->getMessage());
    }
}
?>
<nav class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <?php $site_logo = getWebsiteLogoUrl(); ?>
            <img src="<?php echo htmlspecialchars($site_logo); ?>" alt="Logo" class="img-fluid" style="max-height:40px;max-width:120px;">
        </div>
        <button class="sidebar-close d-lg-none" id="sidebar-close" aria-label="Close sidebar">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <div class="sidebar-menu-wrapper">
        <ul class="sidebar-menu">
            <li class="menu-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/dashboard.php" class="menu-link">
                    <i class="fas fa-tachometer-alt"></i>
                    <span class="menu-text">Dashboard</span>
                </a>
            </li>
            
            <?php if (isSuperAdmin()): ?>
            <li class="menu-item <?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/users.php" class="menu-link">
                    <i class="fas fa-user-shield"></i>
                    <span class="menu-text">Users</span>
                </a>
            </li>
            <?php endif; ?>
            
            <li class="menu-item <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/settings.php" class="menu-link">
                    <i class="fas fa-cog"></i>
                    <span class="menu-text">Settings</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo $current_page == 'section-visibility.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/section-visibility.php" class="menu-link">
                    <i class="fas fa-eye"></i>
                    <span class="menu-text">Section Visibility</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo $current_page == 'logo-manager.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/logo-manager.php" class="menu-link">
                    <i class="fas fa-image"></i>
                    <span class="menu-text">Logos</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo in_array($current_page, ['seo.php', 'seo-settings.php', 'static-pages-seo.php']) ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/static-pages-seo.php" class="menu-link">
                    <i class="fas fa-search"></i>
                    <span class="menu-text">SEO</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo $current_page == 'menus.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/menus.php" class="menu-link">
                    <i class="fas fa-bars"></i>
                    <span class="menu-text">Menus</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo in_array($current_page, ['services.php', 'service-edit.php']) ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/services.php" class="menu-link">
                    <i class="fas fa-concierge-bell"></i>
                    <span class="menu-text">Services</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo $current_page == 'grid-items.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/grid-items.php" class="menu-link">
                    <i class="fas fa-th-large"></i>
                    <span class="menu-text">Grid Items</span>
                </a>
            </li>

            <li class="menu-item <?php echo $current_page == 'service-features.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/service-features.php" class="menu-link">
                    <i class="fas fa-star"></i>
                    <span class="menu-text">Service Features</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo in_array($current_page, ['blogs.php', 'blog-edit.php']) ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/blogs.php" class="menu-link">
                    <i class="fas fa-blog"></i>
                    <span class="menu-text">Blogs</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo in_array($current_page, ['portfolio.php', 'portfolio-edit.php']) ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/portfolio.php" class="menu-link">
                    <i class="fas fa-briefcase"></i>
                    <span class="menu-text">Portfolio</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo $current_page == 'testimonials.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/testimonials.php" class="menu-link">
                    <i class="fas fa-comments"></i>
                    <span class="menu-text">Testimonials</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo $current_page == 'faqs.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/faqs.php" class="menu-link">
                    <i class="fas fa-question-circle"></i>
                    <span class="menu-text">FAQs</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo $current_page == 'team.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/team.php" class="menu-link">
                    <i class="fas fa-users"></i>
                    <span class="menu-text">Team</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo in_array($current_page, ['careers.php', 'resumes.php']) ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/careers.php" class="menu-link">
                    <i class="fas fa-briefcase"></i>
                    <span class="menu-text">Careers</span>
                </a>
            </li>
            
            <li class="menu-item <?php echo $current_page == 'contact-messages.php' ? 'active' : ''; ?>">
                <a href="<?php echo ADMIN_URL; ?>/contact-messages.php" class="menu-link">
                    <i class="fas fa-envelope"></i>
                    <span class="menu-text">Messages</span>
                    <span class="badge bg-danger ms-auto" id="unread-count" style="display: none;">0</span>
                </a>
            </li>
        </ul>
    </div>
    
    <div class="sidebar-footer">
        <a href="<?php echo BASE_URL; ?>" target="_blank" class="btn w-100 mb-2" style="background: var(--primary-color); color: #fff; border: none;">
            <i class="fas fa-external-link-alt me-2"></i> <span class="menu-text">View Site</span>
        </a>
        <a href="<?php echo ADMIN_URL; ?>/logout.php" class="btn w-100" style="background: var(--secondary-color); color: #fff; border: none;">
            <i class="fas fa-sign-out-alt me-2"></i> <span class="menu-text">Logout</span>
        </a>
    </div>
</nav>
