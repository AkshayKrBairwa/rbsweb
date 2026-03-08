<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../app/seo_helper.php';
require_once '../modules/services.php';

requireAdminLogin();

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$id = $_POST['id'] ?? $_GET['id'] ?? 0;

/**
 * Save SEO data to seo_data table using helper function
 */
function saveServiceSEOToCentralizedTable($service_id, $slug, $data) {
    $page_slug = 'services/' . $slug;
    return saveSEOData($page_slug, $data, 'service');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'save') {
        $title = cleanInput($_POST['title'] ?? '');
        
        // Generate slug from title if empty
        $slug = cleanInput($_POST['slug'] ?? '');
        if (empty($slug) && !empty($title)) {
            $slug = strtolower(trim($title ?? ''));
            $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
            $slug = preg_replace('/\s+/', '-', $slug);
            $slug = preg_replace('/-+/', '-', $slug);
        }
        if (empty($slug)) {
            $slug = 'service-' . time();
        }
        
        $data = [
            'title' => $title,
            'slug' => $slug,
            'description' => sanitizeHtml($_POST['description'] ?? ''),
            'full_description' => sanitizeHtml($_POST['full_description'] ?? ''),
            'hero_title' => cleanInput($_POST['hero_title'] ?? ''),
            'hero_subtitle' => sanitizeHtml($_POST['hero_subtitle'] ?? ''),
            'icon' => cleanInput($_POST['icon'] ?? ''),
            'icon_type' => cleanInput($_POST['icon_type'] ?? ''),
            'category' => cleanInput($_POST['category'] ?? ''),
            'display_order' => intval($_POST['display_order'] ?? 0),
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        // Handle icon image upload
        if (!empty($_FILES['icon_image']['name'])) {
            $upload = uploadFile($_FILES['icon_image'], 'services');
            if ($upload['success']) {
                $data['icon_image'] = $upload['filename'];
            }
        } elseif (!empty($_POST['existing_icon_image'])) {
            $data['icon_image'] = cleanInput($_POST['existing_icon_image']);
        }
        
        // Handle hero image upload
        if (!empty($_FILES['hero_image']['name'])) {
            $upload = uploadFile($_FILES['hero_image'], 'services');
            if ($upload['success']) {
                $data['hero_image'] = $upload['filename'];
            }
        } elseif (!empty($_POST['existing_hero_image'])) {
            $data['hero_image'] = cleanInput($_POST['existing_hero_image']);
        }
        
        // SEO Data - will be saved to seo_data table
        $seo_data = [
            'page_title' => cleanInput($_POST['page_title'] ?? ''),
            'meta_description' => cleanInput($_POST['meta_description'] ?? ''),
            'meta_keywords' => cleanInput($_POST['meta_keywords'] ?? ''),
            'canonical_url' => cleanInput($_POST['canonical_url'] ?? ''),
            'robots_index' => cleanInput($_POST['robots_index'] ?? 'index'),
            'robots_follow' => cleanInput($_POST['robots_follow'] ?? 'follow'),
            'og_title' => cleanInput($_POST['og_title'] ?? ''),
            'og_description' => cleanInput($_POST['og_description'] ?? ''),
            'og_image' => cleanInput($_POST['og_image'] ?? ''),
            'h1_tag' => cleanInput($_POST['h1_tag'] ?? ''),
            'breadcrumb_title' => cleanInput($_POST['breadcrumb_title'] ?? '')
        ];
        
        if ($id) {
            // Get existing slug for SEO
            $existing_service = getServiceById($id);
            $old_slug = $existing_service['slug'] ?? '';
            
            if (updateService($id, $data)) {
                // Save SEO to centralized seo_data table
                saveServiceSEOToCentralizedTable($id, $data['slug'], $seo_data);
                
                // SEO entries are now independent; do not delete SEO for old slug on service update.
                
                $_SESSION['success'] = 'Service updated successfully!';
            } else {
                $_SESSION['error'] = 'Failed to update service.';
            }
        } else {
            $service_id = createService($data);
            if ($service_id) {
                // Get the created service's slug for SEO
                $new_service = getServiceById($service_id);
                saveServiceSEOToCentralizedTable($service_id, $new_service['slug'], $seo_data);
                $_SESSION['success'] = 'Service created successfully!';
            } else {
                $_SESSION['error'] = 'Failed to create service.';
            }
        }
        
        redirect(ADMIN_URL . '/services.php');
    }
}

if ($action === 'delete' && $id) {
    if (deleteService($id)) {
        $_SESSION['success'] = 'Service deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete service.';
    }
    redirect(ADMIN_URL . '/services.php');
}

$use_editor = ($action === 'create' || $action === 'edit');

$current_page = 'services.php';

include '../layout/admin/header.php';

$page_title = getAdminPageTitle($action, [
    'list' => 'Services Management',
    'create' => 'Add New Service',
    'edit' => 'Edit Service'
]);
?>

<?php if ($action === 'list'): ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="page-title">Services Management</h1>
        <div class="action-buttons">
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <a href="?action=create" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New
            </a>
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
            <table class="table table-hover" id="services-table">
                <thead>
                    <tr>
                        <th data-sort="number">ID</th>
                        <th>Icon</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th data-sort="number">Order</th>
                        <th>Status</th>
                        <th>Featured</th>
                        <th data-sort="date">Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $services = getAllServices(false);
                    $serial = 1;
                    foreach ($services as $service):
                    ?>
                    <tr>
                        <td><?php echo $serial++; ?></td>
                        <td>
                            <?php if ($service['icon_type'] === 'image' && !empty($service['icon_image'])): ?>
                                <img src="<?php echo UPLOAD_URL . 'services/' . $service['icon_image']; ?>" alt="Icon" style="width:40px;height:40px;object-fit:contain;">
                            <?php else: ?>
                                <i class="<?php echo htmlspecialchars($service['icon']); ?> fa-lg"></i>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($service['title']); ?></strong><br>
                            <small class="text-muted"><?php echo htmlspecialchars(substr($service['description'], 0, 100)) . '...'; ?></small>
                        </td>
                        <td>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($service['category']); ?></span>
                        </td>
                        <td><?php echo $service['display_order']; ?></td>
                        <td>
                            <?php if ($service['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($service['is_featured']): ?>
                                <i class="fas fa-star text-warning"></i>
                            <?php endif; ?>
                        </td>
                        <td><?php echo formatDate($service['created_at']); ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="?action=edit&id=<?php echo $service['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $service['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" 
                                            onclick="return confirm('Are you sure you want to delete this service?')">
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
    </div>
</div>

<?php elseif ($action === 'create' || $action === 'edit'): ?>
<?php
$service = $id ? getServiceById($id) : null;

// Fetch SEO data from seo_data table and merge with service data
if ($service && $id) {
    $db = getDB();
    $page_slug = 'services/' . $service['slug'];
    $stmt = $db->prepare("SELECT * FROM seo_data WHERE page_slug = ?");
    $stmt->bind_param("s", $page_slug);
    $stmt->execute();
    $seo_result = $stmt->get_result();
    $seo_data = $seo_result->fetch_assoc();
    $stmt->close();
    
    // Merge SEO data into service array
    if ($seo_data) {
        $service = array_merge($service, $seo_data);
    }
}
?>
<div class="page-header mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <h1 class="page-title mb-0"><?php echo $id ? 'Edit Service' : 'Add New Service'; ?></h1>
        <a href="services.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to List</span><span class="d-inline d-md-none">Back</span>
        </a>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="serviceTab" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" id="basic-tab" data-bs-toggle="tab" data-bs-target="#basic" type="button">
            <i class="fas fa-cog me-2"></i>Basic Info
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" id="seo-tab" data-bs-toggle="tab" data-bs-target="#seo" type="button">
            <i class="fas fa-search me-2"></i>SEO Settings
        </button>
    </li>
</ul>

<div class="card">
    <div class="card-body">
        <form method="POST" action="?action=save&id=<?php echo $id; ?>" enctype="multipart/form-data">
            <div class="tab-content" id="serviceTabContent">
                <!-- Basic Info Tab -->
                <div class="tab-pane fade show active" id="basic">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="title" class="form-label">Service Title *</label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo htmlspecialchars($service['title'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="slug" class="form-label">Slug *</label>
                                <input type="text" class="form-control" id="slug" name="slug" 
                                       value="<?php echo htmlspecialchars($service['slug'] ?? ''); ?>" required>
                                <small class="text-muted">URL-friendly version of the title (lowercase, hyphens instead of spaces)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Short Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="3" required><?php echo htmlspecialchars($service['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="full_description" class="form-label">Full Description</label>
                                <textarea class="form-control editor" id="full_description" name="full_description" rows="10"><?php echo htmlspecialchars($service['full_description'] ?? ''); ?></textarea>
                            </div>
                            
                            <!-- Hero Section Fields -->
                            <div class="mb-3">
                                <label for="hero_title" class="form-label">Hero Title</label>
                                <input type="text" class="form-control" id="hero_title" name="hero_title" 
                                       value="<?php echo htmlspecialchars($service['hero_title'] ?? ''); ?>">
                                <small class="text-muted">Custom hero title (e.g., "Your Partner for E-Commerce Success")</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="hero_subtitle" class="form-label">Hero Subtitle</label>
                                <textarea class="form-control" id="hero_subtitle" name="hero_subtitle" rows="3"><?php echo htmlspecialchars($service['hero_subtitle'] ?? ''); ?></textarea>
                                <small class="text-muted">Custom hero subtitle displayed below the title</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="hero_image" class="form-label">Hero Image</label>
                                <div class="image-upload-container">
                                    <?php if (!empty($service['hero_image'])): ?>
                                        <img src="<?php echo UPLOAD_URL . 'services/' . $service['hero_image']; ?>" 
                                             alt="Hero Image" class="img-fluid mb-3 hero-preview" 
                                             style="max-width:200px;max-height:150px;object-fit:cover;border-radius:8px;">
                                        <input type="hidden" name="existing_hero_image" value="<?php echo htmlspecialchars($service['hero_image']); ?>">
                                    <?php else: ?>
                                        <div class="upload-placeholder">
                                            <i class="fas fa-cloud-upload-alt fa-3x mb-3 text-muted"></i>
                                            <p class="text-muted">Click to upload hero image</p>
                                        </div>
                                        <img src="" alt="" class="img-fluid mb-3 hero-preview" 
                                             style="max-width:200px;max-height:150px;object-fit:cover;border-radius:8px;display:none;">
                                    <?php endif; ?>
                                    <input type="file" class="form-control" name="hero_image" accept="image/*">
                                </div>
                                <small class="text-muted">Recommended size: 600x400px (will be displayed in hero section)</small>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <!-- Icon Type Selection -->
                            <div class="mb-3">
                                <label class="form-label">Icon Type *</label>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="icon_type" id="icon_type_icon" value="icon" 
                                           <?php echo ($service['icon_type'] ?? 'icon') === 'icon' ? 'checked' : ''; ?> autocomplete="off">
                                    <label class="btn btn-outline-primary" for="icon_type_icon">
                                        <i class="fas fa-icons me-1"></i> Icon Class
                                    </label>
                                    
                                    <input type="radio" class="btn-check" name="icon_type" id="icon_type_image" value="image" 
                                           <?php echo ($service['icon_type'] ?? '') === 'image' ? 'checked' : ''; ?> autocomplete="off">
                                    <label class="btn btn-outline-primary" for="icon_type_image">
                                        <i class="fas fa-image me-1"></i> Image
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Icon Class Input (shown when icon type is 'icon') -->
                            <div class="mb-3" id="icon_class_container">
                                <label for="icon" class="form-label">Icon Class *</label>
                                <input type="text" class="form-control" id="icon" name="icon" 
                                       value="<?php echo htmlspecialchars($service['icon'] ?? 'fas fa-star'); ?>" required>
                                <small class="text-muted">Font Awesome icon class (e.g., fas fa-store, fab fa-amazon)</small>
                                <div class="mt-2">
                                    <a href="https://fontawesome.com/search?m=free" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-external-link-alt me-1"></i> Browse Icons
                                    </a>
                                </div>
                            </div>
                            
                            <!-- Icon Image Upload (shown when icon type is 'image') -->
                            <div class="mb-3" id="icon_image_container" style="display:none;">
                                <label for="icon_image" class="form-label">Icon Image *</label>
                                <div class="image-upload-container">
                                    <?php if (!empty($service['icon_image'])): ?>
                                        <img src="<?php echo UPLOAD_URL . 'services/' . $service['icon_image']; ?>" 
                                             alt="Icon Image" class="img-fluid mb-3 icon-preview" 
                                             style="max-width:100px;max-height:100px;object-fit:contain;">
                                        <input type="hidden" name="existing_icon_image" value="<?php echo htmlspecialchars($service['icon_image']); ?>">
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
                            </div>
                            
                            <div class="mb-3">
                                <label for="category" class="form-label">Category *</label>
                                <input type="text" class="form-control" id="category" name="category" 
                                       value="<?php echo htmlspecialchars($service['category'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="display_order" class="form-label">Display Order</label>
                                <input type="number" class="form-control" id="display_order" name="display_order" 
                                       value="<?php echo $service['display_order'] ?? 0; ?>">
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="is_featured" name="is_featured" 
                                           <?php echo ($service['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_featured">Featured Service</label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                           <?php echo ($service['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- SEO Settings Tab -->
                <div class="tab-pane fade" id="seo">
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>SEO Settings:</strong> These settings use consistent field names matching the general SEO system (seo_data table). 
                        Service pages automatically use these SEO settings - no need to add them in General SEO Management.
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="page_title" class="form-label">Page Title</label>
                                <input type="text" class="form-control" id="page_title" name="page_title" 
                                       value="<?php echo htmlspecialchars($service['page_title'] ?? ''); ?>" 
                                       placeholder="<?php echo htmlspecialchars($service['title'] ?? ''); ?> | Your Site Name">
                                <small class="text-muted">Recommended: 50-60 characters. Leave empty to use service title.</small>
                                <div class="form-text text-primary" id="seo_title_count">0/60 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="meta_description" class="form-label">Meta Description</label>
                                <textarea class="form-control" id="meta_description" name="meta_description" rows="4" 
                                          placeholder="<?php echo htmlspecialchars($service['description'] ?? ''); ?>"><?php echo htmlspecialchars($service['meta_description'] ?? ''); ?></textarea>
                                <small class="text-muted">Recommended: 150-160 characters</small>
                                <div class="form-text text-primary" id="seo_desc_count">0/160 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="meta_keywords" class="form-label">Meta Keywords</label>
                                <input type="text" class="form-control" id="meta_keywords" name="meta_keywords" 
                                       value="<?php echo htmlspecialchars($service['meta_keywords'] ?? ''); ?>"
                                       placeholder="amazon account management, e-commerce services">
                                <small class="text-muted">Comma-separated keywords for this service</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="canonical_url" class="form-label">Canonical URL</label>
                                <input type="text" class="form-control" id="canonical_url" name="canonical_url" 
                                       value="<?php echo htmlspecialchars($service['canonical_url'] ?? ''); ?>"
                                       placeholder="<?php echo BASE_URL; ?>/services/<?php echo htmlspecialchars($service['slug'] ?? ''); ?>">
                                <small class="text-muted">Leave empty to auto-generate from slug. Enter a valid URL like: https://example.com/services/amazon</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="robots_index" class="form-label">Robots Index</label>
                                <select class="form-select" id="robots_index" name="robots_index">
                                    <option value="index" <?php echo ($service['robots_index'] ?? 'index') === 'index' ? 'selected' : ''; ?>>Index</option>
                                    <option value="noindex" <?php echo ($service['robots_index'] ?? '') === 'noindex' ? 'selected' : ''; ?>>No Index</option>
                                </select>
                                <small class="text-muted">Whether search engines should index this page</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="robots_follow" class="form-label">Robots Follow</label>
                                <select class="form-select" id="robots_follow" name="robots_follow">
                                    <option value="follow" <?php echo ($service['robots_follow'] ?? 'follow') === 'follow' ? 'selected' : ''; ?>>Follow</option>
                                    <option value="nofollow" <?php echo ($service['robots_follow'] ?? '') === 'nofollow' ? 'selected' : ''; ?>>No Follow</option>
                                </select>
                                <small class="text-muted">Whether search engines should follow links on this page</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="og_title" class="form-label">Open Graph Title</label>
                                <input type="text" class="form-control" id="og_title" name="og_title" 
                                       value="<?php echo htmlspecialchars($service['og_title'] ?? ''); ?>"
                                       placeholder="<?php echo htmlspecialchars($service['page_title'] ?? ($service['title'] ?? '')); ?>">
                                <small class="text-muted">Title for social media sharing (default: Page Title)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="og_description" class="form-label">Open Graph Description</label>
                                <textarea class="form-control" id="og_description" name="og_description" rows="3"
                                          placeholder="<?php echo htmlspecialchars($service['meta_description'] ?? ''); ?>"><?php echo htmlspecialchars($service['og_description'] ?? ''); ?></textarea>
                                <small class="text-muted">Description for social media sharing (default: Meta Description)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="og_image" class="form-label">Open Graph Image URL</label>
                                <input type="url" class="form-control" id="og_image" name="og_image" 
                                       value="<?php echo htmlspecialchars($service['og_image'] ?? ''); ?>">
                                <small class="text-muted">Recommended size: 1200x630 pixels</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="h1_tag" class="form-label">H1 Tag</label>
                                <input type="text" class="form-control" id="h1_tag" name="h1_tag" 
                                       value="<?php echo htmlspecialchars($service['h1_tag'] ?? ''); ?>"
                                       placeholder="<?php echo htmlspecialchars($service['title'] ?? ''); ?>">
                                <small class="text-muted">Leave empty to use service title</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="h2_tag" class="form-label">H2 Tag (Subtitle)</label>
                                <input type="text" class="form-control" id="h2_tag" name="h2_tag" 
                                       value="<?php echo htmlspecialchars($service['h2_tag'] ?? ''); ?>"
                                       placeholder="Professional Services">
                                <small class="text-muted">Used as subtitle on the page</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="breadcrumb_title" class="form-label">Breadcrumb Title</label>
                                <input type="text" class="form-control" id="breadcrumb_title" name="breadcrumb_title" 
                                       value="<?php echo htmlspecialchars($service['breadcrumb_title'] ?? ''); ?>"
                                       placeholder="<?php echo htmlspecialchars($service['title'] ?? ''); ?>">
                                <small class="text-muted">Short title for breadcrumb navigation</small>
                            </div>
                            
                            <div class="d-grid mt-4 btn-save-seo" style="display: none;">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i> Save SEO Settings
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- SEO Preview - Google Style -->
                    <div class="card bg-light mt-4">
                        <div class="card-body">
                            <h6><i class="fas fa-search me-2"></i>Google Search Preview</h6>
                            <div class="google-preview mt-3" style="font-family: arial, sans-serif; padding: 10px;">
                                <div class="preview-title" id="preview_title" style="color: #1a0dab; font-size: 20px; cursor: pointer; text-decoration: none; display: block; margin-bottom: 3px;">
                                    <?php echo !empty($service['page_title']) ? htmlspecialchars($service['page_title']) : htmlspecialchars($service['title'] ?? 'Service Title'); ?>
                                </div>
                                <div class="preview-url" id="preview_url" style="color: #006621; font-size: 14px; line-height: 1.3; display: block; margin-bottom: 3px;">
                                    <span style="color: #545252;">▶ </span><?php echo BASE_URL; ?>/services/<span id="preview_slug"><?php echo htmlspecialchars($service['slug'] ?? 'service-slug'); ?></span>
                                </div>
                                <div class="preview-description" id="preview_description" style="color: #4d5156; font-size: 14px; line-height: 1.58; display: block;">
                                    <?php echo !empty($service['meta_description']) ? htmlspecialchars($service['meta_description']) : htmlspecialchars($service['description'] ?? 'Service description will appear here...'); ?>
                                </div>
                            </div>
                            <small class="text-muted mt-2 d-block"><i class="fas fa-info-circle me-1"></i>This preview shows how your page will appear in Google search results</small>
                        </div>
                    </div>
                    
                    <!-- No separate button here - use the main Save button at the bottom -->
                </div>
            </div>
            
            <div class="mt-4 pt-3 border-top btn-save-basic">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i> Save Service
                </button>
                <button type="reset" class="btn btn-outline-secondary">
                    <i class="fas fa-undo me-2"></i> Reset
                </button>
</div>

<?php endif; ?>

<script>
// Google-style SEO Preview functionality - Updated for consistent field names
document.addEventListener('DOMContentLoaded', function() {
    const seoTitleInput = document.getElementById('page_title');
    const seoDescInput = document.getElementById('meta_description');
    const slugInput = document.getElementById('slug');
    
    const previewTitle = document.getElementById('preview_title');
    const previewSlug = document.getElementById('preview_slug');
    const previewDescription = document.getElementById('preview_description');
    
    const titleCount = document.getElementById('seo_title_count');
    const descCount = document.getElementById('seo_desc_count');
    
    // Site title fallback
    const siteTitle = 'Rajoriya Business Solutions';
    
    // Update preview on input
    if (seoTitleInput) {
        seoTitleInput.addEventListener('input', function() {
            const value = this.value.trim();
            previewTitle.textContent = value || 'Service Title';
            
            // Update character count
            if (titleCount) {
                titleCount.textContent = this.value.length + '/60 characters';
                titleCount.className = 'form-text ' + (this.value.length > 60 ? 'text-danger' : 'text-primary');
            }
        });
    }
    
    if (seoDescInput) {
        seoDescInput.addEventListener('input', function() {
            const value = this.value.trim();
            previewDescription.textContent = value || 'Service description will appear here...';
            
            // Update character count
            if (descCount) {
                descCount.textContent = this.value.length + '/160 characters';
                descCount.className = 'form-text ' + (this.value.length > 160 ? 'text-danger' : 'text-primary');
            }
        });
    }
    
    if (slugInput) {
        slugInput.addEventListener('input', function() {
            const value = this.value.trim();
            previewSlug.textContent = value || 'service-slug';
        });
    }
    
    // Tab switch handler - show/hide save buttons based on active tab
    const basicTab = document.getElementById('basic-tab');
    const seoTab = document.getElementById('seo-tab');
    const btnSaveBasic = document.querySelector('.btn-save-basic');
    const btnSaveSeo = document.querySelector('.btn-save-seo');
    
    function updateSaveButtons() {
        if (basicTab && basicTab.classList.contains('active')) {
            if (btnSaveBasic) btnSaveBasic.style.display = 'block';
            if (btnSaveSeo) btnSaveSeo.style.display = 'none';
        } else if (seoTab && seoTab.classList.contains('active')) {
            if (btnSaveBasic) btnSaveBasic.style.display = 'none';
            if (btnSaveSeo) btnSaveSeo.style.display = 'block';
        }
    }
    
    // Initial check and event listeners for tab changes
    if (basicTab && seoTab) {
        updateSaveButtons();
        
        basicTab.addEventListener('shown.bs.tab', updateSaveButtons);
        seoTab.addEventListener('shown.bs.tab', updateSaveButtons);
    }
});
</script>
<?php include '../layout/admin/footer.php'; ?>