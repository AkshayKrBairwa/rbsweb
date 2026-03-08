<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';

requireAdminLogin();

$db = getDB();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_settings') {
        // Save sitemap settings
        $sitemap_settings = [
            'sitemap_home_changefreq' => cleanInput($_POST['sitemap_home_changefreq'] ?? 'daily'),
            'sitemap_home_priority' => cleanInput($_POST['sitemap_home_priority'] ?? '1.0'),
            'sitemap_service_changefreq' => cleanInput($_POST['sitemap_service_changefreq'] ?? 'weekly'),
            'sitemap_service_priority' => cleanInput($_POST['sitemap_service_priority'] ?? '0.9'),
            'sitemap_blog_changefreq' => cleanInput($_POST['sitemap_blog_changefreq'] ?? 'weekly'),
            'sitemap_blog_priority' => cleanInput($_POST['sitemap_blog_priority'] ?? '0.8'),
            'sitemap_portfolio_changefreq' => cleanInput($_POST['sitemap_portfolio_changefreq'] ?? 'weekly'),
            'sitemap_portfolio_priority' => cleanInput($_POST['sitemap_portfolio_priority'] ?? '0.8'),
            'sitemap_include_images' => isset($_POST['sitemap_include_images']) ? 1 : 0,
            'sitemap_cache_enabled' => isset($_POST['sitemap_cache_enabled']) ? 1 : 0,
            'sitemap_cache_time' => intval($_POST['sitemap_cache_time'] ?? 24),
            'sitemap_mode' => cleanInput($_POST['sitemap_mode'] ?? 'dynamic'),
        ];
        
        foreach ($sitemap_settings as $key => $value) {
            updateSeoSetting($key, $value);
        }
        
        // Save robots.txt settings
        $robots_settings = [
            'robots_user_agent' => cleanInput($_POST['robots_user_agent'] ?? '*'),
            'robots_allow' => cleanInput($_POST['robots_allow'] ?? ''),
            'robots_disallow' => cleanInput($_POST['robots_disallow'] ?? ''),
            'robots_sitemap_url' => cleanInput($_POST['robots_sitemap_url'] ?? BASE_URL . '/sitemap.xml'),
            'robots_crawl_delay' => cleanInput($_POST['robots_crawl_delay'] ?? ''),
            'robots_custom_content' => $_POST['robots_custom_content'] ?? '',
        ];
        
        foreach ($robots_settings as $key => $value) {
            updateSeoSetting($key, $value);
        }
        
        $message = 'SEO settings saved successfully!';
    }
    
    elseif ($action === 'upload_sitemap') {
        // Handle static sitemap upload
        if (isset($_FILES['sitemap_file']) && $_FILES['sitemap_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['sitemap_file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if ($ext === 'xml') {
                $uploadDir = dirname(__DIR__) . '/seo/';
                $targetPath = $uploadDir . 'sitemap-static.xml';
                
                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    updateSeoSetting('sitemap_mode', 'static');
                    $message = 'Static sitemap uploaded successfully!';
                } else {
                    $error = 'Failed to upload sitemap file.';
                }
            } else {
                $error = 'Please upload a valid XML file.';
            }
        } else {
            $error = 'No file uploaded or upload error occurred.';
        }
    }
    
    elseif ($action === 'regenerate_sitemap') {
        // Clear sitemap cache by deleting cache file if exists
        $cacheFile = dirname(__DIR__) . '/seo/sitemap-cache.xml';
        if (file_exists($cacheFile)) {
            unlink($cacheFile);
        }
        $message = 'Sitemap cache cleared. Next access will generate fresh sitemap.';
    }
    
    elseif ($action === 'save_static_sitemap') {
        // Save static sitemap XML
        $static_sitemap_content = $_POST['static_sitemap_content'] ?? '';
        $sitemap_path = dirname(__DIR__) . '/seo/sitemap-static.xml';
        
        if (file_put_contents($sitemap_path, $static_sitemap_content)) {
            updateSeoSetting('sitemap_mode', 'static');
            $message = 'Static sitemap saved successfully!';
        } else {
            $error = 'Failed to save static sitemap.';
        }
    }
    
    elseif ($action === 'save_robots_txt') {
        // Save robots.txt content
        $robots_content = $_POST['robots_content'] ?? '';
        $robots_path = dirname(__DIR__) . '/seo/robots.txt';
        
        if (file_put_contents($robots_path, $robots_content)) {
            $message = 'Robots.txt saved successfully!';
        } else {
            $error = 'Failed to save robots.txt.';
        }
    }
    
    elseif ($action === 'save_htaccess') {
        // Save custom .htaccess rules
        $htaccess_content = $_POST['htaccess_content'] ?? '';
        $htaccess_path = dirname(__DIR__) . '/.htaccess';
        
        // Backup current .htaccess
        if (file_exists($htaccess_path)) {
            copy($htaccess_path, dirname(__DIR__) . '/.htaccess.backup.' . date('YmdHis'));
        }
        
        // Only save custom rules section, keep the original header
        $original_content = file_get_contents($htaccess_path);
        
        // Find and replace custom rules section
        if (preg_match('/# BEGIN CUSTOM RULES.*# END CUSTOM RULES/s', $original_content, $matches)) {
            $new_content = preg_replace('/# BEGIN CUSTOM RULES.*# END CUSTOM RULES/s', $htaccess_content, $original_content);
        } else {
            $new_content = $original_content . "\n\n# BEGIN CUSTOM RULES\n" . $htaccess_content . "\n# END CUSTOM RULES";
        }
        
        if (file_put_contents($htaccess_path, $new_content)) {
            $message = '.htaccess custom rules saved successfully!';
        } else {
            $error = 'Failed to save .htaccess rules.';
        }
    }
    
    elseif ($action === 'save_verification') {
        // Save site verification settings
        $verification_settings = [
            'google_site_verification' => cleanInput($_POST['google_site_verification'] ?? ''),
            'bing_site_verification' => cleanInput($_POST['bing_site_verification'] ?? ''),
        ];
        
        foreach ($verification_settings as $key => $value) {
            updateSeoSetting($key, $value);
        }
        
        $message = 'Site verification settings saved successfully!';
    }
}

// Get current settings
$settings = [
    'sitemap_home_changefreq' => getSetting('sitemap_home_changefreq') ?: 'daily',
    'sitemap_home_priority' => getSetting('sitemap_home_priority') ?: '1.0',
    'sitemap_service_changefreq' => getSetting('sitemap_service_changefreq') ?: 'weekly',
    'sitemap_service_priority' => getSetting('sitemap_service_priority') ?: '0.9',
    'sitemap_blog_changefreq' => getSetting('sitemap_blog_changefreq') ?: 'weekly',
    'sitemap_blog_priority' => getSetting('sitemap_blog_priority') ?: '0.8',
    'sitemap_portfolio_changefreq' => getSetting('sitemap_portfolio_changefreq') ?: 'weekly',
    'sitemap_portfolio_priority' => getSetting('sitemap_portfolio_priority') ?: '0.8',
    'sitemap_include_images' => getSetting('sitemap_include_images') ?: 0,
    'sitemap_cache_enabled' => getSetting('sitemap_cache_enabled') ?: 0,
    'sitemap_cache_time' => getSetting('sitemap_cache_time') ?: 24,
    'sitemap_mode' => getSetting('sitemap_mode') ?: 'dynamic',
    'robots_user_agent' => getSetting('robots_user_agent') ?: '*',
    'robots_allow' => getSetting('robots_allow') ?: '',
    'robots_disallow' => getSetting('robots_disallow') ?: '/admin /assets/, //, /ajax/,layout/, /modules/, /seo/, /app/',
    'robots_sitemap_url' => getSetting('robots_sitemap_url') ?: BASE_URL . '/sitemap.xml',
    'robots_crawl_delay' => getSetting('robots_crawl_delay') ?: '',
    'robots_custom_content' => getSetting('robots_custom_content') ?: '',
    'google_site_verification' => getSetting('google_site_verification') ?: '',
    'bing_site_verification' => getSetting('bing_site_verification') ?: '',
];

// Get static sitemap content if exists
$static_sitemap_path = dirname(__DIR__) . '/seo/sitemap-static.xml';
$static_sitemap_content = file_exists($static_sitemap_path) ? file_get_contents($static_sitemap_path) : '';

// Get robots.txt content
$robots_path = dirname(__DIR__) . '/robots.txt';
$robots_content = file_exists($robots_path) ? file_get_contents($robots_path) : '';

// Get .htaccess content
$htaccess_path = dirname(__DIR__) . '/.htaccess';
$htaccess_content = file_exists($htaccess_path) ? file_get_contents($htaccess_path) : '';

// Extract custom rules from .htaccess
$custom_rules = '';
if (preg_match('/# BEGIN CUSTOM RULES\n(.*?)\n# END CUSTOM RULES/s', $htaccess_content, $matches)) {
    $custom_rules = trim($matches[1]);
}

include '../layout/admin/header.php';

$current_page = 'seo-settings.php';
$page_title = 'SEO Settings';
?>

<style>
/* SEO Settings Responsive Styles */
.seo-settings-wrapper {
    background: #f8f9fa;
    min-height: calc(100vh - 100px);
    padding: 20px 0;
}

/* Page Header */
.page-header {
    background: linear-gradient(135deg, #f71735 0%, #d6142f 100%);
    color: white;
    padding: 25px 30px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(247, 23, 53, 0.3);
}

.page-header .page-title {
    font-size: 1.75rem;
    font-weight: 700;
    margin: 0;
}

.page-header .btn {
    font-weight: 500;
    padding: 8px 20px;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.page-header .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

/* Tab Navigation */
.seo-tabs-wrapper {
    background: white;
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
}

.nav-tabs.seo-nav-tabs {
    border: none;
    gap: 5px;
}

.nav-tabs.seo-nav-tabs .nav-link {
    border: none;
    border-radius: 10px;
    padding: 12px 20px;
    font-weight: 500;
    color: #6c757d;
    background: #f8f9fa;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}

.nav-tabs.seo-nav-tabs .nav-link:hover {
    background: #e9ecef;
    color: #495057;
}

.nav-tabs.seo-nav-tabs .nav-link.active {
    background: linear-gradient(135deg, #f71735 0%, #d6142f 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(247, 23, 53, 0.4);
}

.nav-tabs.seo-nav-tabs .nav-link i {
    font-size: 1.1rem;
}

/* Tab Content */
.tab-content.seo-tab-content {
    background: white;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
}

.tab-pane.seo-tab-pane {
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Cards */
.seo-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    overflow: hidden;
}

.seo-card:hover {
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.seo-card .card-header {
    padding: 15px 20px;
    font-weight: 600;
    font-size: 1rem;
    border: none;
}

.seo-card .card-body {
    padding: 20px;
}

/* Form Controls */
.form-label {
    font-weight: 500;
    color: #495057;
    margin-bottom: 8px;
}

.form-control, .form-select {
    border-radius: 8px;
    padding: 10px 15px;
    border: 1px solid #dee2e6;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: #f71735;
    box-shadow: 0 0 0 3px rgba(247, 23, 53, 0.1);
}

.form-check-input:checked {
    background-color: #f71735;
    border-color: #f71735;
}

.form-check-label {
    font-weight: 400;
}

/* Buttons */
.btn {
    border-radius: 8px;
    padding: 10px 20px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.btn-primary {
    background: linear-gradient(135deg, #f71735 0%, #d6142f 100%);
    border: none;
}

.btn-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border: none;
}

.btn-info {
    background: linear-gradient(135deg, #17a2b8 0%, #6610f2 100%);
    border: none;
}

.btn-dark {
    background: linear-gradient(135deg, #343a40 0%, #212529 100%);
    border: none;
}

/* Section Headers */
.section-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: #495057;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #e9ecef;
}

.subsection-title {
    font-size: 0.9rem;
    font-weight: 600;
    color: #6c757d;
    margin: 20px 0 15px;
    padding-bottom: 8px;
    border-bottom: 1px solid #e9ecef;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Editor Textarea */
.editor-textarea {
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', 'Consolas', monospace;
    font-size: 13px;
    border-radius: 8px;
    min-height: 300px;
    resize: vertical;
}

/* Accordion */
.accordion-button:not(.collapsed) {
    background: linear-gradient(135deg, #f71735 0%, #d6142f 100%);
    color: white;
    box-shadow: none;
}

.accordion-button:focus {
    box-shadow: none;
    border-color: #f71735;
}

/* Quick Links Cards */
.quick-link-card {
    border-radius: 10px;
    transition: all 0.3s ease;
    text-decoration: none;
}

.quick-link-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
}

/* Responsive Adjustments */
@media (max-width: 992px) {
    .nav-tabs.seo-nav-tabs .nav-link {
        padding: 10px 15px;
        font-size: 0.9rem;
    }
    
    .nav-tabs.seo-nav-tabs .nav-link i {
        font-size: 1rem;
    }
}

@media (max-width: 768px) {
    .seo-settings-wrapper {
        padding: 15px;
    }
    
    .page-header {
        padding: 20px;
        text-align: center;
    }
    
    .page-header .d-flex {
        flex-direction: column;
        gap: 15px;
    }
    
    .page-header .btn {
        width: 100%;
    }
    
    .seo-tabs-wrapper {
        padding: 10px;
    }
    
    .nav-tabs.seo-nav-tabs {
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .nav-tabs.seo-nav-tabs .nav-link {
        flex: 1 1 45%;
        justify-content: center;
        padding: 12px 10px;
        font-size: 0.85rem;
    }
    
    .tab-content.seo-tab-content {
        padding: 15px;
    }
    
    .seo-card {
        margin-bottom: 20px;
    }
    
    .d-flex.gap-2 {
        flex-wrap: wrap;
    }
    
    .d-flex.gap-2 .btn {
        flex: 1 1 100%;
        margin-bottom: 10px;
    }
    
    .quick-links .col-md-3 {
        margin-bottom: 15px;
    }
    
    .quick-links .btn {
        padding: 12px 15px;
    }
}

@media (max-width: 576px) {
    .nav-tabs.seo-nav-tabs .nav-link {
        flex: 1 1 100%;
    }
    
    .row.mb-3 > div {
        margin-bottom: 15px;
    }
}

/* Alerts */
.alert {
    border-radius: 10px;
    border: none;
    padding: 15px 20px;
}

.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
}

.alert-danger {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
}

/* Mode Toggle */
.mode-toggle {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 15px;
    margin-bottom: 20px;
}

.mode-toggle .form-check {
    padding: 10px 15px;
    border-radius: 8px;
    margin: 0;
    transition: all 0.3s ease;
}

.mode-toggle .form-check:hover {
    background: #e9ecef;
}

/* Stats Badge */
.stats-badge {
    background: linear-gradient(135deg, #f71735 0%, #d6142f 100%);
    color: white;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 500;
}

/* Copy Button */
.copy-btn {
    transition: all 0.3s ease;
}

.copy-btn:hover {
    transform: scale(1.05);
}

/* Icon preview */
.icon-preview {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

/* Empty state */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #6c757d;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 15px;
    opacity: 0.5;
}
</style>

<div class="seo-settings-wrapper">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div>
                <h1 class="page-title"><i class="fas fa-search-dollar me-2"></i>SEO Settings</h1>
                <p class="mb-0 mt-2 opacity-75">Manage your website's search engine optimization settings</p>
            </div>
            <a href="seo.php" class="btn btn-light">
                <i class="fas fa-arrow-left me-2"></i> Back to SEO Management
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (!empty($message)): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Tabs Navigation -->
    <div class="seo-tabs-wrapper">
        <ul class="nav nav-tabs seo-nav-tabs mb-0" id="seoTabs" role="tablist">

            <li class="nav-item" role="presentation">
                <button class="nav-link" id="verification-tab" data-bs-toggle="tab" data-bs-target="#verification" type="button" role="tab">
                    <i class="fas fa-check-circle"></i><span class="d-sm-inline">Site Verification</span>
                </button>
            </li>
        </ul>
    </div>

    <!-- Tab Content -->
    <div class="tab-content seo-tab-content" id="seoTabsContent">
        
        <!-- Sitemap Tab -->
        <div class="tab-pane seo-tab-pane fade show active" id="sitemap" role="tabpanel">
            <div class="row g-4">
            <!-- Sitemap Configuration -->
            <div class="col-lg-6">
                <div class="card seo-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-sliders-h me-2"></i>Configuration</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="?">
                            <input type="hidden" name="action" value="save_settings">
                            
                            <!-- Sitemap Mode -->
                            <div class="mode-toggle mb-4">
                                <label class="form-label fw-bold mb-3"><i class="fas fa-toggle-on me-2"></i>Sitemap Mode</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="form-check p-3 border rounded <?php echo ($settings['sitemap_mode'] === 'dynamic') ? 'bg-light border-primary' : ''; ?>">
                                            <input class="form-check-input" type="radio" name="sitemap_mode" id="mode_dynamic" value="dynamic" <?php echo ($settings['sitemap_mode'] === 'dynamic') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="mode_dynamic">
                                                <strong><i class="fas fa-bolt me-1"></i> Dynamic</strong>
                                                <br><small class="text-muted">Auto-generates from database</small>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-check p-3 border rounded <?php echo ($settings['sitemap_mode'] === 'static') ? 'bg-light border-primary' : ''; ?>">
                                            <input class="form-check-input" type="radio" name="sitemap_mode" id="mode_static" value="static" <?php echo ($settings['sitemap_mode'] === 'static') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="mode_static">
                                                <strong><i class="fas fa-file-code me-1"></i> Static</strong>
                                                <br><small class="text-muted">Use custom XML file</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="subsection-title"><i class="fas fa-home me-2"></i>Homepage</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="sitemap_home_changefreq" class="form-label">Change Frequency</label>
                                    <select class="form-select" id="sitemap_home_changefreq" name="sitemap_home_changefreq">
                                        <?php foreach (['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'] as $freq): ?>
                                            <option value="<?php echo $freq; ?>" <?php echo ($settings['sitemap_home_changefreq'] === $freq) ? 'selected' : ''; ?>><?php echo ucfirst($freq); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="sitemap_home_priority" class="form-label">Priority</label>
                                    <select class="form-select" id="sitemap_home_priority" name="sitemap_home_priority">
                                        <?php for ($i = 10; $i <= 100; $i += 5): ?>
                                            <option value="<?php echo $i / 100; ?>" <?php echo ($settings['sitemap_home_priority'] == $i / 100) ? 'selected' : ''; ?>><?php echo $i / 100; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <h6 class="subsection-title"><i class="fas fa-concierge-bell me-2"></i>Services</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="sitemap_service_changefreq" class="form-label">Change Frequency</label>
                                    <select class="form-select" id="sitemap_service_changefreq" name="sitemap_service_changefreq">
                                        <?php foreach (['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'] as $freq): ?>
                                            <option value="<?php echo $freq; ?>" <?php echo ($settings['sitemap_service_changefreq'] === $freq) ? 'selected' : ''; ?>><?php echo ucfirst($freq); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="sitemap_service_priority" class="form-label">Priority</label>
                                    <select class="form-select" id="sitemap_service_priority" name="sitemap_service_priority">
                                        <?php for ($i = 10; $i <= 100; $i += 5): ?>
                                            <option value="<?php echo $i / 100; ?>" <?php echo ($settings['sitemap_service_priority'] == $i / 100) ? 'selected' : ''; ?>><?php echo $i / 100; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <h6 class="subsection-title"><i class="fas fa-blog me-2"></i>Blog Posts</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="sitemap_blog_changefreq" class="form-label">Change Frequency</label>
                                    <select class="form-select" id="sitemap_blog_changefreq" name="sitemap_blog_changefreq">
                                        <?php foreach (['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'] as $freq): ?>
                                            <option value="<?php echo $freq; ?>" <?php echo ($settings['sitemap_blog_changefreq'] === $freq) ? 'selected' : ''; ?>><?php echo ucfirst($freq); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="sitemap_blog_priority" class="form-label">Priority</label>
                                    <select class="form-select" id="sitemap_blog_priority" name="sitemap_blog_priority">
                                        <?php for ($i = 10; $i <= 100; $i += 5): ?>
                                            <option value="<?php echo $i / 100; ?>" <?php echo ($settings['sitemap_blog_priority'] == $i / 100) ? 'selected' : ''; ?>><?php echo $i / 100; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <h6 class="subsection-title"><i class="fas fa-briefcase me-2"></i>Portfolio</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="sitemap_portfolio_changefreq" class="form-label">Change Frequency</label>
                                    <select class="form-select" id="sitemap_portfolio_changefreq" name="sitemap_portfolio_changefreq">
                                        <?php foreach (['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'] as $freq): ?>
                                            <option value="<?php echo $freq; ?>" <?php echo ($settings['sitemap_portfolio_changefreq'] === $freq) ? 'selected' : ''; ?>><?php echo ucfirst($freq); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="sitemap_portfolio_priority" class="form-label">Priority</label>
                                    <select class="form-select" id="sitemap_portfolio_priority" name="sitemap_portfolio_priority">
                                        <?php for ($i = 10; $i <= 100; $i += 5): ?>
                                            <option value="<?php echo $i / 100; ?>" <?php echo ($settings['sitemap_portfolio_priority'] == $i / 100) ? 'selected' : ''; ?>><?php echo $i / 100; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="sitemap_include_images" name="sitemap_include_images" <?php echo $settings['sitemap_include_images'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="sitemap_include_images">Include images in sitemap</label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="sitemap_cache_enabled" name="sitemap_cache_enabled" <?php echo $settings['sitemap_cache_enabled'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="sitemap_cache_enabled">Enable sitemap caching</label>
                                </div>
                                <div class="cache-time-container" id="cache_time_container" style="display: <?php echo $settings['sitemap_cache_enabled'] ? 'block' : 'none' ?>">
                                    <label for="sitemap_cache_time" class="form-label">Cache Duration (hours)</label>
                                    <input type="number" class="form-control" id="sitemap_cache_time" name="sitemap_cache_time" value="<?php echo $settings['sitemap_cache_time']; ?>" min="1" max="168">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-save me-2"></i> Save Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Static Sitemap Editor -->
            <div class="col-lg-6">
                <div class="card seo-card">
                    <div class="card-header bg-info text-white d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                        <h5 class="mb-0"><i class="fas fa-code me-2"></i>Static Sitemap XML</h5>
                        <a href="<?php echo BASE_URL; ?>/sitemap.xml" target="_blank" class="btn btn-sm btn-light">
                            <i class="fas fa-external-link-alt me-1"></i> View Live
                        </a>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="?">
                            <input type="hidden" name="action" value="save_static_sitemap">
                            <div class="mb-3">
                                <label for="static_sitemap_content" class="form-label">Edit sitemap.xml content</label>
                                <textarea class="form-control editor-textarea" id="static_sitemap_content" name="static_sitemap_content" rows="15"><?php echo htmlspecialchars($static_sitemap_content); ?></textarea>
                                <small class="text-muted">Enter valid XML content. Leave empty to use dynamic sitemap.</small>
                            </div>
                            <div class="d-flex flex-column flex-sm-row gap-2 mb-3">
                                <button type="submit" class="btn btn-info flex-grow-1">
                                    <i class="fas fa-save me-2"></i> Save Static
                                </button>
                                <button type="submit" formaction="?action=regenerate_sitemap" class="btn btn-warning flex-grow-1">
                                    <i class="fas fa-sync me-2"></i> Generate Dynamic
                                </button>
                            </div>
                        </form>
                        
                        <hr>
                        
                        <form method="POST" action="?" enctype="multipart/form-data" class="mt-3">
                            <div class="mb-3">
                                <label for="sitemap_file" class="form-label">Or Upload XML File</label>
                                <input type="file" class="form-control" id="sitemap_file" name="sitemap_file" accept=".xml">
                            </div>
                            <button type="submit" class="btn btn-outline-info">
                                <i class="fas fa-upload me-2"></i> Upload
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Robots.txt Tab -->
        <div class="tab-pane seo-tab-pane fade" id="robots" role="tabpanel">
            <div class="row g-4">
            <!-- Robots.txt Settings -->
            <div class="col-lg-6">
                <div class="card seo-card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-robot me-2"></i>Configuration</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="?">
                            <input type="hidden" name="action" value="save_settings">
                            
                            <div class="mb-3">
                                <label for="robots_user_agent" class="form-label"><i class="fas fa-user me-1"></i> User-agent</label>
                                <input type="text" class="form-control" id="robots_user_agent" name="robots_user_agent" value="<?php echo htmlspecialchars($settings['robots_user_agent']); ?>" placeholder="*">
                                <small class="text-muted">Use * for all crawlers</small>
                            </div>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="robots_allow" class="form-label">Allow Paths</label>
                                    <textarea class="form-control" id="robots_allow" name="robots_allow" rows="3" placeholder="/"><?php echo htmlspecialchars($settings['robots_allow']); ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="robots_disallow" class="form-label">Disallow Paths</label>
                                    <textarea class="form-control" id="robots_disallow" name="robots_disallow" rows="3" placeholder="/admin/, /ajax/"><?php echo htmlspecialchars($settings['robots_disallow']); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-8">
                                    <label for="robots_sitemap_url" class="form-label"><i class="fas fa-link me-1"></i> Sitemap URL</label>
                                    <input type="url" class="form-control" id="robots_sitemap_url" name="robots_sitemap_url" value="<?php echo htmlspecialchars($settings['robots_sitemap_url']); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="robots_crawl_delay" class="form-label"><i class="fas fa-clock me-1"></i> Crawl-delay</label>
                                    <input type="number" class="form-control" id="robots_crawl_delay" name="robots_crawl_delay" value="<?php echo htmlspecialchars($settings['robots_crawl_delay']); ?>" placeholder="Leave empty">
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="robots_custom_content" class="form-label"><i class="fas fa-code me-1"></i> Custom Rules</label>
                                <textarea class="form-control font-monospace" id="robots_custom_content" name="robots_custom_content" rows="4" placeholder="# Custom rules"><?php echo htmlspecialchars($settings['robots_custom_content']); ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-success w-100">
                                <i class="fas fa-save me-2"></i> Save Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Robots.txt Editor -->
            <div class="col-lg-6">
                <div class="card seo-card">
                    <div class="card-header bg-secondary text-white d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                        <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit robots.txt</h5>
                        <a href="<?php echo BASE_URL; ?>/robots.txt" target="_blank" class="btn btn-sm btn-light">
                            <i class="fas fa-external-link-alt me-1"></i> View Live
                        </a>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="?">
                            <input type="hidden" name="action" value="save_robots_txt">
                            <div class="mb-3">
                                <label for="robots_content" class="form-label">Directly edit robots.txt content</label>
                                <textarea class="form-control editor-textarea" id="robots_content" name="robots_content" rows="15"><?php echo htmlspecialchars($robots_content); ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-secondary w-100">
                                <i class="fas fa-save me-2"></i> Save robots.txt
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- .htaccess Tab -->
    <div class="tab-pane seo-tab-pane fade" id="htaccess" role="tabpanel">
        <div class="row g-4">
            <div class="col-12">
                <div class="card seo-card">
                    <div class="card-header bg-dark text-white d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                        <h5 class="mb-0"><i class="fas fa-code me-2"></i>.htaccess Editor</h5>
                        <div class="d-flex gap-2">
                            <a href="<?php echo BASE_URL; ?>/.htaccess" target="_blank" class="btn btn-sm btn-light">
                                <i class="fas fa-external-link-alt me-1"></i> View
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="?">
                            <input type="hidden" name="action" value="save_htaccess">
                            
                            <div class="mb-3">
                                <label for="htaccess_content" class="form-label"><i class="fas fa-edit me-1"></i> Custom .htaccess Rules</label>
                                <textarea class="form-control editor-textarea" id="htaccess_content" name="htaccess_content" rows="12" placeholder="# Enter your custom rewrite rules here"><?php echo htmlspecialchars($custom_rules); ?></textarea>
                                <div class="alert alert-warning mt-2 mb-0">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Warning:</strong> Incorrect .htaccess rules can break your website!
                                </div>
                            </div>
                            
                            <div class="d-flex flex-column flex-sm-row gap-2 mb-4">
                                <button type="submit" class="btn btn-dark flex-grow-1">
                                    <i class="fas fa-save me-2"></i> Save .htaccess
                                </button>
                                <a href="<?php echo BASE_URL; ?>/.htaccess.backup.<?php echo date('YmdHis'); ?>" class="btn btn-outline-secondary flex-grow-1" download>
                                    <i class="fas fa-download me-2"></i> Backup Current
                                </a>
                            </div>
                        </form>
                        
                        <hr>
                        
                        <h6 class="mb-3"><i class="fas fa-code-branch me-2"></i>Common .htaccess Snippets</h6>
                        <div class="accordion" id="htaccessExamples">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#redirectExample">
                                        <i class="fas fa-random me-2"></i>301 Redirect
                                    </button>
                                </h2>
                                <div id="redirectExample" class="accordion-collapse collapse" data-bs-parent="#htaccessExamples">
                                    <div class="accordion-body">
                                        <pre class="bg-light p-3 rounded font-monospace small">Redirect 301 /old-page.html /new-page.html</pre>
                                        <button class="btn btn-sm btn-outline-primary copy-btn" data-copy="Redirect 301 /old-page.html /new-page.html"><i class="fas fa-copy me-1"></i> Copy</button>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cacheExample">
                                        <i class="fas fa-history me-2"></i>Browser Caching
                                    </button>
                                </h2>
                                <div id="cacheExample" class="accordion-collapse collapse" data-bs-parent="#htaccessExamples">
                                    <div class="accordion-body">
                                        <pre class="bg-light p-3 rounded font-monospace small"><IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/gif "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/pdf "access plus 1 month"
</IfModule></pre>
                                        <button class="btn btn-sm btn-outline-primary copy-btn" data-copy="<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/gif "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/pdf "access plus 1 month"
</IfModule>"><i class="fas fa-copy me-1"></i> Copy</button>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#wwwExample">
                                        <i class="fas fa-globe me-2"></i>Force WWW
                                    </button>
                                </h2>
                                <div id="wwwExample" class="accordion-collapse collapse" data-bs-parent="#htaccessExamples">
                                    <div class="accordion-body">
                                        <pre class="bg-light p-3 rounded font-monospace small">RewriteEngine On
RewriteCond %{HTTP_HOST} !^www\. [NC]
RewriteRule ^(.*)$ http://www.%{HTTP_HOST}/$1 [R=301,L]</pre>
                                        <button class="btn btn-sm btn-outline-primary copy-btn" data-copy="RewriteEngine On
RewriteCond %{HTTP_HOST} !^www\. [NC]
RewriteRule ^(.*)$ http://www.%{HTTP_HOST}/$1 [R=301,L]"><i class="fas fa-copy me-1"></i> Copy</button>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sslExample">
                                        <i class="fas fa-lock me-2"></i>Force HTTPS
                                    </button>
                                </h2>
                                <div id="sslExample" class="accordion-collapse collapse" data-bs-parent="#htaccessExamples">
                                    <div class="accordion-body">
                                        <pre class="bg-light p-3 rounded font-monospace small">RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]</pre>
                                        <button class="btn btn-sm btn-outline-primary copy-btn" data-copy="RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]"><i class="fas fa-copy me-1"></i> Copy</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Site Verification Tab -->
    <div class="tab-pane seo-tab-pane fade" id="verification" role="tabpanel">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card seo-card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-check-circle me-2"></i>Search Engine Site Verification</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="?">
                            <input type="hidden" name="action" value="save_verification">
                            
                            <div class="alert alert-info mb-4">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>How to find your verification code:</strong>
                                <ul class="mb-0 mt-2">
                                    <li><strong>Google:</strong> Go to <a href="https://search.google.com/search-console" target="_blank">Google Search Console</a> → Select your property → Click "Settings" → "Ownership" → "HTML tag"</li>
                                    <li><strong>Bing:</strong> Go to <a href="https://www.bing.com/webmaster" target="_blank">Bing Webmaster Tools</a> → Select your site → Click "Settings" → "My Sites" → "Verify Site"</li>
                                </ul>
                            </div>
                            
                            <div class="mb-4">
                                <label for="google_site_verification" class="form-label fw-bold">
                                    <i class="fab fa-google me-1"></i> Google Site Verification Code
                                </label>
                                <input type="text" class="form-control" id="google_site_verification" name="google_site_verification" 
                                    value="<?php echo htmlspecialchars($settings['google_site_verification']); ?>" 
                                    placeholder="e.g., google-site-verification: ABC123xyz...">
                                <small class="text-muted">Enter the meta tag content from Google Search Console (without the surrounding &lt;meta&gt; tags)</small>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="mb-4">
                                <label for="bing_site_verification" class="form-label fw-bold">
                                    <i class="fab fa-microsoft me-1"></i> Bing Site Verification Code
                                </label>
                                <input type="text" class="form-control" id="bing_site_verification" name="bing_site_verification" 
                                    value="<?php echo htmlspecialchars($settings['bing_site_verification']); ?>" 
                                    placeholder="e.g., ABC123XYZ...">
                                <small class="text-muted">Enter the content from Bing Webmaster Tools meta tag</small>
                            </div>
                            
                            <button type="submit" class="btn btn-info text-white w-100">
                                <i class="fas fa-save me-2"></i> Save Verification Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="card seo-card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-code me-2"></i>Preview</h5>
                    </div>
                    <div class="card-body">
                        <h6 class="text-muted mb-3">Generated Meta Tags:</h6>
                        <pre class="bg-light p-3 rounded small font-monospace" id="metaPreview"><code>&lt;!-- Google -->
&lt;meta name="google-site-verification" content="<?php echo htmlspecialchars($settings['google_site_verification'] ?: 'YOUR_CODE'); ?>">

&lt;!-- Bing -->
&lt;meta name="msvalidate.01" content="<?php echo htmlspecialchars($settings['bing_site_verification'] ?: 'YOUR_CODE'); ?>"></code></pre>
                        <small class="text-muted">These tags will be automatically added to your site's &lt;head&gt; section.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Links -->
<div class="row mt-4 quick-links">
    <div class="col-12">
        <div class="card seo-card">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-link me-2"></i>Quick Links</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">

                    <div class="col-6 col-md-3">
                        <a href="https://search.google.com/search-console" target="_blank" class="btn btn-outline-danger w-100 h-100 d-flex align-items-center justify-content-center">
                            <div class="text-center">
                                <i class="fab fa-google fa-2x mb-2"></i><br>
                                <span>Google Search Console</span>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="https://www.bing.com/webmaster" target="_blank" class="btn btn-outline-primary w-100 h-100 d-flex align-items-center justify-content-center">
                            <div class="text-center">
                                <i class="fab fa-microsoft fa-2x mb-2"></i><br>
                                <span>Bing Webmaster Tools</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Cache toggle
    document.getElementById('sitemap_cache_enabled').addEventListener('change', function() {
        document.getElementById('cache_time_container').style.display = this.checked ? 'block' : 'none';
    });
    
    // Copy buttons
    document.querySelectorAll('.copy-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var text = this.getAttribute('data-copy');
            navigator.clipboard.writeText(text).then(function() {
                var originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check"></i> Copied!';
                setTimeout(function() {
                    this.innerHTML = originalText;
                }.bind(this), 2000);
            }.bind(this));
        });
    });
    
    // Tab persistence
    var urlParams = new URLSearchParams(window.location.search);
    var activeTab = urlParams.get('tab');
    if (activeTab) {
        var tabEl = document.querySelector('[data-bs-target="#' + activeTab + '"]');
        if (tabEl) {
            var tab = new bootstrap.Tab(tabEl);
            tab.show();
        }
    }
});
</script>

<?php include '../layout/admin/footer.php'; ?>
