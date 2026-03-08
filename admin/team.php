<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/team.php';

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
            $member = getTeamMemberById($delete_id);
            if (!$member) {
                $_SESSION['error'] = 'Team member not found.';
            } elseif (deleteTeamMember($delete_id)) {
                $_SESSION['success'] = 'Team member deleted successfully!';
            } else {
                $_SESSION['error'] = 'Failed to delete team member. Please try again.';
            }
        } else {
            $_SESSION['error'] = 'Invalid team member ID.';
        }
        redirect(ADMIN_URL . '/team.php');
        exit;
    }
    
    // Handle create/update actions
    // Convert individual social fields to JSON
    $social_links = [
        'facebook' => trim($_POST['social_facebook'] ?? ''),
        'twitter' => trim($_POST['social_twitter'] ?? ''),
        'instagram' => trim($_POST['social_instagram'] ?? ''),
        'linkedin' => trim($_POST['social_linkedin'] ?? '')
    ];
    
    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'position' => trim($_POST['position'] ?? ''),
        'bio' => trim($_POST['bio'] ?? ''),
        'image' => '',
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'social_links' => json_encode($social_links),
        'display_order' => intval($_POST['display_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        // SEO Fields
        'seo_title' => trim($_POST['seo_title'] ?? ''),
        'seo_description' => trim($_POST['seo_description'] ?? ''),
        'focus_keywords' => trim($_POST['focus_keywords'] ?? '')
    ];
    
    // Handle image upload
    $image_uploaded = false;
    if (!empty($_FILES['image']['name'])) {
        $upload = uploadFile($_FILES['image'], 'team');
        if ($upload['success']) {
            $data['image'] = $upload['filename'];
            $image_uploaded = true;
        } else {
            $_SESSION['error'] = 'Upload failed: ' . $upload['error'];
            redirect(ADMIN_URL . '/team.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
            exit;
        }
    } elseif (!empty($_POST['existing_image'])) {
        $data['image'] = trim($_POST['existing_image']);
    }
    
    // Validate required fields
    $validation_errors = [];
    if (empty($data['name'])) {
        $validation_errors[] = 'Name is required';
    }
    if (empty($data['position'])) {
        $validation_errors[] = 'Position is required';
    }
    if (empty($data['bio'])) {
        $validation_errors[] = 'Bio is required';
    }
    
    if (!empty($validation_errors)) {
        $_SESSION['error'] = implode('<br>', $validation_errors);
        redirect(ADMIN_URL . '/team.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
        exit;
    }
    
    if ($id) {
        if (updateTeamMember($id, $data)) {
            $_SESSION['success'] = 'Team member updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update team member. Please check all required fields.';
        }
    } else {
        if (createTeamMember($data)) {
            $_SESSION['success'] = 'Team member created successfully!';
        } else {
            $_SESSION['error'] = 'Failed to create team member. Please check all required fields.';
        }
    }
    
    redirect(ADMIN_URL . '/team.php');
}

if ($action === 'delete' && $id) {
    // Check if this is a POST request
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Already handled above, just redirect
        redirect(ADMIN_URL . '/team.php');
        exit;
    }
    
    // GET request delete
    $member = getTeamMemberById($id);
    if (!$member) {
        $_SESSION['error'] = 'Team member not found.';
    } elseif (deleteTeamMember($id)) {
        $_SESSION['success'] = 'Team member deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete team member. Please try again.';
    }
    redirect(ADMIN_URL . '/team.php');
}

$current_page = 'team.php';
include '../layout/admin/header.php';

$page_title = getAdminPageTitle($action, [
    'list' => 'Team Management',
    'create' => 'Add Team Member',
    'edit' => 'Edit Team Member'
]);
?>

<?php if ($action === 'list'): ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="page-title">Team Management</h1>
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
            <table class="table table-hover table-card-view" id="team-table">
                <thead>
                    <tr>
                        <th data-sort="number">ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th data-sort="number">Order</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $team_members = getAllTeamMembers(false);
                    $serial = 1;
                    foreach ($team_members as $member):
                    ?>
                    <tr>
                        <td data-label="ID"><?php echo $serial++; ?></td>
                        <td data-label="Image">
                            <?php if (!empty($member['image'])): ?>
                                <img src="<?php echo BASE_URL . '/assets/uploads/team/' . $member['image']; ?>" 
                                     alt="<?php echo htmlspecialchars($member['name']); ?>" 
                                     style="width: 50px; height: 50px; object-fit: cover; border-radius: 50%;">
                            <?php else: ?>
                                <div class="text-center text-muted">
                                    <i class="fas fa-user-circle fa-2x"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Name">
                            <strong><?php echo htmlspecialchars($member['name']); ?></strong>
                        </td>
                        <td data-label="Position"><?php echo htmlspecialchars($member['position']); ?></td>
                        <td data-label="Email"><?php echo htmlspecialchars($member['email']); ?></td>
                        <td data-label="Phone"><?php echo htmlspecialchars($member['phone']); ?></td>
                        <td data-label="Status">
                            <?php if ($member['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Order"><?php echo $member['display_order']; ?></td>
                        <td data-label="Actions">
                            <div class="d-flex gap-1">
                                <a href="?action=edit&id=<?php echo $member['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $member['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" 
                                            onclick="return confirm('Are you sure you want to delete this team member?')">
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
$member = $id ? getTeamMemberById($id) : null;
?>
<div class="page-header mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <h1 class="page-title mb-0"><?php echo $id ? 'Edit Team Member' : 'Add Team Member'; ?></h1>
        <a href="team.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to List</span><span class="d-inline d-md-none">Back</span>
        </a>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="teamTab" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" id="basic-tab" data-bs-toggle="tab" data-bs-target="#basic" type="button">
            <i class="fas fa-user me-2"></i>Team Member Info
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
            <div class="tab-content" id="teamTabContent">
                <!-- Basic Info Tab -->
                <div class="tab-pane fade show active" id="basic">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="name" class="form-label">Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($member['name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="position" class="form-label">Position *</label>
                                <input type="text" class="form-control" id="position" name="position" 
                                       value="<?php echo htmlspecialchars($member['position'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="bio" class="form-label">Bio *</label>
                                <textarea class="form-control" id="bio" name="bio" rows="4" required><?php echo htmlspecialchars($member['bio'] ?? ''); ?></textarea>
                                <small class="text-muted">Short biography/description</small>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($member['email'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($member['phone'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <?php
                            // Parse existing social links
                            $social_links = json_decode($member['social_links'] ?? '{"facebook": "", "twitter": "", "linkedin": "", "instagram": ""}', true);
                            ?>
                            <div class="card bg-light mb-3">
                                <div class="card-body">
                                    <h6 class="mb-3"><i class="fab fa-share-alt me-2"></i>Social Media Links</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="facebook" class="form-label"><i class="fab fa-facebook text-primary me-1"></i> Facebook</label>
                                                <input type="url" class="form-control" id="facebook" name="social_facebook" 
                                                       value="<?php echo htmlspecialchars($social_links['facebook'] ?? ''); ?>" 
                                                       placeholder="https://facebook.com/username">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="twitter" class="form-label"><i class="fab fa-twitter text-info me-1"></i> Twitter</label>
                                                <input type="url" class="form-control" id="twitter" name="social_twitter" 
                                                       value="<?php echo htmlspecialchars($social_links['twitter'] ?? ''); ?>" 
                                                       placeholder="https://twitter.com/username">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="instagram" class="form-label"><i class="fab fa-instagram text-danger me-1"></i> Instagram</label>
                                                <input type="url" class="form-control" id="instagram" name="social_instagram" 
                                                       value="<?php echo htmlspecialchars($social_links['instagram'] ?? ''); ?>" 
                                                       placeholder="https://instagram.com/username">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="linkedin" class="form-label"><i class="fab fa-linkedin text-primary me-1"></i> LinkedIn</label>
                                                <input type="url" class="form-control" id="linkedin" name="social_linkedin" 
                                                       value="<?php echo htmlspecialchars($social_links['linkedin'] ?? ''); ?>" 
                                                       placeholder="https://linkedin.com/in/username">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <!-- Profile Image -->
                            <div class="mb-4">
                                <label class="form-label">Profile Image</label>
                                <div class="image-upload-container">
                                    <?php if (!empty($member['image'])): ?>
                                        <img src="<?php echo BASE_URL . '/assets/uploads/team/' . $member['image']; ?>" 
                                             alt="Profile Image" class="img-fluid mb-3 image-preview rounded-circle" 
                                             style="width: 150px; height: 150px; object-fit: cover;">
                                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($member['image']); ?>">
                                    <?php else: ?>
                                        <div class="upload-placeholder">
                                            <i class="fas fa-user-circle fa-5x mb-3 text-muted"></i>
                                            <p class="text-muted">Click to upload profile image</p>
                                        </div>
                                        <img src="" alt="" class="img-fluid mb-3 image-preview rounded-circle" 
                                             style="width: 150px; height: 150px; object-fit: cover; display: none;">
                                    <?php endif; ?>
                                    <input type="file" class="form-control image-upload" name="image" accept="image/*">
                                </div>
                                <small class="text-muted">Recommended size: 400x400px (square image)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="display_order" class="form-label">Display Order</label>
                                <input type="number" class="form-control" id="display_order" name="display_order" 
                                       value="<?php echo $member['display_order'] ?? 0; ?>">
                            </div>
                            
                            <div class="mb-4">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                           <?php echo ($member['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i> Save Team Member
                                </button>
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
                                       value="<?php echo htmlspecialchars($member['seo_title'] ?? ''); ?>" 
                                       placeholder="<?php echo htmlspecialchars($member['name'] ?? ''); ?> | Your Site Name">
                                <small class="text-muted">Recommended: 50-60 characters. Leave empty to use default title.</small>
                                <div class="form-text text-primary" id="seo_title_count"><?php echo strlen($member['seo_title'] ?? ''); ?>/60 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="seo_description" class="form-label">SEO Description</label>
                                <textarea class="form-control" id="seo_description" name="seo_description" rows="4" 
                                          placeholder="Brief description for search engines"><?php echo htmlspecialchars($member['seo_description'] ?? ''); ?></textarea>
                                <small class="text-muted">Recommended: 150-160 characters</small>
                                <div class="form-text text-primary" id="seo_desc_count"><?php echo strlen($member['seo_description'] ?? ''); ?>/160 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="focus_keywords" class="form-label">Focus Keywords</label>
                                <input type="text" class="form-control" id="focus_keywords" name="focus_keywords" 
                                       value="<?php echo htmlspecialchars($member['focus_keywords'] ?? ''); ?>" 
                                       placeholder="e.g., team member, expert, <?php echo htmlspecialchars($member['name'] ?? ''); ?>">
                                <small class="text-muted">Comma-separated keywords</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>SEO Tips:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Include the team member's name in your SEO title</li>
                                    <li>Write a compelling meta description (150-160 chars)</li>
                                    <li>Use focus keywords naturally throughout content</li>
                                    <li>Include relevant keywords like position, expertise area</li>
                                </ul>
                            </div>
                            
                            <div class="card bg-light mt-3">
                                <div class="card-body">
                                    <h6><i class="fas fa-eye me-2"></i>Preview</h6>
                                    <div class="seo-preview mt-3">
                                        <p class="mb-1 text-primary" style="font-size: 18px;" id="preview_title">
                                            <?php echo !empty($member['seo_title']) ? htmlspecialchars($member['seo_title']) : (htmlspecialchars($member['name'] ?? 'Team Member') . ' | Your Site Name'); ?>
                                        </p>
                                        <p class="mb-1 text-success" style="font-size: 14px;" id="preview_url">
                                            <?php echo BASE_URL; ?>/team/<?php echo htmlspecialchars($member['name'] ?? 'team-member'); ?>
                                        </p>
                                        <p class="mb-0 text-muted" style="font-size: 13px;" id="preview_description">
                                            <?php echo !empty($member['seo_description']) ? htmlspecialchars($member['seo_description']) : 'Team member description will appear here...'; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Save Team Member
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// SEO counter and preview functionality
document.addEventListener('DOMContentLoaded', function() {
    const seoTitle = document.getElementById('seo_title');
    const seoDesc = document.getElementById('seo_description');
    const titleCount = document.getElementById('seo_title_count');
    const descCount = document.getElementById('seo_desc_count');
    const previewTitle = document.getElementById('preview_title');
    const previewDesc = document.getElementById('preview_description');
    
    // Get default values from PHP
    const defaultName = '<?php echo addslashes(htmlspecialchars($member['name'] ?? 'Team Member')); ?>';
    const defaultTitle = defaultName + ' | Your Site Name';
    const defaultDesc = 'Team member description will appear here...';
    
    if (seoTitle) {
        seoTitle.addEventListener('input', function() {
            const len = this.value.length;
            if (titleCount) {
                titleCount.textContent = len + '/60 characters';
                if (len > 60) {
                    titleCount.classList.remove('text-primary');
                    titleCount.classList.add('text-danger');
                } else {
                    titleCount.classList.remove('text-danger');
                    titleCount.classList.add('text-primary');
                }
            }
            if (previewTitle) {
                previewTitle.textContent = this.value || defaultTitle;
            }
        });
    }
    
    if (seoDesc) {
        seoDesc.addEventListener('input', function() {
            const len = this.value.length;
            if (descCount) {
                descCount.textContent = len + '/160 characters';
                if (len > 160) {
                    descCount.classList.remove('text-primary');
                    descCount.classList.add('text-danger');
                } else {
                    descCount.classList.remove('text-danger');
                    descCount.classList.add('text-primary');
                }
            }
            if (previewDesc) {
                previewDesc.textContent = this.value || defaultDesc;
            }
        });
    }
});

// Image upload preview - Vanilla JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Handle all image upload inputs
    const imageUploads = document.querySelectorAll('.image-upload');
    
    imageUploads.forEach(function(input) {
        input.addEventListener('change', function(e) {
            var file = e.target.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var preview = input.parentElement.querySelector('.image-preview');
                    var placeholder = input.parentElement.querySelector('.upload-placeholder');
                    if (preview) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    }
                    if (placeholder) {
                        placeholder.style.display = 'none';
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    });
});
</script>

<?php endif; ?>

<?php include '../layout/admin/footer.php'; ?>
