<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/settings.php';

requireAdminLogin();

// Handle logo/favicon upload/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'upload_logo') {
        if (!empty($_FILES['site_logo']['name'])) {
            $old_logo = getSetting('site_logo');
            // Delete old logo file if exists
            if (!empty($old_logo)) {
                $old_logo_path = UPLOAD_PATH . 'mainLogos/' . $old_logo;
                if (file_exists($old_logo_path)) {
                    @unlink($old_logo_path);
                }
            }
            $upload = uploadWebsiteLogo($_FILES['site_logo'], '');
            if ($upload['success']) {
                updateSetting('site_logo', $upload['filename']);
                $_SESSION['success'] = 'Logo uploaded successfully!';
            } else {
                $_SESSION['error'] = $upload['error'];
            }
        } else {
            $_SESSION['error'] = 'Please select a logo file to upload.';
        }
        redirect(ADMIN_URL . '/settings.php#logo-section');
    }
    
    if ($_POST['action'] === 'upload_favicon') {
        if (!empty($_FILES['site_favicon']['name'])) {
            $old_favicon = getSetting('site_favicon');
            // Delete old favicon file if exists
            if (!empty($old_favicon)) {
                $old_favicon_path = UPLOAD_PATH . 'favicon/' . $old_favicon;
                if (file_exists($old_favicon_path)) {
                    @unlink($old_favicon_path);
                }
            }
            $upload = uploadFavicon($_FILES['site_favicon'], '');
            if ($upload['success']) {
                updateSetting('site_favicon', $upload['filename']);
                $_SESSION['success'] = 'Favicon uploaded successfully!';
            } else {
                $_SESSION['error'] = $upload['error'];
            }
        } else {
            $_SESSION['error'] = 'Please select a favicon file to upload.';
        }
        redirect(ADMIN_URL . '/settings.php#logo-section');
    }
    
    if ($_POST['action'] === 'delete_logo') {
        $filename = getSetting('site_logo');
        if (!empty($filename)) {
            $logo_path = UPLOAD_PATH . 'mainLogos/' . $filename;
            if (file_exists($logo_path)) {
                @unlink($logo_path);
            }
            updateSetting('site_logo', '');
            $_SESSION['success'] = 'Logo deleted successfully!';
        } else {
            $_SESSION['error'] = 'No logo to delete.';
        }
        redirect(ADMIN_URL . '/settings.php#logo-section');
    }
    
    if ($_POST['action'] === 'delete_favicon') {
        $filename = getSetting('site_favicon');
        if (!empty($filename)) {
            $favicon_path = UPLOAD_PATH . 'favicon/' . $filename;
            if (file_exists($favicon_path)) {
                @unlink($favicon_path);
            }
            updateSetting('site_favicon', '');
            $_SESSION['success'] = 'Favicon deleted successfully!';
        } else {
            $_SESSION['error'] = 'No favicon to delete.';
        }
        redirect(ADMIN_URL . '/settings.php#logo-section');
    }
}

// Handle regular settings save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    $settings = $_POST['settings'] ?? [];
    
    if (saveSettingsBatch($settings)) {
        $_SESSION['success'] = 'Settings updated successfully!';
    } else {
        $_SESSION['error'] = 'Failed to update settings.';
    }
    
    redirect(ADMIN_URL . '/settings.php');
}

$all_settings = getAllSettings();
$settings_by_group = [];

foreach ($all_settings as $setting) {
    $group = $setting['setting_group'];
    if (!isset($settings_by_group[$group])) {
        $settings_by_group[$group] = [];
    }
    $settings_by_group[$group][] = $setting;
}

// Get current logo
$site_logo = getWebsiteLogoUrl();
$site_favicon = getSetting('site_favicon');
if ($site_favicon && !filter_var($site_favicon, FILTER_VALIDATE_URL)) {
    $site_favicon = BASE_URL . '/assets/uploads/favicon/' . $site_favicon;
} elseif (!$site_favicon) {
    $site_favicon = BASE_URL . '/assets/uploads/favicon/favicon.ico';
}

include '../layout/admin/header.php';

$current_page = 'settings.php';
$page_title = 'Settings';
?>

<!-- <div class="page-header mb-4">
    <h1 class="page-title">Settings</h1>
</div> -->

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

<!-- Logo & Branding Section -->
<div class="card mb-4" id="logo-section">
    <div class="card-header" style="background: var(--primary-color); color: #fff;">
        <h5 class="mb-0"><i class="fas fa-image me-2"></i>Logo & Branding</h5>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <!-- Website Logo -->
            <div class="col-md-6">
                <h6 class="fw-bold mb-3">Website Logo</h6>
                <div class="text-center mb-3 p-3 border rounded bg-light">
                    <img src="<?php echo htmlspecialchars($site_logo); ?>" alt="Website Logo" 
                         style="max-height:80px;max-width:200px;">
                </div>
                
                <form method="POST" enctype="multipart/form-data" id="logo-form">
                    <input type="hidden" name="action" value="upload_logo">
                    <div class="mb-3">
                        <label for="site_logo" class="form-label"><?php echo getSetting('site_logo') ? 'Update Logo' : 'Upload Logo'; ?></label>
                        <input type="file" class="form-control" id="site_logo" name="site_logo" accept="image/*" <?php echo !getSetting('site_logo') ? 'required' : ''; ?>>
                        <small class="text-muted">Recommended: 200x80px (PNG with transparency)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload me-2"></i><?php echo getSetting('site_logo') ? 'Update Logo' : 'Upload Logo'; ?>
                        </button>
                        <?php if (getSetting('site_logo')): ?>
                            <button type="button" class="btn btn-danger" onclick="deleteLogo()">
                                <i class="fas fa-trash me-2"></i>Delete
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
                <?php if (getSetting('site_logo')): ?>
                <form method="POST" id="delete-logo-form" style="display:none;">
                    <input type="hidden" name="action" value="delete_logo">
                </form>
                <?php endif; ?>
            </div>
            
            <!-- Favicon -->
            <div class="col-md-6">
                <h6 class="fw-bold mb-3">Favicon</h6>
                <div class="text-center mb-3 p-3 border rounded bg-light">
                    <?php $site_favicon = getSetting('site_favicon'); ?>
                    <?php if (!empty($site_favicon)): ?>
                        <img src="<?php echo BASE_URL; ?>/assets/uploads/favicon/<?php echo htmlspecialchars($site_favicon); ?>" alt="Favicon" 
                             style="height:32px;width:32px;">
                    <?php else: ?>
                        <span class="text-muted">No favicon uploaded</span>
                    <?php endif; ?>
                </div>
                
                <form method="POST" enctype="multipart/form-data" id="favicon-form">
                    <input type="hidden" name="action" value="upload_favicon">
                    <div class="mb-3">
                        <label for="site_favicon" class="form-label"><?php echo getSetting('site_favicon') ? 'Update Favicon' : 'Upload Favicon'; ?></label>
                        <input type="file" class="form-control" id="site_favicon" name="site_favicon" accept=".ico,.png" <?php echo !getSetting('site_favicon') ? 'required' : ''; ?>>
                        <small class="text-muted">Recommended: 32x32px (ICO or PNG)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload me-2"></i><?php echo getSetting('site_favicon') ? 'Update Favicon' : 'Upload Favicon'; ?>
                        </button>
                        <?php if (getSetting('site_favicon')): ?>
                            <button type="button" class="btn btn-danger" onclick="deleteFavicon()">
                                <i class="fas fa-trash me-2"></i>Delete
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
                <?php if (getSetting('site_favicon')): ?>
                <form method="POST" id="delete-favicon-form" style="display:none;">
                    <input type="hidden" name="action" value="delete_favicon">
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function deleteLogo() {
    if (confirm('Are you sure you want to delete the logo?')) {
        document.getElementById('delete-logo-form').submit();
    }
}

function deleteFavicon() {
    if (confirm('Are you sure you want to delete the favicon?')) {
        document.getElementById('delete-favicon-form').submit();
    }
}
</script>

<!-- Other Settings -->
<div class="card">
    <div class="card-body">
        <form method="POST" action="">
            <ul class="nav nav-tabs mb-4" id="settingsTabs" role="tablist">
                <?php $first = true; ?>
                <?php foreach ($settings_by_group as $group => $settings): ?>
                    <?php if ($group !== 'general' || empty($settings)): continue; endif; ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo $first ? 'active' : ''; ?>" 
                                id="tab-<?php echo $group; ?>" 
                                data-bs-toggle="tab" 
                                data-bs-target="#content-<?php echo $group; ?>" 
                                type="button" role="tab">
                            <?php echo ucfirst($group); ?>
                        </button>
                    </li>
                    <?php $first = false; ?>
                <?php endforeach; ?>
                
                <!-- Contact Tab -->
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $first ? 'active' : ''; ?>" 
                            id="tab-contact" 
                            data-bs-toggle="tab" 
                            data-bs-target="#content-contact" 
                            type="button" role="tab">
                        Contact
                    </button>
                </li>
                
                <!-- Social Tab -->
                <li class="nav-item" role="presentation">
                    <button class="nav-link" 
                            id="tab-social" 
                            data-bs-toggle="tab" 
                            data-bs-target="#content-social" 
                            type="button" role="tab">
                        Social Media
                    </button>
                </li>
                
                <!-- Analytics Tab -->
                <li class="nav-item" role="presentation">
                    <button class="nav-link" 
                            id="tab-analytics" 
                            data-bs-toggle="tab" 
                            data-bs-target="#content-analytics" 
                            type="button" role="tab">
                        Analytics & Tracking
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="settingsContent">
                <!-- General Settings -->
                <?php $first = true; ?>
                <?php foreach ($settings_by_group as $group => $settings): ?>
                    <?php if ($group !== 'general' || empty($settings)): continue; endif; ?>
                    <div class="tab-pane fade <?php echo $first ? 'show active' : ''; ?>" 
                         id="content-<?php echo $group; ?>" 
                         role="tabpanel">
                        <div class="row g-4">
                            <?php foreach ($settings as $setting): ?>
                                <?php if (strpos($setting['setting_key'], 'logo') !== false || strpos($setting['setting_key'], 'favicon') !== false) continue; ?>
                                <div class="col-md-6">
                                    <label for="setting-<?php echo $setting['id']; ?>" class="form-label">
                                        <?php echo ucwords(str_replace(['_', 'site'], [' ', ''], $setting['setting_key'])); ?>
                                    </label>
                                    <input type="text" class="form-control" 
                                           id="setting-<?php echo $setting['id']; ?>" 
                                           name="settings[<?php echo $setting['setting_key']; ?>]" 
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php $first = false; ?>
                <?php endforeach; ?>
                
                <!-- Contact Settings -->
                <div class="tab-pane fade <?php echo $first ? 'show active' : ''; ?>" 
                     id="content-contact" 
                     role="tabpanel">
                    <div class="row g-4">
                        <?php
                        $contact_settings = [];
                        foreach ($settings_by_group as $group => $settings) {
                            if ($group === 'contact') {
                                $contact_settings = array_merge($contact_settings, $settings);
                            }
                        }
                        foreach ($contact_settings as $setting):
                        ?>
                            <div class="col-md-6">
                                <label for="setting-<?php echo $setting['id']; ?>" class="form-label">
                                    <?php echo ucwords(str_replace(['_', 'company'], [' ', ''], $setting['setting_key'])); ?>
                                </label>
                                <?php if (strpos($setting['setting_key'], 'address') !== false): ?>
                                    <textarea class="form-control" 
                                              id="setting-<?php echo $setting['id']; ?>" 
                                              name="settings[<?php echo $setting['setting_key']; ?>]" 
                                              rows="3"><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                <?php elseif (strpos($setting['setting_key'], 'email') !== false): ?>
                                    <input type="email" class="form-control" 
                                           id="setting-<?php echo $setting['id']; ?>" 
                                           name="settings[<?php echo $setting['setting_key']; ?>]" 
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                <?php elseif (strpos($setting['setting_key'], 'phone') !== false || strpos($setting['setting_key'], 'number') !== false): ?>
                                    <input type="tel" class="form-control" 
                                           id="setting-<?php echo $setting['id']; ?>" 
                                           name="settings[<?php echo $setting['setting_key']; ?>]" 
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                <?php else: ?>
                                    <input type="text" class="form-control" 
                                           id="setting-<?php echo $setting['id']; ?>" 
                                           name="settings[<?php echo $setting['setting_key']; ?>]" 
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Save Contact Settings
                        </button>
                    </div>
                </div>
                
                <!-- Social Media Settings -->
                <div class="tab-pane fade" id="content-social" role="tabpanel">
                    <div class="row">
                        <?php
                        $social_settings = [];
                        foreach ($settings_by_group as $group => $settings) {
                            if ($group === 'social') {
                                $social_settings = array_merge($social_settings, $settings);
                            }
                        }
                        foreach ($social_settings as $setting):
                        ?>
                            <div class="col-md-6">
                                <label for="setting-<?php echo $setting['id']; ?>" class="form-label">
                                    <?php echo ucwords(str_replace('_', ' ', str_replace('_url', ' URL', $setting['setting_key']))); ?>
                                </label>
                                <input type="url" class="form-control" 
                                       id="setting-<?php echo $setting['id']; ?>" 
                                       name="settings[<?php echo $setting['setting_key']; ?>]" 
                                       value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                       placeholder="https://">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Save Social Media Settings
                        </button>
                    </div>
                </div>
                
                <!-- Analytics & Tracking Settings -->
                <div class="tab-pane fade" id="content-analytics" role="tabpanel">
                    <div class="row g-4">
                        <?php
                        $analytics_settings = [];
                        foreach ($settings_by_group as $group => $settings) {
                            if ($group === 'analytics') {
                                $analytics_settings = array_merge($analytics_settings, $settings);
                            }
                        }
                        
                        // Group settings by category
                        $google_analytics = [];
                        $google_tag_manager = [];
                        $facebook_pixel = [];
                        $other_settings = [];
                        
                        foreach ($analytics_settings as $setting) {
                            $key = $setting['setting_key'];
                            if (strpos($key, 'google_analytics') !== false && strpos($key, 'script') === false) {
                                $google_analytics[$key] = $setting;
                            } elseif (strpos($key, 'google_tag_manager') !== false && strpos($key, 'script') === false) {
                                $google_tag_manager[$key] = $setting;
                            } elseif (strpos($key, 'facebook_pixel') !== false && strpos($key, 'script') === false) {
                                $facebook_pixel[$key] = $setting;
                            } else {
                                $other_settings[$key] = $setting;
                            }
                        }
                        ?>
                        
                        <!-- Google Analytics Section -->
                        <div class="col-12">
                            <div class="card bg-light">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fab fa-google me-2"></i>Google Analytics (GA4)</h6>
                                </div>
                                <div class="card-body">
                                    <div class="form-check form-switch mb-3">
                                        <input type="hidden" name="settings[google_analytics_active]" value="0">
                                        <input class="form-check-input" type="checkbox" 
                                               id="setting-ga-active" 
                                               name="settings[google_analytics_active]" 
                                               value="1" <?php echo (getSetting('google_analytics_active') == '1') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="setting-ga-active">
                                            Active
                                        </label>
                                    </div>
                                    <div class="mb-3">
                                        <label for="setting-ga-id" class="form-label">Google Analytics ID</label>
                                        <input type="text" class="form-control" 
                                               id="setting-ga-id" 
                                               name="settings[google_analytics_id]" 
                                               value="<?php echo htmlspecialchars(getSetting('google_analytics_id')); ?>"
                                               placeholder="G-XXXXXXXXXX">
                                        <small class="text-muted">Format: G-XXXXXXXXXX</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Google Tag Manager Section -->
                        <div class="col-12">
                            <div class="card bg-light">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fab fa-google me-2"></i>Google Tag Manager</h6>
                                </div>
                                <div class="card-body">
                                    <div class="form-check form-switch mb-3">
                                        <input type="hidden" name="settings[google_tag_manager_active]" value="0">
                                        <input class="form-check-input" type="checkbox" 
                                               id="setting-gtm-active" 
                                               name="settings[google_tag_manager_active]" 
                                               value="1" <?php echo (getSetting('google_tag_manager_active') == '1') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="setting-gtm-active">
                                            Active
                                        </label>
                                    </div>
                                    <div class="mb-3">
                                        <label for="setting-gtm-id" class="form-label">Google Tag Manager ID</label>
                                        <input type="text" class="form-control" 
                                               id="setting-gtm-id" 
                                               name="settings[google_tag_manager_id]" 
                                               value="<?php echo htmlspecialchars(getSetting('google_tag_manager_id')); ?>"
                                               placeholder="GTM-XXXXXX">
                                        <small class="text-muted">Format: GTM-XXXXXX</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Facebook Pixel Section -->
                        <div class="col-12">
                            <div class="card bg-light">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fab fa-facebook me-2"></i>Facebook Pixel</h6>
                                </div>
                                <div class="card-body">
                                    <div class="form-check form-switch mb-3">
                                        <input type="hidden" name="settings[facebook_pixel_active]" value="0">
                                        <input class="form-check-input" type="checkbox" 
                                               id="setting-fb-active" 
                                               name="settings[facebook_pixel_active]" 
                                               value="1" <?php echo (getSetting('facebook_pixel_active') == '1') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="setting-fb-active">
                                            Active
                                        </label>
                                    </div>
                                    <div class="mb-3">
                                        <label for="setting-fb-id" class="form-label">Facebook Pixel ID</label>
                                        <input type="text" class="form-control" 
                                               id="setting-fb-id" 
                                               name="settings[facebook_pixel_id]" 
                                               value="<?php echo htmlspecialchars(getSetting('facebook_pixel_id')); ?>"
                                               placeholder="123456789012345">
                                        <small class="text-muted">Format: 123456789012345</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Header/Footer Scripts -->
                        <div class="col-12">
                            <div class="card bg-light">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-code me-2"></i>Custom Scripts</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="setting-header-script" class="form-label">Header Script</label>
                                        <textarea class="form-control font-monospace" 
                                                  id="setting-header-script" 
                                                  name="settings[header_script]" 
                                                  rows="4"
                                                  placeholder="<script>"><?php echo htmlspecialchars(getSetting('header_script')); ?></textarea>
                                        <small class="text-muted">Scripts to add in &lt;head&gt; section</small>
                                    </div>
                                    <div class="mb-3">
                                        <label for="setting-footer-script" class="form-label">Footer Script</label>
                                        <textarea class="form-control font-monospace" 
                                                  id="setting-footer-script" 
                                                  name="settings[footer_script]" 
                                                  rows="4"
                                                  placeholder="<script>"><?php echo htmlspecialchars(getSetting('footer_script')); ?></textarea>
                                        <small class="text-muted">Scripts to add before &lt;/body&gt; section</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                   
                </div>
            </div>
            
            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i> Save All Settings
                </button>
                <button type="reset" class="btn btn-outline-secondary">
                    <i class="fas fa-undo me-2"></i> Reset Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tabs using Bootstrap 5 API
    var triggerTabList = document.querySelectorAll('#settingsTabs button[data-bs-toggle="tab"]');
    triggerTabList.forEach(function (triggerEl) {
        triggerEl.addEventListener('click', function (event) {
            event.preventDefault();
            var tab = new bootstrap.Tab(triggerEl);
            tab.show();
        });
    });
});
</script>

<?php include '../layout/admin/footer.php'; ?>
