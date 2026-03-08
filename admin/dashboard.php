<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';



requireAdminLogin();

$current_page = 'dashboard.php';

function getAdminPageTitle() {
    return "Dashboard";
}

// Get counts for dashboard
$db = getDB();

// Get services count
$services_count = 0;
try {
    $result = $db->query("SELECT COUNT(*) as count FROM services");
    if ($result) {
        $services_count = $result->fetch_assoc()['count'];
    }
} catch (Exception $e) {
    $services_count = 0;
}

// Get blogs count
$blogs_count = 0;
try {
    $result = $db->query("SELECT COUNT(*) as count FROM blogs");
    if ($result) {
        $blogs_count = $result->fetch_assoc()['count'];
    }
} catch (Exception $e) {
    $blogs_count = 0;
}

// Get portfolio count
$portfolio_count = 0;
try {
    $result = $db->query("SELECT COUNT(*) as count FROM portfolio");
    if ($result) {
        $portfolio_count = $result->fetch_assoc()['count'];
    }
} catch (Exception $e) {
    $portfolio_count = 0;
}

// Get unread messages count
$unread_messages = 0;
try {
    $result = $db->query("SELECT COUNT(*) as count FROM contact_messages WHERE is_read = 0");
    if ($result) {
        $unread_messages = $result->fetch_assoc()['count'];
    }
} catch (Exception $e) {
    $unread_messages = 0;
}

// Get total messages count
$total_messages = 0;
try {
    $result = $db->query("SELECT COUNT(*) as count FROM contact_messages");
    if ($result) {
        $total_messages = $result->fetch_assoc()['count'];
    }
} catch (Exception $e) {
    $total_messages = 0;
}

// Get recent messages
$recent_messages = [];
try {
    $result = $db->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recent_messages[] = $row;
        }
    }
} catch (Exception $e) {
    $recent_messages = [];
}

// Get slider images count
require_once '../modules/slider-images.php';
$slider_images_count = count(getAllSliderImages());

// Get careers count
$vacancies_count = 0;
try {
    $result = $db->query("SELECT COUNT(*) as count FROM vacancies");
    if ($result) {
        $vacancies_count = $result->fetch_assoc()['count'];
    }
} catch (Exception $e) {
    $vacancies_count = 0;
}

// Get new applications count
$new_applications = 0;
try {
    $result = $db->query("SELECT COUNT(*) as count FROM resumes WHERE status = 'new'");
    if ($result) {
        $new_applications = $result->fetch_assoc()['count'];
    }
} catch (Exception $e) {
    $new_applications = 0;
}

// Get user counts (superadmin only)
$total_users = 0;
$superadmins_count = 0;
$admins_count = 0;
$editors_count = 0;
$active_users = 0;
if (isSuperAdmin()) {
    try {
        $result = $db->query("SELECT COUNT(*) as count FROM users");
        if ($result) {
            $total_users = $result->fetch_assoc()['count'];
        }
        
        $result = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'superadmin'");
        if ($result) {
            $superadmins_count = $result->fetch_assoc()['count'];
        }
        
        $result = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
        if ($result) {
            $admins_count = $result->fetch_assoc()['count'];
        }
        
        $result = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'editor'");
        if ($result) {
            $editors_count = $result->fetch_assoc()['count'];
        }
        
        $result = $db->query("SELECT COUNT(*) as count FROM users WHERE status = 1");
        if ($result) {
            $active_users = $result->fetch_assoc()['count'];
        }
    } catch (Exception $e) {
        $total_users = 0;
        $superadmins_count = 0;
        $admins_count = 0;
        $editors_count = 0;
        $active_users = 0;
    }
}

// Get recent applications
$recent_applications = [];
try {
    $result = $db->query("SELECT r.*, v.title as vacancy_title FROM resumes r LEFT JOIN vacancies v ON r.vacancy_id = v.id ORDER BY r.created_at DESC LIMIT 5");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recent_applications[] = $row;
        }
    }
} catch (Exception $e) {
    $recent_applications = [];
}

// Get system info
$php_version = phpversion();
$server_software = $_SERVER['SERVER_SOFTWARE'];
$db_host = DB_HOST;

include '../layout/admin/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col">
                <h1 class="page-title">Dashboard Overview</h1>
                <p class="text-muted mb-0">Welcome back, <strong><?php echo htmlspecialchars($_SESSION['admin_username']); ?></strong>! Here's what's happening with your site.</p>
            </div>
            <div class="col-auto">
                <div class="date-display">
                    <i class="fas fa-calendar-alt me-2"></i>
                    <span><?php echo date('l, F j, Y'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-4 col-md-6">
            <div class="stat-card primary card-hover">
                <div class="stat-icon primary">
                    <i class="fas fa-concierge-bell"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $services_count; ?></h3>
                    <p>Services</p>
                </div>
                <a href="services.php" class="stat-link" title="View Services">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="stat-card primary card-hover">
                <div class="stat-icon primary">
                    <i class="fas fa-blog"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $blogs_count; ?></h3>
                    <p>Blog Posts</p>
                </div>
                <a href="blogs.php" class="stat-link" title="View Blogs">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="stat-card primary card-hover">
                <div class="stat-icon primary">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $portfolio_count; ?></h3>
                    <p>Portfolio</p>
                </div>
                <a href="portfolio.php" class="stat-link" title="View Portfolio">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="stat-card primary card-hover">
                <div class="stat-icon primary">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $vacancies_count; ?></h3>
                    <p>Vacancies</p>
                </div>
                <a href="careers.php" class="stat-link" title="View Vacancies">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="stat-card primary card-hover">
                <div class="stat-icon primary">
                    <i class="fas fa-envelope-open-text"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $new_applications; ?></h3>
                    <p>New Applications</p>
                </div>
                <a href="resumes.php" class="stat-link" title="View Applications">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="stat-card primary card-hover">
                <div class="stat-icon primary">
                    <i class="fas fa-images"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $slider_images_count; ?></h3>
                    <p>Slider Images</p>
                </div>
                <a href="slider-images.php" class="stat-link" title="View Sliders">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="stat-card primary card-hover">
                <div class="stat-icon primary">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $unread_messages; ?></h3>
                    <p>Unread Messages</p>
                </div>
                <a href="contact-messages.php" class="stat-link" title="View Messages">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        
        <?php if (isSuperAdmin()): ?>
        <div class="col-xl-4 col-md-6">
            <div class="stat-card primary card-hover">
                <div class="stat-icon primary">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $total_users; ?></h3>
                    <p>Admin Users</p>
                </div>
                <a href="users.php" class="stat-link" title="Manage Users">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Main Content -->
    <div class="row g-4">
        <!-- Recent Messages -->
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-envelope-open-text me-2" style="color: var(--primary-color);"></i>
                        <h5 class="card-title mb-0">Recent Messages</h5>
                    </div>
                    <?php if (!empty($recent_messages)): ?>
                        <span class="badge" style="background-color: var(--primary-color);"><?php echo count($recent_messages); ?> Recent</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_messages)): ?>
                        <div class="empty-state">
                            <i class="fas fa-envelope-open-text mb-3"></i>
                            <p class="mb-0">No messages yet. When visitors contact you, their messages will appear here.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle table-card-view">
                                <thead>
                                    <tr>
                                        <th data-sort="number">#</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Subject</th>
                                        <th data-sort="date">Date</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $serial = 1; foreach ($recent_messages as $message): ?>
                                        <tr class="<?php echo $message['is_read'] ? '' : 'unread'; ?>">
                                            <td data-label="#"><?php echo $serial++; ?></td>
                                            <td data-label="Name">
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-2">
                                                        <div class="avatar-title bg-light text-dark rounded">
                                                            <?php echo strtoupper(substr($message['first_name'], 0, 1)); ?>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($message['first_name'] . ' ' . $message['last_name']); ?></strong>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Email"><?php echo htmlspecialchars($message['email']); ?></td>
                                            <td data-label="Subject"><?php echo htmlspecialchars($message['service']); ?></td>
                                            <td data-label="Date">
                                                <small class="text-muted"><?php echo formatDate($message['created_at'], 'M j, Y'); ?></small>
                                            </td>
                                            <td data-label="Status">
                                                <?php if ($message['is_read']): ?>
                                                    <span class="badge" style="background-color: var(--primary-color);">Read</span>
                                                <?php else: ?>
                                                    <span class="badge" style="background-color: var(--primary-color);">Unread</span>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Action">
                                                <a href="contact-messages.php?view=<?php echo $message['id']; ?>" 
                                                   class="btn btn-sm" style="background-color: var(--primary-color); color: #fff;" title="View Message">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="contact-messages.php" class="btn" style="background-color: var(--primary-color); color: #fff; border-color: var(--primary-color);">View All Messages</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions & System Info -->
        <div class="col-xl-4">
            <!-- Quick Actions -->
            <div class="card mb-4">
                <div class="card-header d-flex align-items-center">
                    <i class="fas fa-bolt me-2" style="color: var(--primary-color);"></i>
                    <h5 class="card-title mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-3">
                        <a href="services.php?action=create" class="quick-action-btn text-start">
                            <i class="fas fa-plus-circle me-3" style="color: var(--primary-color);"></i> Add New Service
                        </a>
                        <a href="blogs.php?action=create" class="quick-action-btn text-start">
                            <i class="fas fa-plus-circle me-3" style="color: var(--primary-color);"></i> Add New Blog Post
                        </a>
                        <a href="portfolio.php?action=create" class="quick-action-btn text-start">
                            <i class="fas fa-plus-circle me-3" style="color: var(--primary-color);"></i> Add Portfolio Item
                        </a>
                        <a href="slider-images.php" class="quick-action-btn text-start">
                            <i class="fas fa-images me-3" style="color: var(--primary-color);"></i> Manage Slider Images
                        </a>
                        <a href="settings.php" class="quick-action-btn text-start">
                            <i class="fas fa-cog me-3" style="color: var(--primary-color);"></i> Update Settings
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- System Info -->
            
                <div class="card-header d-flex align-items-center justify-content-between">
                    
                    <button class="btn btn-sm" style="background-color: var(--primary-color); color: #fff; border: none;" data-bs-toggle="modal" data-bs-target="#systemInfoModal">
                        <i class="fas fa-expand me-1"></i> System Information
                    </button>
                </div>
                
           
        </div>
    </div>
</div>

<!-- System Information Modal -->
<div class="modal fade" id="systemInfoModal" tabindex="-1" aria-labelledby="systemInfoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--primary-color); color: #fff;">
                <h5 class="modal-title" id="systemInfoModalLabel">
                    <i class="fas fa-server me-2"></i>System Information
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="system-info-grid">
                    <div class="system-info-item">
                        <div class="system-info-icon" style="background: rgba(247, 23, 53, 0.1); color: var(--primary-color);">
                            <i class="fab fa-php"></i>
                        </div>
                        <div class="system-info-content">
                            <span class="text-muted d-block">PHP Version</span>
                            <span class="fw-bold"><?php echo $php_version; ?></span>
                        </div>
                    </div>
                    <div class="system-info-item">
                        <div class="system-info-icon" style="background: rgba(247, 23, 53, 0.1); color: var(--primary-color);">
                            <i class="fas fa-server"></i>
                        </div>
                        <div class="system-info-content">
                            <span class="text-muted d-block">Server Software</span>
                            <span class="fw-bold" title="<?php echo htmlspecialchars($server_software); ?>">
                                <?php echo htmlspecialchars($server_software); ?>
                            </span>
                        </div>
                    </div>
                    <div class="system-info-item">
                        <div class="system-info-icon" style="background: rgba(247, 23, 53, 0.1); color: var(--primary-color);">
                            <i class="fas fa-database"></i>
                        </div>
                        <div class="system-info-content">
                            <span class="text-muted d-block">Database Status</span>
                            <span class="fw-bold"><span class="badge" style="background-color: var(--primary-color);">Connected</span></span>
                        </div>
                    </div>
                    <div class="system-info-item">
                        <div class="system-info-icon" style="background: rgba(247, 23, 53, 0.1); color: var(--primary-color);">
                            <i class="fas fa-server"></i>
                        </div>
                        <div class="system-info-content">
                            <span class="text-muted d-block">Database Host</span>
                            <span class="fw-bold"><?php echo htmlspecialchars($db_host); ?></span>
                        </div>
                    </div>
                    <div class="system-info-item">
                        <div class="system-info-icon" style="background: rgba(247, 23, 53, 0.1); color: var(--primary-color);">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="system-info-content">
                            <span class="text-muted d-block">Server Time</span>
                            <span class="fw-bold"><?php echo date('l, F j, Y - g:i A'); ?></span>
                        </div>
                    </div>
                    <div class="system-info-item">
                        <div class="system-info-icon" style="background: rgba(247, 23, 53, 0.1); color: var(--primary-color);">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="system-info-content">
                            <span class="text-muted d-block">Last Login</span>
                            <span class="fw-bold">
                                <?php 
                                try {
                                    $result = $db->query("SELECT last_login FROM users WHERE id = " . intval($_SESSION['admin_id']));
                                    if ($result && ($row = $result->fetch_assoc()) && $row['last_login']) {
                                        echo formatDate($row['last_login'], 'M j, Y - g:i A');
                                    } else {
                                        echo 'First Login';
                                    }
                                } catch (Exception $e) {
                                    echo 'Unknown';
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    <div class="system-info-item">
                        <div class="system-info-icon" style="background: rgba(247, 23, 53, 0.1); color: var(--primary-color);">
                            <i class="fas fa-globe"></i>
                        </div>
                        <div class="system-info-content">
                            <span class="text-muted d-block">Website URL</span>
                            <span class="fw-bold"><?php echo BASE_URL; ?></span>
                        </div>
                    </div>
                    <div class="system-info-item">
                        <div class="system-info-icon" style="background: rgba(247, 23, 53, 0.1); color: var(--primary-color);">
                            <i class="fas fa-folder"></i>
                        </div>
                        <div class="system-info-content">
                            <span class="text-muted d-block">Document Root</span>
                            <span class="fw-bold" title="<?php echo $_SERVER['DOCUMENT_ROOT']; ?>">
                                <?php echo htmlspecialchars(substr($_SERVER['DOCUMENT_ROOT'], 0, 40)) . '...'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" style="background-color: var(--primary-color); color: #fff; border: none;" data-bs-dismiss="modal">
                    <i class="fas fa-check me-1"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../layout/admin/footer.php'; ?>
