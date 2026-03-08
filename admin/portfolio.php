<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../app/seo_helper.php';
require_once '../modules/portfolio.php';

requireAdminLogin();

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$id = $_POST['id'] ?? $_GET['id'] ?? 0;

/**
 * Save SEO data to seo_data table using helper function
 */
function savePortfolioSEOToCentralizedTable($portfolio_id, $slug, $data) {
    $page_slug = 'portfolio/' . $slug;
    return saveSEOData($page_slug, $data, 'portfolio');
}

// Handle POST delete early to avoid falling into the save handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete' && $id) {
    if (deletePortfolio($id)) {
        $_SESSION['success'] = 'Portfolio item deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete portfolio item.';
    }
    redirect(ADMIN_URL . '/portfolio.php');
}

// Handle create/update only when action=save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'save') {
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
        $slug = 'portfolio-' . time();
    }
    
    $data = [
        'title' => $title,
        'slug' => $slug,
        'description' => sanitizeHtml($_POST['description'] ?? ''),
        'full_description' => sanitizeHtml($_POST['full_description'] ?? ''),
        'category' => cleanInput($_POST['category'] ?? ''),
        'tags' => cleanInput($_POST['tags'] ?? ''),
        'client_name' => cleanInput($_POST['client_name'] ?? ''),
        'project_date' => cleanInput($_POST['project_date'] ?? ''),
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // SEO Data - will be saved to seo_data table
    $seo_data = [
        'page_title' => cleanInput($_POST['page_title'] ?? ''),
        'meta_description' => cleanInput($_POST['meta_description'] ?? ''),
        'meta_keywords' => cleanInput($_POST['meta_keywords'] ?? ''),
        'canonical_url' => cleanInput($_POST['canonical_url'] ?? ''),
        'og_title' => cleanInput($_POST['og_title'] ?? ''),
        'og_description' => cleanInput($_POST['og_description'] ?? ''),
        'og_image' => cleanInput($_POST['og_image'] ?? '')
    ];
    
    // Handle image upload
    if (!empty($_FILES['image']['name'])) {
        $upload = uploadFile($_FILES['image'], 'portfolio');
        if ($upload['success']) {
            $data['image'] = $upload['filename'];
        }
    } elseif (!empty($_POST['existing_image'])) {
        $data['image'] = cleanInput($_POST['existing_image']);
    }
    
    if ($id) {
        // Get existing slug for SEO
        $existing_portfolio = getPortfolioById($id);
        $old_slug = $existing_portfolio['slug'] ?? '';
        
        if (updatePortfolio($id, $data)) {
            // Save SEO to centralized seo_data table
            savePortfolioSEOToCentralizedTable($id, $data['slug'], $seo_data);
            
            // SEO entries are now independent; do not delete SEO for old slug on portfolio update.
            
            $_SESSION['success'] = 'Portfolio item updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update portfolio item.';
        }
    } else {
        if (createPortfolio($data)) {
            // Get the created portfolio's ID and slug for SEO
            $new_portfolio = getPortfolioBySlug($slug);
            if ($new_portfolio) {
                savePortfolioSEOToCentralizedTable($new_portfolio['id'], $slug, $seo_data);
            }
            $_SESSION['success'] = 'Portfolio item created successfully!';
        } else {
            $_SESSION['error'] = 'Failed to create portfolio item.';
        }
    }
    
    redirect(ADMIN_URL . '/portfolio.php');
}

// Also support GET-based delete for safety/backwards-compatibility
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'GET' && $id) {
    if (deletePortfolio($id)) {
        $_SESSION['success'] = 'Portfolio item deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete portfolio item.';
    }
    redirect(ADMIN_URL . '/portfolio.php');
}

$use_editor = ($action === 'create' || $action === 'edit');

$current_page = 'portfolio.php';
include '../layout/admin/header.php';

$page_title = getAdminPageTitle($action, [
    'list' => 'Portfolio Management',
    'create' => 'Add Portfolio Item',
    'edit' => 'Edit Portfolio Item'
]);
?>

<?php if ($action === 'list'): ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="page-title">Portfolio Management</h1>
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
            <table class="table table-hover" id="portfolio-table">
                <thead>
                    <tr>
                        <th data-sort="number">ID</th>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Client</th>
                        <th data-sort="date">Date</th>
                        <th>Status</th>
                        <th>Featured</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $portfolio_items = getAllPortfolio(false);
                    $serial = 1;
                    foreach ($portfolio_items as $item):
                    ?>
                    <tr>
                        <td><?php echo $serial++; ?></td>
                        <td>
                            <?php if (!empty($item['image'])): ?>
                                <img src="<?php echo UPLOAD_URL . 'portfolio/' . $item['image']; ?>" 
                                     alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                     style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px;">
                            <?php else: ?>
                                <div class="text-center text-muted">
                                    <i class="fas fa-image fa-lg"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($item['title']); ?></strong><br>
                            <small class="text-muted"><?php echo htmlspecialchars(substr($item['description'], 0, 100)) . '...'; ?></small>
                        </td>
                        <td>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($item['category']); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($item['client_name']); ?></td>
                        <td><?php echo formatDate($item['project_date']); ?></td>
                        <td>
                            <?php if ($item['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item['is_featured']): ?>
                                <i class="fas fa-star text-warning"></i>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="?action=edit&id=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" 
                                            onclick="return confirm('Are you sure you want to delete this portfolio item?')">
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
$portfolio = $id ? getPortfolioById($id) : null;

// Fetch SEO data from seo_data table
$seo_data = [];
if ($portfolio && !empty($portfolio['slug'])) {
    $db = getDB();
    $page_slug = 'portfolio/' . $portfolio['slug'];
    $stmt = $db->prepare("SELECT * FROM seo_data WHERE page_slug = ?");
    $stmt->bind_param("s", $page_slug);
    $stmt->execute();
    $result = $stmt->get_result();
    $seo_data = $result->fetch_assoc() ?: [];
    $stmt->close();
    
    // Merge SEO data into portfolio array
    $portfolio = array_merge($portfolio, $seo_data);
}
?>
<div class="page-header mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <h1 class="page-title mb-0"><?php echo $id ? 'Edit Portfolio Item' : 'Add Portfolio Item'; ?></h1>
        <a href="portfolio.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to List</span><span class="d-inline d-md-none">Back</span>
        </a>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="portfolioTab" role="tablist">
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
            <div class="tab-content" id="portfolioTabContent">
                <!-- Basic Info Tab -->
                <div class="tab-pane fade show active" id="basic">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="title" class="form-label">Project Title *</label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo htmlspecialchars($portfolio['title'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="slug" class="form-label">Slug *</label>
                                <input type="text" class="form-control" id="slug" name="slug" 
                                       value="<?php echo htmlspecialchars($portfolio['slug'] ?? ''); ?>" required>
                                <small class="text-muted">URL-friendly version of the title</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Short Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="3" required><?php echo htmlspecialchars($portfolio['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="full_description" class="form-label">Full Description</label>
                                <textarea class="form-control editor" id="full_description" name="full_description" rows="10"><?php echo htmlspecialchars($portfolio['full_description'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <!-- Project Image -->
                            <div class="mb-4">
                                <label class="form-label">Project Image</label>
                                <div class="image-upload-container">
                                    <?php if (!empty($portfolio['image'])): ?>
                                        <img src="<?php echo UPLOAD_URL . 'portfolio/' . $portfolio['image']; ?>" 
                                             alt="Project Image" class="img-fluid mb-3 image-preview">
                                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($portfolio['image']); ?>">
                                    <?php else: ?>
                                        <div class="upload-placeholder">
                                            <i class="fas fa-cloud-upload-alt fa-3x mb-3 text-muted"></i>
                                            <p class="text-muted">Click to upload project image</p>
                                        </div>
                                        <img src="" alt="" class="img-fluid mb-3 image-preview" style="display: none;">
                                    <?php endif; ?>
                                    <input type="file" class="form-control image-upload" name="image" accept="image/*">
                                </div>
                                <small class="text-muted">Recommended size: 800x600px</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="category" class="form-label">Category *</label>
                                <input type="text" class="form-control" id="category" name="category" 
                                       value="<?php echo htmlspecialchars($portfolio['category'] ?? ''); ?>" required>
                                <small class="text-muted">e.g., amazon, flipkart, shopify</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="tags" class="form-label">Tags</label>
                                <input type="text" class="form-control" id="tags" name="tags" 
                                       value="<?php echo htmlspecialchars($portfolio['tags'] ?? ''); ?>">
                                <small class="text-muted">Comma-separated tags (e.g., SEO, PPC, Design)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="client_name" class="form-label">Client Name</label>
                                <input type="text" class="form-control" id="client_name" name="client_name" 
                                       value="<?php echo htmlspecialchars($portfolio['client_name'] ?? ''); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label for="project_date" class="form-label">Project Date</label>
                                <input type="date" class="form-control" id="project_date" name="project_date" 
                                       value="<?php echo htmlspecialchars($portfolio['project_date'] ?? ''); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="is_featured" name="is_featured" 
                                           <?php echo ($portfolio['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_featured">Featured Project</label>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                           <?php echo ($portfolio['is_active'] ?? 1) ? 'checked' : ''; ?>>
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
                        <strong>SEO Settings:</strong> These settings are saved to the centralized seo_data table. 
                        Portfolio SEO is managed here and displayed in General SEO Management.
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="page_title" class="form-label">SEO Title</label>
                                <input type="text" class="form-control" id="page_title" name="page_title" 
                                       value="<?php echo htmlspecialchars($portfolio['page_title'] ?? ''); ?>" 
                                       placeholder="<?php echo htmlspecialchars($portfolio['title'] ?? ''); ?> | Your Site Name">
                                <small class="text-muted">Recommended: 50-60 characters. Leave empty to use default title.</small>
                                <div class="form-text text-primary" id="seo_title_count">0/60 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="meta_description" class="form-label">Meta Description</label>
                                <textarea class="form-control" id="meta_description" name="meta_description" rows="4" 
                                          placeholder="Brief description for search engines"><?php echo htmlspecialchars($portfolio['meta_description'] ?? ''); ?></textarea>
                                <small class="text-muted">Recommended: 150-160 characters</small>
                                <div class="form-text text-primary" id="seo_desc_count">0/160 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="meta_keywords" class="form-label">Meta Keywords</label>
                                <input type="text" class="form-control" id="meta_keywords" name="meta_keywords" 
                                       value="<?php echo htmlspecialchars($portfolio['meta_keywords'] ?? ''); ?>" 
                                       placeholder="e.g., amazon management, ecommerce services">
                                <small class="text-muted">Comma-separated keywords</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="canonical_url" class="form-label">Canonical URL</label>
                                <input type="text" class="form-control" id="canonical_url" name="canonical_url" 
                                       value="<?php echo htmlspecialchars($portfolio['canonical_url'] ?? ''); ?>" 
                                       placeholder="<?php echo BASE_URL; ?>/portfolio/<?php echo htmlspecialchars($portfolio['slug'] ?? 'project-slug'); ?>">
                                <small class="text-muted">Leave empty to auto-generate from slug</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="og_title" class="form-label">Open Graph Title</label>
                                <input type="text" class="form-control" id="og_title" name="og_title" 
                                       value="<?php echo htmlspecialchars($portfolio['og_title'] ?? ''); ?>"
                                       placeholder="<?php echo htmlspecialchars($portfolio['title'] ?? ''); ?>">
                                <small class="text-muted">Title for social media sharing (defaults to SEO Title)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="og_description" class="form-label">Open Graph Description</label>
                                <textarea class="form-control" id="og_description" name="og_description" rows="3"
                                          placeholder="Description for social media sharing"><?php echo htmlspecialchars($portfolio['og_description'] ?? ''); ?></textarea>
                                <small class="text-muted">Description for social media sharing (defaults to Meta Description)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="og_image" class="form-label">Open Graph Image URL</label>
                                <input type="url" class="form-control" id="og_image" name="og_image" 
                                       value="<?php echo htmlspecialchars($portfolio['og_image'] ?? ''); ?>">
                                <small class="text-muted">Recommended size: 1200x630 pixels</small>
                            </div>
                            
                          
                        </div>
                    </div>
                    
                    <!-- SEO Preview - Google Style -->
                    <div class="card bg-light mt-4">
                        <div class="card-body">
                            <h6><i class="fas fa-search me-2"></i>Google Search Preview</h6>
                            <div class="google-preview mt-3" style="font-family: arial, sans-serif; padding: 10px; background: #fff; border-radius: 8px;">
                                <div class="preview-title" id="preview_title" style="color: #1a0dab; font-size: 20px; cursor: pointer; text-decoration: none; display: block; margin-bottom: 3px; line-height: 1.3;">
                                    <?php echo !empty($portfolio['page_title']) ? htmlspecialchars($portfolio['page_title']) : (htmlspecialchars($portfolio['title'] ?? 'Portfolio Title') . ' | Your Site Name'); ?>
                                </div>
                                <div class="preview-url" id="preview_url" style="color: #006621; font-size: 14px; line-height: 1.3; display: block; margin-bottom: 3px;">
                                    <span style="color: #545252;">▶ </span><?php echo BASE_URL; ?>/portfolio/<span id="preview_slug"><?php echo htmlspecialchars($portfolio['slug'] ?? 'portfolio-slug'); ?></span>
                                </div>
                                <div class="preview-description" id="preview_description" style="color: #4d5156; font-size: 14px; line-height: 1.58; display: block;">
                                    <?php echo !empty($portfolio['meta_description']) ? htmlspecialchars($portfolio['meta_description']) : htmlspecialchars($portfolio['description'] ?? 'Portfolio description will appear here...'); ?>
                                </div>
                            </div>
                            <small class="text-muted mt-2 d-block"><i class="fas fa-info-circle me-1"></i>This preview shows how your page will appear in Google search results</small>
                        </div>
                    </div>
                    
                    <!-- No separate button here - use the main Save button at the bottom -->
                </div>
            </div>
            
            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i> Save Portfolio Item
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Simple slug generation
    function generateSlug(text) {
        return text.toLowerCase().trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    }
    
    var titleInput = document.getElementById('title');
    var slugInput = document.getElementById('slug');
    var previewUrl = document.getElementById('preview_url');
    
    // Generate slug on title blur
    if (titleInput && slugInput) {
        titleInput.addEventListener('blur', function() {
            if (!slugInput.value) {
                slugInput.value = generateSlug(this.value);
                if (previewUrl) {
                    previewUrl.textContent = '<?php echo BASE_URL; ?>/portfolio/' + slugInput.value;
                }
            }
        });
    }
    
    // Mark slug as manually edited
    if (slugInput) {
        slugInput.addEventListener('input', function() {
            this.dataset.manual = 'true';
            if (previewUrl) {
                previewUrl.textContent = '<?php echo BASE_URL; ?>/portfolio/' + this.value;
            }
        });
    }
    
    // Image upload preview
    var imageUploads = document.querySelectorAll('.image-upload');
    imageUploads.forEach(function(upload) {
        upload.addEventListener('change', function(e) {
            var input = this;
            var container = input.closest('.image-upload-container');
            var preview = container.querySelector('.image-preview');
            var placeholder = container.querySelector('.upload-placeholder');
            
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    placeholder.style.display = 'none';
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        });
    });
    
    // SEO title character counter and preview
    var pageTitle = document.getElementById('page_title');
    var seoTitleCount = document.getElementById('seo_title_count');
    var previewTitle = document.getElementById('preview_title');
    
    if (pageTitle && seoTitleCount) {
        pageTitle.addEventListener('input', function() {
            var length = this.value.length;
            seoTitleCount.textContent = length + '/60 characters';
            
            if (length > 60) {
                seoTitleCount.classList.remove('text-primary');
                seoTitleCount.classList.add('text-danger');
            } else {
                seoTitleCount.classList.remove('text-danger');
                seoTitleCount.classList.add('text-primary');
            }
            
            if (previewTitle) {
                previewTitle.textContent = this.value || '<?php echo htmlspecialchars($portfolio['title'] ?? 'Portfolio Title'); ?> | Your Site Name';
            }
        });
        
        // Trigger initial count
        if (pageTitle.value.length > 0) {
            seoTitleCount.textContent = pageTitle.value.length + '/60 characters';
            if (pageTitle.value.length > 60) {
                seoTitleCount.classList.remove('text-primary');
                seoTitleCount.classList.add('text-danger');
            }
        }
    }
    
    // Meta description character counter and preview
    var metaDesc = document.getElementById('meta_description');
    var seoDescCount = document.getElementById('seo_desc_count');
    var previewDesc = document.getElementById('preview_description');
    
    if (metaDesc && seoDescCount) {
        metaDesc.addEventListener('input', function() {
            var length = this.value.length;
            seoDescCount.textContent = length + '/160 characters';
            
            if (length > 160) {
                seoDescCount.classList.remove('text-primary');
                seoDescCount.classList.add('text-danger');
            } else {
                seoDescCount.classList.remove('text-danger');
                seoDescCount.classList.add('text-primary');
            }
            
            if (previewDesc) {
                previewDesc.textContent = this.value || '<?php echo htmlspecialchars($portfolio['description'] ?? 'Portfolio description will appear here...'); ?>';
            }
        });
        
        // Trigger initial count
        if (metaDesc.value.length > 0) {
            seoDescCount.textContent = metaDesc.value.length + '/160 characters';
            if (metaDesc.value.length > 160) {
                seoDescCount.classList.remove('text-primary');
                seoDescCount.classList.add('text-danger');
            }
        }
    }
});
</script>

<?php endif; ?>

<?php include '../layout/admin/footer.php'; ?>
