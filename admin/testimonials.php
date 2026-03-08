<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/testimonials.php';

requireAdminLogin();

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$id = $_POST['id'] ?? $_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if this is a delete action first
    $post_action = $_POST['action'] ?? '';
    
    if ($post_action === 'delete') {
        // Handle delete directly - no validation needed
        $delete_id = intval($_POST['id'] ?? 0);
        if ($delete_id) {
            $testimonial = getTestimonialById($delete_id);
            if (!$testimonial) {
                $_SESSION['error'] = 'Testimonial not found.';
            } elseif (deleteTestimonial($delete_id)) {
                $_SESSION['success'] = 'Testimonial deleted successfully!';
            } else {
                $_SESSION['error'] = 'Failed to delete testimonial. Please try again.';
            }
        } else {
            $_SESSION['error'] = 'Invalid testimonial ID.';
        }
        redirect(ADMIN_URL . '/testimonials.php');
        exit;
    }
    
    // Handle create/update actions
    $data = [
        'client_name' => trim($_POST['client_name'] ?? ''),
        'client_initials' => trim($_POST['client_initials'] ?? ''),
        'position' => trim($_POST['position'] ?? ''),
        'company' => trim($_POST['company'] ?? ''),
        'content' => trim($_POST['content'] ?? ''),
        'rating' => intval($_POST['rating'] ?? 5),
        'avatar_type' => $_POST['avatar_type'] ?? 'initials',
        'avatar_color' => $_POST['avatar_color'] ?? '#4a6cf7',
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'display_order' => intval($_POST['display_order'] ?? 0),
        // SEO Fields
        'seo_title' => trim($_POST['seo_title'] ?? ''),
        'seo_description' => trim($_POST['seo_description'] ?? ''),
        'focus_keywords' => trim($_POST['focus_keywords'] ?? '')
    ];
    
    // Handle avatar image upload
    $avatar_uploaded = false;
    if (!empty($_FILES['avatar_image']['name'])) {
        $upload = uploadFile($_FILES['avatar_image'], 'testimonials');
        if ($upload['success']) {
            $data['avatar_image'] = $upload['filename'];
            $avatar_uploaded = true;
        } else {
            $_SESSION['error'] = 'Upload failed: ' . $upload['error'];
            redirect(ADMIN_URL . '/testimonials.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
            exit;
        }
    } elseif (!empty($_POST['existing_avatar_image'])) {
        $data['avatar_image'] = trim($_POST['existing_avatar_image']);
    }
    
    // Validate required fields
    $validation_errors = [];
    if (empty($data['client_name'])) {
        $validation_errors[] = 'Client name is required';
    }
    if (empty($data['content'])) {
        $validation_errors[] = 'Testimonial content is required';
    }
    if ($data['avatar_type'] === 'initials' && empty($data['client_initials'])) {
        $validation_errors[] = 'Client initials are required when avatar type is initials';
    }
    if ($data['avatar_type'] === 'image' && !$avatar_uploaded && empty($_POST['existing_avatar_image'])) {
        $validation_errors[] = 'Avatar image is required when avatar type is image';
    }
    
    if (!empty($validation_errors)) {
        $_SESSION['error'] = implode('<br>', $validation_errors);
        redirect(ADMIN_URL . '/testimonials.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
        exit;
    }
    
    if ($id) {
        if (updateTestimonial($id, $data)) {
            $_SESSION['success'] = 'Testimonial updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update testimonial. Please check all required fields.';
        }
    } else {
        if (createTestimonial($data)) {
            $_SESSION['success'] = 'Testimonial created successfully!';
        } else {
            $_SESSION['error'] = 'Failed to create testimonial. Please check all required fields.';
        }
    }
    
    redirect(ADMIN_URL . '/testimonials.php');
}

if ($action === 'delete' && $id) {
    // Check if this is a POST request
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Already handled above, just redirect
        redirect(ADMIN_URL . '/testimonials.php');
        exit;
    }
    
    // GET request delete
    $testimonial = getTestimonialById($id);
    if (!$testimonial) {
        $_SESSION['error'] = 'Testimonial not found.';
    } elseif (deleteTestimonial($id)) {
        $_SESSION['success'] = 'Testimonial deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete testimonial. Please try again.';
    }
    redirect(ADMIN_URL . '/testimonials.php');
}

$current_page = 'testimonials.php';
include '../layout/admin/header.php';

$page_title = getAdminPageTitle($action, [
    'list' => 'Testimonials Management',
    'create' => 'Add Testimonial',
    'edit' => 'Edit Testimonial'
]);
?>

<?php if ($action === 'list'): ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">Testimonials Management</h1>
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
            <table class="table table-hover" id="testimonials-table">
                <thead>
                    <tr>
                        <th data-sort="number">ID</th>
                        <th>Client</th>
                        <th>Company</th>
                        <th data-sort="number">Rating</th>
                        <th>Content</th>
                        <th>Featured</th>
                        <th>Status</th>
                        <th data-sort="number">Order</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $testimonials = getAllTestimonials(false);
                    $serial = 1;
                    foreach ($testimonials as $testimonial):
                    ?>
                    <tr>
                        <td><?php echo $serial++; ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if ($testimonial['avatar_type'] === 'image' && !empty($testimonial['avatar_image'])): ?>
                                    <img src="<?php echo UPLOAD_URL . 'testimonials/' . $testimonial['avatar_image']; ?>" 
                                         alt="<?php echo htmlspecialchars($testimonial['client_name']); ?>"
                                         class="client-avatar-small me-2 rounded-circle"
                                         style="width:40px;height:40px;object-fit:cover;">
                                <?php else: ?>
                                    <div class="client-avatar-small me-2" style="background-color: <?php echo $testimonial['avatar_color']; ?>;">
                                        <?php echo $testimonial['client_initials']; ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <strong><?php echo htmlspecialchars($testimonial['client_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($testimonial['position'] ?? ''); ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($testimonial['company'] ?? ''); ?></td>
                        <td>
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <i class="fas fa-star <?php echo ($i < $testimonial['rating']) ? 'text-warning' : 'text-muted'; ?>"></i>
                            <?php endfor; ?>
                        </td>
                        <td>
                            <div class="text-truncate" style="max-width: 300px;">
                                <?php echo htmlspecialchars($testimonial['content']); ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($testimonial['is_featured']): ?>
                                <i class="fas fa-star text-warning"></i>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($testimonial['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $testimonial['display_order']; ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="?action=edit&id=<?php echo $testimonial['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $testimonial['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" 
                                            onclick="return confirm('Are you sure you want to delete this testimonial?')">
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

<style>
.client-avatar-small {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 0.875rem;
}
</style>

<?php elseif ($action === 'create' || $action === 'edit'): ?>
<?php
$testimonial = $id ? getTestimonialById($id) : null;

// Auto-generate initials if not provided
if ($testimonial && empty($testimonial['client_initials'])) {
    $testimonial['client_initials'] = getInitials($testimonial['client_name']);
}
?>
<div class="page-header mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <h1 class="page-title mb-0"><?php echo $id ? 'Edit Testimonial' : 'Add Testimonial'; ?></h1>
        <a href="testimonials.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to List</span><span class="d-inline d-md-none">Back</span>
        </a>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="testimonialTab" role="tablist">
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
            <div class="tab-content" id="testimonialTabContent">
                <!-- Basic Info Tab -->
                <div class="tab-pane fade show active" id="basic">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="client_name" class="form-label">Client Name *</label>
                                <input type="text" class="form-control" id="client_name" name="client_name" 
                                       value="<?php echo htmlspecialchars($testimonial['client_name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="client_initials" class="form-label">Client Initials *</label>
                                        <input type="text" class="form-control" id="client_initials" name="client_initials" 
                                               value="<?php echo htmlspecialchars($testimonial['client_initials'] ?? ''); ?>" required maxlength="2">
                                        <small class="text-muted">Two-letter initials for avatar display (used if avatar type is 'initials')</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="position" class="form-label">Position</label>
                                        <input type="text" class="form-control" id="position" name="position" 
                                               value="<?php echo htmlspecialchars($testimonial['position'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="company" class="form-label">Company</label>
                                <input type="text" class="form-control" id="company" name="company" 
                                       value="<?php echo htmlspecialchars($testimonial['company'] ?? ''); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label for="content" class="form-label">Testimonial Content *</label>
                                <textarea class="form-control" id="content" name="content" rows="5" required><?php echo htmlspecialchars($testimonial['content'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <!-- Avatar Type Selection -->
                            <div class="mb-3">
                                <label class="form-label">Avatar Type *</label>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="avatar_type" id="avatar_type_initials" value="initials" 
                                           <?php echo ($testimonial['avatar_type'] ?? 'initials') === 'initials' ? 'checked' : ''; ?> autocomplete="off">
                                    <label class="btn btn-outline-primary" for="avatar_type_initials">
                                        <i class="fas fa-font me-1"></i> Initials
                                    </label>
                                    
                                    <input type="radio" class="btn-check" name="avatar_type" id="avatar_type_image" value="image" 
                                           <?php echo ($testimonial['avatar_type'] ?? '') === 'image' ? 'checked' : ''; ?> autocomplete="off">
                                    <label class="btn btn-outline-primary" for="avatar_type_image">
                                        <i class="fas fa-image me-1"></i> Image
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Initials Color (shown when avatar type is 'initials') -->
                            <div class="mb-3" id="initials_container">
                                <label for="avatar_color" class="form-label">Avatar Color *</label>
                                <input type="color" class="form-control form-control-color" id="avatar_color" name="avatar_color" 
                                       value="<?php echo htmlspecialchars($testimonial['avatar_color'] ?? '#4a6cf7'); ?>" required>
                                <small class="text-muted">Color for the client avatar background</small>
                            </div>
                            
                            <!-- Avatar Image Upload (shown when avatar type is 'image') -->
                            <div class="mb-3" id="avatar_image_container" style="display:none;">
                                <label for="avatar_image" class="form-label">Avatar Image *</label>
                                <div class="image-upload-container">
                                    <?php if (!empty($testimonial['avatar_image'])): ?>
                                        <img src="<?php echo UPLOAD_URL . 'testimonials/' . $testimonial['avatar_image']; ?>" 
                                             alt="Avatar Image" class="img-fluid mb-3 avatar-preview rounded-circle" 
                                             style="width:100px;height:100px;object-fit:cover;">
                                        <input type="hidden" name="existing_avatar_image" value="<?php echo htmlspecialchars($testimonial['avatar_image']); ?>">
                                    <?php else: ?>
                                        <div class="upload-placeholder">
                                            <i class="fas fa-cloud-upload-alt fa-3x mb-3 text-muted"></i>
                                            <p class="text-muted">Click to upload avatar image</p>
                                        </div>
                                        <img src="" alt="" class="img-fluid mb-3 avatar-preview rounded-circle" 
                                             style="width:100px;height:100px;object-fit:cover;display:none;">
                                    <?php endif; ?>
                                    <input type="file" class="form-control avatar-upload" name="avatar_image" accept="image/*">
                                </div>
                                <small class="text-muted">Recommended size: 200x200px (square image)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="rating" class="form-label">Rating *</label>
                                <select class="form-control" id="rating" name="rating" required>
                                    <option value="5" <?php echo ($testimonial['rating'] ?? 5) == 5 ? 'selected' : ''; ?>>★★★★★ (5)</option>
                                    <option value="4" <?php echo ($testimonial['rating'] ?? 5) == 4 ? 'selected' : ''; ?>>★★★★☆ (4)</option>
                                    <option value="3" <?php echo ($testimonial['rating'] ?? 5) == 3 ? 'selected' : ''; ?>>★★★☆☆ (3)</option>
                                    <option value="2" <?php echo ($testimonial['rating'] ?? 5) == 2 ? 'selected' : ''; ?>>★★☆☆☆ (2)</option>
                                    <option value="1" <?php echo ($testimonial['rating'] ?? 5) == 1 ? 'selected' : ''; ?>>★☆☆☆☆ (1)</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="display_order" class="form-label">Display Order</label>
                                <input type="number" class="form-control" id="display_order" name="display_order" 
                                       value="<?php echo $testimonial['display_order'] ?? 0; ?>">
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="is_featured" name="is_featured" 
                                           <?php echo ($testimonial['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_featured">Featured Testimonial</label>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                           <?php echo ($testimonial['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- SEO Settings Tab -->
                <div class="tab-pane fade" id="seo">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="seo_title" class="form-label">SEO Title</label>
                                <input type="text" class="form-control" id="seo_title" name="seo_title" 
                                       value="<?php echo htmlspecialchars($testimonial['seo_title'] ?? ''); ?>" 
                                       placeholder="<?php echo htmlspecialchars($testimonial['client_name'] ?? ''); ?> Review | Your Site Name">
                                <small class="text-muted">Recommended: 50-60 characters. Leave empty to use default title.</small>
                                <div class="form-text text-primary" id="seo_title_count">0/60 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="seo_description" class="form-label">Meta Description</label>
                                <textarea class="form-control" id="seo_description" name="seo_description" rows="4" 
                                          placeholder="Brief description for search engines"><?php echo htmlspecialchars($testimonial['seo_description'] ?? ''); ?></textarea>
                                <small class="text-muted">Recommended: 150-160 characters</small>
                                <div class="form-text text-primary" id="seo_desc_count">0/160 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="focus_keywords" class="form-label">Focus Keywords</label>
                                <input type="text" class="form-control" id="focus_keywords" name="focus_keywords" 
                                       value="<?php echo htmlspecialchars($testimonial['focus_keywords'] ?? ''); ?>" 
                                       placeholder="e.g., testimonial, review, client feedback">
                                <small class="text-muted">Comma-separated keywords</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <!-- SEO Preview -->
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6><i class="fas fa-eye me-2"></i>Search Engine Preview</h6>
                                    <div class="seo-preview mt-3">
                                        <div class="preview-title" id="preview_title">
                                            <?php echo !empty($testimonial['seo_title']) ? htmlspecialchars($testimonial['seo_title']) : (htmlspecialchars($testimonial['client_name'] ?? 'Client Name') . ' Review | Your Site Name'); ?>
                                        </div>
                                        <div class="preview-url" id="preview_url">
                                            <?php echo BASE_URL; ?>/testimonials
                                        </div>
                                        <div class="preview-description" id="preview_description">
                                            <?php echo !empty($testimonial['seo_description']) ? htmlspecialchars($testimonial['seo_description']) : htmlspecialchars($testimonial['content'] ?? 'Testimonial content will appear here...'); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i> Save Testimonial
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Avatar type toggle
    function toggleAvatarFields() {
        var avatarType = document.querySelector('input[name="avatar_type"]:checked');
        if (avatarType) {
            avatarType = avatarType.value;
        }
        
        var initialsContainer = document.getElementById('initials_container');
        var avatarImageContainer = document.getElementById('avatar_image_container');
        var clientInitials = document.getElementById('client_initials');
        var avatarColor = document.getElementById('avatar_color');
        
        if (avatarType === 'image') {
            if (initialsContainer) initialsContainer.style.display = 'none';
            if (avatarImageContainer) avatarImageContainer.style.display = 'block';
            if (clientInitials) clientInitials.required = false;
            if (avatarColor) avatarColor.required = false;
        } else {
            if (initialsContainer) initialsContainer.style.display = 'block';
            if (avatarImageContainer) avatarImageContainer.style.display = 'none';
            if (clientInitials) clientInitials.required = true;
            if (avatarColor) avatarColor.required = true;
        }
    }
    
    var avatarTypeInputs = document.querySelectorAll('input[name="avatar_type"]');
    avatarTypeInputs.forEach(function(input) {
        input.addEventListener('change', toggleAvatarFields);
    });
    toggleAvatarFields();
    
    // Auto-generate initials from client name
    var clientNameInput = document.getElementById('client_name');
    var clientInitialsInput = document.getElementById('client_initials');
    
    if (clientNameInput && clientInitialsInput) {
        clientNameInput.addEventListener('blur', function() {
            if (!clientInitialsInput.value || clientInitialsInput.dataset.autoGenerated === 'true') {
                var name = this.value;
                var words = name.split(' ');
                var initials = '';
                
                words.forEach(function(word) {
                    if (word.length > 0) {
                        initials += word[0].toUpperCase();
                    }
                });
                
                clientInitialsInput.value = initials.substring(0, 2);
                clientInitialsInput.dataset.autoGenerated = 'true';
            }
        });
    }
    
    // SEO title character counter and preview
    var seoTitle = document.getElementById('seo_title');
    var seoTitleCount = document.getElementById('seo_title_count');
    var previewTitle = document.getElementById('preview_title');
    
    if (seoTitle && seoTitleCount) {
        seoTitle.addEventListener('input', function() {
            var length = this.value.length;
            seoTitleCount.textContent = length + '/60 characters';
            
            if (length > 60) {
                seoTitleCount.classList.remove('text-primary');
                seoTitleCount.classList.add('text-danger');
            } else {
                seoTitleCount.classList.remove('text-danger');
                seoTitleCount.classList.add('text-primary');
            }
            
            // Update preview
            if (previewTitle) {
                previewTitle.textContent = this.value || (clientNameInput ? clientNameInput.value : 'Client Name') + ' Review | Your Site Name';
            }
        });
    }
    
    // SEO description character counter and preview
    var seoDesc = document.getElementById('seo_description');
    var seoDescCount = document.getElementById('seo_desc_count');
    var previewDesc = document.getElementById('preview_description');
    var contentInput = document.getElementById('content');
    
    if (seoDesc && seoDescCount) {
        seoDesc.addEventListener('input', function() {
            var length = this.value.length;
            seoDescCount.textContent = length + '/160 characters';
            
            if (length > 160) {
                seoDescCount.classList.remove('text-primary');
                seoDescCount.classList.add('text-danger');
            } else {
                seoDescCount.classList.remove('text-danger');
                seoDescCount.classList.add('text-primary');
            }
            
            // Update preview
            if (previewDesc) {
                previewDesc.textContent = this.value || (contentInput ? contentInput.value : 'Testimonial content will appear here...');
            }
        });
    }
});
</script>
<?php endif; ?>

<?php include '../layout/admin/footer.php'; ?>
