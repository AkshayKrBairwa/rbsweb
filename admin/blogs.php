<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../app/seo_helper.php';
require_once '../modules/blogs.php';

requireAdminLogin();

$current_page = 'blogs.php';
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$id = $_POST['id'] ?? $_GET['id'] ?? 0;

// Handle delete action FIRST before any POST processing
if ($action === 'delete' && $id) {
    if (deleteBlog($id)) {
        $_SESSION['success'] = 'Blog post deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete blog post.';
    }
    redirect(ADMIN_URL . '/blogs.php');
}

// Handle toggle_publish action before any POST processing
if ($action === 'toggle_publish' && $id) {
    $blog = getBlogById($id);
    if ($blog) {
        $new_status = $blog['is_published'] ? 0 : 1;
        $db = getDB();
        $stmt = $db->prepare("UPDATE blogs SET is_published = ?, published_at = ? WHERE id = ?");
        
        if ($new_status && !empty($_POST['publish_date'])) {
            // Use the date from the form
            $published_at = date('Y-m-d H:i:s', strtotime($_POST['publish_date']));
        } elseif ($new_status) {
            // Publish immediately - use current date
            $published_at = date('Y-m-d H:i:s');
        } else {
            // Unpublish - set to null
            $published_at = null;
        }
        
        $stmt->bind_param("isi", $new_status, $published_at, $id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Blog post ' . ($new_status ? 'published' : 'unpublished') . ' successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update blog post status.';
        }
    }
    redirect(ADMIN_URL . '/blogs.php');
}

/**
 * Save SEO data to seo_data table using helper function
 */
function saveBlogSEOToCentralizedTable($blog_id, $slug, $data) {
    $page_slug = 'blog/' . $slug;
    return saveSEOData($page_slug, $data, 'blog');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = cleanInput($_POST['title'] ?? '');
    
    // Generate slug from title if empty
    $slug = cleanInput($_POST['slug'] ?? '');
    if (empty($slug) && !empty($title)) {
        $slug = strtolower(trim($title ?? ''));
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = preg_replace('/\s+/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
    }
    
    // Check if slug is still empty, generate a unique one
    if (empty($slug)) {
        $slug = 'blog-' . time();
    }
    
    $data = [
        'title' => $title,
        'slug' => $slug,
        'excerpt' => cleanInput($_POST['excerpt'] ?? ''),
        'content' => $_POST['content'] ?? '',
        'category' => cleanInput($_POST['category'] ?? ''),
        'tags' => cleanInput($_POST['tags'] ?? ''),
        'author' => cleanInput($_POST['author'] ?? ''),
        'read_time' => cleanInput($_POST['read_time'] ?? ''),
        'featured_image' => null,
        'is_published' => isset($_POST['is_published']) ? 1 : 0,
        'published_at' => !empty($_POST['published_at']) ? date('Y-m-d H:i:s', strtotime($_POST['published_at'])) : (isset($_POST['is_published']) ? date('Y-m-d H:i:s') : null)
    ];
    
    // SEO Data - will be saved to seo_data table
    $seo_data = [
        'meta_title' => cleanInput($_POST['meta_title'] ?? ''),
        'meta_description' => cleanInput($_POST['meta_description'] ?? ''),
        'focus_keywords' => cleanInput($_POST['focus_keywords'] ?? ''),
        'canonical_url' => cleanInput($_POST['canonical_url'] ?? ''),
        'og_image' => cleanInput($_POST['og_image'] ?? '')
    ];
    
    // Handle featured image upload
    if (!empty($_FILES['featured_image']['name'])) {
        $upload = uploadFile($_FILES['featured_image'], 'blogs');
        if ($upload['success']) {
            $data['featured_image'] = $upload['filename'];
        }
    } elseif (!empty($_POST['existing_image'])) {
        $data['featured_image'] = cleanInput($_POST['existing_image']);
    }
    
    if ($id) {
        // Get existing slug for SEO
        $existing_blog = getBlogById($id);
        $old_slug = $existing_blog['slug'] ?? '';
        
        if (updateBlog($id, $data)) {
            // Save SEO to centralized seo_data table
            saveBlogSEOToCentralizedTable($id, $slug, $seo_data);
            
            // Also update SEO for old slug if slug changed (delete old entry)
            if ($old_slug && $old_slug !== $slug) {
                $db = getDB();
                $old_page_slug = 'blog/' . $old_slug;
                $stmt = $db->prepare("DELETE FROM seo_data WHERE page_slug = ?");
                $stmt->bind_param("s", $old_page_slug);
                $stmt->execute();
            }
            
            $_SESSION['success'] = 'Blog post updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update blog post.';
        }
    } else {
        if (createBlog($data)) {
            // Get the created blog's ID and slug for SEO
            $new_blog = getBlogBySlug($slug);
            if ($new_blog) {
                saveBlogSEOToCentralizedTable($new_blog['id'], $slug, $seo_data);
            }
            $_SESSION['success'] = 'Blog post created successfully!';
        } else {
            $_SESSION['error'] = 'Failed to create blog post.';
        }
    }
    
    redirect(ADMIN_URL . '/blogs.php');
}

$use_editor = ($action === 'create' || $action === 'edit');

// Include header
include '../layout/admin/header.php';

// Set page title
$page_title = getAdminPageTitle($action, [
    'list' => 'Blog Management',
    'create' => 'Add New Blog Post',
    'edit' => 'Edit Blog Post'
]);
?>

<?php if ($action === 'list'): ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="page-title">Blog Management</h1>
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
            <table class="table table-hover table-card-view" id="blogs-table">
                <thead>
                    <tr>
                        <th data-sort="number">ID</th>
                        <th>Featured Image</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Author</th>
                        <th data-sort="number">Views</th>
                        <th>Status</th>
                        <th data-sort="date">Published</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $blogs = getAllBlogs(false);
                    $serial = 1;
                    foreach ($blogs as $blog):
                    ?>
                    <tr>
                        <td data-label="ID"><?php echo $serial++; ?></td>
                        <td data-label="Image">
                            <?php if ($blog['featured_image']): ?>
                                <img src="<?php echo BASE_URL; ?>/assets/uploads/blogs/<?php echo $blog['featured_image']; ?>" 
                                     alt="<?php echo htmlspecialchars($blog['title']); ?>" 
                                     style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px;">
                            <?php else: ?>
                                <div style="width: 60px; height: 40px; background: #e9ecef; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-image text-muted"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Title">
                            <strong><?php echo htmlspecialchars($blog['title']); ?></strong>
                            <?php if (!empty($blog['is_featured'])): ?>
                                <span class="badge bg-warning text-dark ms-1">Featured</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Category"><?php echo htmlspecialchars($blog['category'] ?? '-'); ?></td>
                        <td data-label="Author"><?php echo htmlspecialchars($blog['author'] ?? '-'); ?></td>
                        <td data-label="Views"><?php echo number_format($blog['views'] ?? 0); ?></td>
                        <td data-label="Status">
                            <?php if ($blog['is_published']): ?>
                                <span class="badge bg-success">Published</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Draft</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Published"><?php echo formatDate($blog['published_at'] ?: $blog['created_at'], 'M d, Y') ?: '-'; ?></td>
                        <td data-label="Actions">
                            <div class="d-flex gap-1">
                                <a href="?action=edit&id=<?php echo $blog['id']; ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($blog['is_published']): ?>
                                <a href="?action=toggle_publish&id=<?php echo $blog['id']; ?>" 
                                   class="btn btn-outline-warning btn-sm" 
                                   title="Unpublish">
                                    <i class="fas fa-eye-slash"></i>
                                </a>
                                <?php else: ?>
                                <button type="button" class="btn btn-outline-success btn-sm" 
                                        data-bs-toggle="modal" data-bs-target="#publishModal" 
                                        data-id="<?php echo $blog['id']; ?>"
                                        title="Publish">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php endif; ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $blog['id']; ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm confirm-delete" title="Delete"
                                            onclick="return confirm('Are you sure you want to delete this blog?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($blogs)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                <p class="mb-0">No blog posts found.</p>
                                <a href="?action=create" class="btn btn-primary mt-2">Create your first blog post</a>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php elseif ($action === 'create' || $action === 'edit'): ?>
<?php
// Get current logged-in user for author field
$currentAdmin = getCurrentAdmin();
$defaultAuthor = $currentAdmin ? $currentAdmin['full_name'] : ($currentAdmin ? $currentAdmin['username'] : '');
$blog = $action === 'edit' && $id ? getBlogById($id) : null;

// Fetch SEO data from seo_data table and merge with blog data
if ($blog && $id) {
    $db = getDB();
    $page_slug = 'blog/' . $blog['slug'];
    $stmt = $db->prepare("SELECT * FROM seo_data WHERE page_slug = ?");
    $stmt->bind_param("s", $page_slug);
    $stmt->execute();
    $seo_result = $stmt->get_result();
    $seo_data = $seo_result->fetch_assoc();
    $stmt->close();
    
    // Merge SEO data into blog array with proper field name mapping
    if ($seo_data) {
        // Map seo_data fields to blog form fields
        $blog['meta_title'] = $seo_data['page_title'] ?? '';
        $blog['meta_description'] = $seo_data['meta_description'] ?? '';
        $blog['focus_keywords'] = $seo_data['meta_keywords'] ?? '';
        $blog['canonical_url'] = $seo_data['canonical_url'] ?? '';
        $blog['og_title'] = $seo_data['og_title'] ?? '';
        $blog['og_description'] = $seo_data['og_description'] ?? '';
        $blog['og_image'] = $seo_data['og_image'] ?? '';
    }
}
?>
<div class="page-header mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <h1 class="page-title mb-0"><?php echo $action === 'edit' ? 'Edit Blog Post' : 'Add New Blog Post'; ?></h1>
        <a href="blogs.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to Blogs</span><span class="d-inline d-md-none">Back</span>
        </a>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="blogTab" role="tablist">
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
        <form method="POST" action="?action=save<?php echo $id ? '&id=' . $id : ''; ?>" enctype="multipart/form-data">
            <div class="tab-content" id="blogTabContent">
                <!-- Basic Info Tab -->
                <div class="tab-pane fade show active" id="basic">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="title" class="form-label">Title *</label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo htmlspecialchars($blog['title'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="slug" class="form-label">Slug</label>
                                <div class="input-group">
                                    <span class="input-group-text">/blog/</span>
                                    <input type="text" class="form-control" id="slug" name="slug" 
                                           value="<?php echo htmlspecialchars($blog['slug'] ?? ''); ?>" 
                                           placeholder="auto-generated-from-title">
                                </div>
                                <small class="text-muted">Leave empty to auto-generate from title</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="excerpt" class="form-label">Excerpt</label>
                                <textarea class="form-control" id="excerpt" name="excerpt" rows="3" 
                                          placeholder="Brief summary of the blog post"><?php echo htmlspecialchars($blog['excerpt'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="content" class="form-label">Content *</label>
                                <textarea class="form-control editor" id="content" name="content" rows="15"><?php echo $blog['content'] ?? ''; ?></textarea>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <!-- Publish Settings -->
                            <div class="mb-4">
                                <label class="form-label">Featured Image</label>
                                <div class="image-upload-container">
                                    <?php if (!empty($blog['featured_image'])): ?>
                                        <img src="<?php echo BASE_URL; ?>/assets/uploads/blogs/<?php echo $blog['featured_image']; ?>" 
                                             alt="Featured Image" class="image-preview img-thumbnail mb-2" 
                                             style="max-width: 100%; max-height: 200px;">
                                        <input type="hidden" name="existing_image" value="<?php echo $blog['featured_image']; ?>">
                                    <?php else: ?>
                                        <div class="upload-placeholder text-center py-4 border rounded bg-light">
                                            <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-2"></i>
                                            <p class="text-muted mb-0">Click to upload image</p>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="image-upload" id="featured_image" name="featured_image" accept="image/*">
                                </div>
                                <small class="text-muted">Recommended size: 1200x630 pixels</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="category" class="form-label">Category</label>
                                <input type="text" class="form-control" id="category" name="category" 
                                       value="<?php echo htmlspecialchars($blog['category'] ?? ''); ?>" 
                                       placeholder="e.g., Technology, Business">
                            </div>
                            
                            <div class="mb-3">
                                <label for="tags" class="form-label">Tags</label>
                                <input type="text" class="form-control" id="tags" name="tags" 
                                       value="<?php echo htmlspecialchars($blog['tags'] ?? ''); ?>"
                                       placeholder="Separate tags with commas">
                            </div>
                            
                            <div class="mb-3">
                                <label for="author" class="form-label">Author</label>
                                <input type="text" class="form-control" id="author" name="author" 
                                       value="<?php echo htmlspecialchars($blog['author'] ?? $defaultAuthor); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label for="read_time" class="form-label">Read Time</label>
                                <input type="text" class="form-control" id="read_time" name="read_time" 
                                       value="<?php echo htmlspecialchars($blog['read_time'] ?? ''); ?>"
                                       placeholder="e.g., 5 min read">
                            </div>
                            
                            <div class="form-check mb-3">
                                <input type="checkbox" class="form-check-input" id="is_published" name="is_published" 
                                       <?php echo (isset($blog['is_published']) && $blog['is_published']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_published">Publish immediately</label>
                            </div>
                            
                            <div class="mb-3">
                                <label for="published_at" class="form-label">Published Date</label>
                                <input type="datetime-local" class="form-control" id="published_at" name="published_at" 
                                       value="<?php echo !empty($blog['published_at']) ? date('Y-m-d\TH:i', strtotime($blog['published_at'])) : ''; ?>">
                                <small class="text-muted">Set a future date to schedule publication</small>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i> Save Blog Post
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- SEO Settings Tab -->
                <div class="tab-pane fade" id="seo">
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>SEO Settings:</strong> These settings are saved to the centralized seo_data table. 
                        Blog SEO is managed here and displayed in General SEO Management.
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="meta_title" class="form-label">Meta Title</label>
                                <input type="text" class="form-control" id="meta_title" name="meta_title" 
                                       value="<?php echo htmlspecialchars($blog['meta_title'] ?? ''); ?>" 
                                       placeholder="<?php echo htmlspecialchars($blog['title'] ?? ''); ?> | Your Site Name">
                                <small class="text-muted">Recommended: 50-60 characters. Leave empty to use default title.</small>
                                <div class="form-text text-primary" id="meta_title_count">0/60 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="meta_description" class="form-label">Meta Description</label>
                                <textarea class="form-control" id="meta_description" name="meta_description" rows="4" 
                                          placeholder="Brief description for search engines"><?php echo htmlspecialchars($blog['meta_description'] ?? ''); ?></textarea>
                                <small class="text-muted">Recommended: 150-160 characters</small>
                                <div class="form-text text-primary" id="meta_desc_count">0/160 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="focus_keywords" class="form-label">Focus Keywords</label>
                                <input type="text" class="form-control" id="focus_keywords" name="focus_keywords" 
                                       value="<?php echo htmlspecialchars($blog['focus_keywords'] ?? ''); ?>" 
                                       placeholder="e.g., blog, tutorial, guide">
                                <small class="text-muted">Comma-separated keywords</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="canonical_url" class="form-label">Canonical URL</label>
                                <input type="text" class="form-control" id="canonical_url" name="canonical_url" 
                                       value="<?php echo htmlspecialchars($blog['canonical_url'] ?? ''); ?>" 
                                       placeholder="Leave empty to use default URL">
                            </div>
                            
                            <div class="mb-3">
                                <label for="og_image" class="form-label">Social Share Image</label>
                                <input type="text" class="form-control" id="og_image" name="og_image" 
                                       value="<?php echo htmlspecialchars($blog['og_image'] ?? ''); ?>" 
                                       placeholder="URL to social share image">
                                <small class="text-muted">Recommended size: 1200x630 pixels</small>
                            </div>
                            
                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i> Save SEO Settings
                                </button>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <!-- SEO Preview - Google Style -->
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6><i class="fas fa-search me-2"></i>Google Search Preview</h6>
                                    <div class="google-preview mt-3" style="font-family: arial, sans-serif; padding: 10px; background: #fff; border-radius: 8px;">
                                        <div class="preview-title" id="preview_title" style="color: #1a0dab; font-size: 20px; cursor: pointer; text-decoration: none; display: block; margin-bottom: 3px; line-height: 1.3;">
                                            <?php echo !empty($blog['meta_title']) ? htmlspecialchars($blog['meta_title']) : htmlspecialchars($blog['title'] ?? 'Blog Post Title'); ?>
                                        </div>
                                        <div class="preview-url" id="preview_url" style="color: #006621; font-size: 14px; line-height: 1.3; display: block; margin-bottom: 3px;">
                                            <span style="color: #545252;">▶ </span><?php echo BASE_URL; ?>/blog/<span id="preview_slug"><?php echo htmlspecialchars($blog['slug'] ?? 'blog-slug'); ?></span>
                                        </div>
                                        <div class="preview-description" id="preview_description" style="color: #4d5156; font-size: 14px; line-height: 1.58; display: block;">
                                            <?php echo !empty($blog['meta_description']) ? htmlspecialchars($blog['meta_description']) : htmlspecialchars($blog['excerpt'] ?? 'Blog description will appear here...'); ?>
                                        </div>
                                    </div>
                                    <small class="text-muted mt-2 d-block"><i class="fas fa-info-circle me-1"></i>This preview shows how your page will appear in Google search results</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // SEO title character counter
    var metaTitle = document.getElementById('meta_title');
    var metaTitleCount = document.getElementById('meta_title_count');
    
    if (metaTitle && metaTitleCount) {
        metaTitle.addEventListener('input', function() {
            var length = this.value.length;
            metaTitleCount.textContent = length + '/60 characters';
            
            if (length > 60) {
                metaTitleCount.classList.remove('text-primary');
                metaTitleCount.classList.add('text-danger');
            } else {
                metaTitleCount.classList.remove('text-danger');
                metaTitleCount.classList.add('text-primary');
            }
        });
        
        if (metaTitle.value.length > 0) {
            metaTitleCount.textContent = metaTitle.value.length + '/60 characters';
            if (metaTitle.value.length > 60) {
                metaTitleCount.classList.remove('text-primary');
                metaTitleCount.classList.add('text-danger');
            }
        }
    }
    
    // Meta description character counter
    var metaDesc = document.getElementById('meta_description');
    var metaDescCount = document.getElementById('meta_desc_count');
    
    if (metaDesc && metaDescCount) {
        metaDesc.addEventListener('input', function() {
            var length = this.value.length;
            metaDescCount.textContent = length + '/160 characters';
            
            if (length > 160) {
                metaDescCount.classList.remove('text-primary');
                metaDescCount.classList.add('text-danger');
            } else {
                metaDescCount.classList.remove('text-danger');
                metaDescCount.classList.add('text-primary');
            }
        });
        
        if (metaDesc.value.length > 0) {
            metaDescCount.textContent = metaDesc.value.length + '/160 characters';
            if (metaDesc.value.length > 160) {
                metaDescCount.classList.remove('text-primary');
                metaDescCount.classList.add('text-danger');
            }
        }
    }
    
    // Auto-generate slug from title
    var titleInput = document.getElementById('title');
    var slugInput = document.getElementById('slug');
    var previewSlug = document.getElementById('preview_slug');
    
    if (titleInput && slugInput) {
        titleInput.addEventListener('blur', function() {
            if (!slugInput.value) {
                var slug = this.value.toLowerCase().trim()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
                slugInput.value = slug;
                if (previewSlug) previewSlug.textContent = slug;
            }
        });
    }
    
    // Update preview on input
    var previewTitle = document.getElementById('preview_title');
    var previewDescription = document.getElementById('preview_description');
    
    if (metaTitle) {
        metaTitle.addEventListener('input', function() {
            if (previewTitle) {
                previewTitle.textContent = this.value || (titleInput ? titleInput.value : 'Blog Post Title');
            }
        });
    }
    
    if (metaDesc) {
        metaDesc.addEventListener('input', function() {
            if (previewDescription) {
                previewDescription.textContent = this.value || 'Blog description will appear here...';
            }
        });
    }
    
    if (slugInput && previewSlug) {
        slugInput.addEventListener('input', function() {
            previewSlug.textContent = this.value || 'blog-slug';
        });
    }
});
</script>

<!-- Publish Modal -->
<div class="modal fade" id="publishModal" tabindex="-1" aria-labelledby="publishModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="publishModalLabel">Publish Blog Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="?action=toggle_publish">
                <div class="modal-body">
                    <input type="hidden" name="id" id="publish_blog_id">
                    <div class="mb-3">
                        <label for="publish_date" class="form-label">Publish Date</label>
                        <input type="datetime-local" class="form-control" id="publish_date" name="publish_date">
                        <small class="text-muted">Leave empty to publish immediately</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-eye me-2"></i>Publish
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var publishModal = document.getElementById('publishModal');
    if (publishModal) {
        publishModal.addEventListener('show.bs.modal', function(event) {
            var button = event.relatedTarget;
            var blogId = button.getAttribute('data-id');
            document.getElementById('publish_blog_id').value = blogId;
        });
    }
});
</script>

<?php include '../layout/admin/footer.php'; ?>
