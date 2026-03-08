<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/careers.php';

requireAdminLogin();

$page_title = 'Careers Management';
$current_page = 'careers.php';
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$id = $_POST['id'] ?? $_GET['id'] ?? 0;

/**
 * Save SEO data to seo_data table for careers
 */
function saveCareerSEOToCentralizedTable($career_id, $slug, $data) {
    $db = getDB();
    $page_slug = 'careers/' . $slug;
    
    $stmt = $db->prepare("SELECT id FROM seo_data WHERE page_slug = ?");
    $stmt->bind_param("s", $page_slug);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result->fetch_assoc();
    $stmt->close();
    
    $seo_data = [
        'page_slug' => $page_slug,
        'page_title' => $data['page_title'] ?? '',
        'meta_description' => $data['meta_description'] ?? '',
        'meta_keywords' => $data['meta_keywords'] ?? '',
        'canonical_url' => $data['canonical_url'] ?? '',
        'robots_index' => 'index',
        'robots_follow' => 'follow',
        'og_title' => $data['og_title'] ?? '',
        'og_description' => $data['og_description'] ?? '',
        'og_image' => $data['og_image'] ?? ''
    ];
    
    if ($existing) {
        $stmt = $db->prepare("UPDATE seo_data SET 
            page_title = ?, meta_description = ?, meta_keywords = ?, 
            canonical_url = ?, og_title = ?, og_description = ?, og_image = ? 
            WHERE page_slug = ?");
        $stmt->bind_param("ssssssss", 
            $seo_data['page_title'], $seo_data['meta_description'], $seo_data['meta_keywords'],
            $seo_data['canonical_url'], $seo_data['og_title'], $seo_data['og_description'],
            $seo_data['og_image'], $seo_data['page_slug']
        );
    } else {
        $stmt = $db->prepare("INSERT INTO seo_data 
            (page_slug, page_title, meta_description, meta_keywords, canonical_url, 
             robots_index, robots_follow, og_title, og_description, og_image) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssss", 
            $seo_data['page_slug'], $seo_data['page_title'], $seo_data['meta_description'],
            $seo_data['meta_keywords'], $seo_data['canonical_url'], $seo_data['robots_index'],
            $seo_data['robots_follow'], $seo_data['og_title'], $seo_data['og_description'],
            $seo_data['og_image']
        );
    }
    
    return $stmt->execute();
}

/**
 * Get SEO data for a career
 */
function getCareerSEO($career_id) {
    $db = getDB();
    $vacancy = getVacancyById($career_id);
    if (!$vacancy) return null;
    
    $page_slug = 'careers/' . $vacancy['slug'];
    $stmt = $db->prepare("SELECT * FROM seo_data WHERE page_slug = ?");
    $stmt->bind_param("s", $page_slug);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'save') {
    $data = [
        'title' => cleanInput($_POST['title']),
        'slug' => !empty($_POST['slug']) ? cleanInput($_POST['slug']) : generateSlug($_POST['title']),
        'department' => cleanInput($_POST['department']),
        'location' => cleanInput($_POST['location']),
        'employment_type' => cleanInput($_POST['employment_type']),
        'description' => sanitizeHtml($_POST['description']),
        'requirements' => sanitizeHtml($_POST['requirements']),
        'responsibilities' => sanitizeHtml($_POST['responsibilities']),
        'salary_range' => cleanInput($_POST['salary_range']),
        'benefits' => sanitizeHtml($_POST['benefits']),
        'how_to_apply' => sanitizeHtml($_POST['how_to_apply']),
        'display_order' => intval($_POST['display_order']),
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // SEO Data
    $seo_data = [
        'page_title' => cleanInput($_POST['page_title'] ?? ''),
        'meta_description' => cleanInput($_POST['meta_description'] ?? ''),
        'meta_keywords' => cleanInput($_POST['meta_keywords'] ?? ''),
        'canonical_url' => cleanInput($_POST['canonical_url'] ?? ''),
        'og_title' => cleanInput($_POST['og_title'] ?? ''),
        'og_description' => cleanInput($_POST['og_description'] ?? ''),
        'og_image' => cleanInput($_POST['og_image'] ?? '')
    ];
    
    if ($id) {
        // Get existing slug for SEO
        $existing_career = getVacancyById($id);
        $old_slug = $existing_career['slug'] ?? '';
        
        if (updateVacancy($id, $data)) {
            // Save SEO to centralized seo_data table
            saveCareerSEOToCentralizedTable($id, $data['slug'], $seo_data);
            
            // SEO entries are now independent; do not delete SEO for old slug on career update.
            
            $_SESSION['success'] = 'Vacancy updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update vacancy.';
        }
    } else {
        $career_id = createVacancy($data);
        if ($career_id) {
            // Get the created career's slug for SEO
            $new_career = getVacancyById($career_id);
            saveCareerSEOToCentralizedTable($career_id, $new_career['slug'], $seo_data);
            $_SESSION['success'] = 'Vacancy created successfully!';
        } else {
            $_SESSION['error'] = 'Failed to create vacancy.';
        }
    }
    
    echo "<script>window.location.href = 'careers.php';</script>";
    exit;
}

// Handle delete
if ($action === 'delete' && $id) {
    if (deleteVacancy($id)) {
        $_SESSION['success'] = 'Vacancy deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete vacancy.';
    }
    echo "<script>window.location.href = 'careers.php';</script>";
    exit;
}

// Get vacancy for editing
$vacancy = null;
if ($action === 'edit' && $id) {
    $vacancy = getVacancyById($id);
}

// Get all vacancies
$vacancies = getAllVacancies(false);

// Page titles for different actions
$page_titles = [
    'list' => 'Careers Management',
    'add' => 'Add New Vacancy',
    'edit' => 'Edit Vacancy: ' . ($vacancy['title'] ?? '')
];

include '../layout/admin/header.php';
?>

<?php if ($action === 'list'): ?>
<!-- Vacancies List -->
<div class="d-flex justify-content-between align-items-center mb-4 ">
    <h1 class="page-title">Careers Management</h1>
    <div class="action-buttons">
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <a href="careers.php?action=add" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="vacancies-table">
                <thead>
                    <tr>
                        <th width="50" data-sort="number">Order</th>
                        <th>Title</th>
                        <th>Department</th>
                        <th>Location</th>
                        <th>Employment Type</th>
                        <th>Status</th>
                        <th width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vacancies)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">No vacancies found. <a href="careers.php?action=add">Add your first vacancy</a></td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($vacancies as $v): ?>
                    <tr>
                        <td><?php echo $v['display_order']; ?></td>
                        <td><?php echo htmlspecialchars($v['title']); ?></td>
                        <td><?php echo htmlspecialchars($v['department'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($v['location'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($v['employment_type']); ?></td>
                        <td>
                            <?php if ($v['is_active']): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="careers.php?action=edit&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="careers.php?action=delete&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this vacancy?');">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-4">
    <a href="resumes.php" class="btn btn-info">
        <i class="fas fa-users me-2"></i>View Applications (Resumes)
    </a>
</div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<?php
$vacancy_seo = $id ? getCareerSEO($id) : null;
?>
<!-- Add/Edit Vacancy Form -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
    <h1 class="page-title mb-0"><?php echo $page_titles[$action]; ?></h1>
    <a href="careers.php" class="btn btn-outline-primary">
        <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to List</span><span class="d-inline d-md-none">Back</span>
    </a>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="careerTab" role="tablist">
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
        <form method="POST" action="careers.php?action=save&id=<?php echo $id; ?>" enctype="multipart/form-data">
            <div class="tab-content" id="careerTabContent">
                <!-- Basic Info Tab -->
                <div class="tab-pane fade show active" id="basic">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="title" class="form-label">Job Title *</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?php echo $vacancy['title'] ?? ''; ?>" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="slug" class="form-label">Slug</label>
                                <input type="text" class="form-control" id="slug" name="slug" value="<?php echo $vacancy['slug'] ?? ''; ?>" placeholder="Auto-generated from title">
                                <small class="text-muted">URL-friendly version of the title</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="department" class="form-label">Department</label>
                                <input type="text" class="form-control" id="department" name="department" value="<?php echo $vacancy['department'] ?? ''; ?>" placeholder="e.g., Development, Marketing">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="location" class="form-label">Location</label>
                                <input type="text" class="form-control" id="location" name="location" value="<?php echo $vacancy['location'] ?? ''; ?>" placeholder="e.g., New York, Remote">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="employment_type" class="form-label">Employment Type</label>
                                <select class="form-select" id="employment_type" name="employment_type">
                                    <option value="Full-time" <?php echo (isset($vacancy['employment_type']) && $vacancy['employment_type'] === 'Full-time') ? 'selected' : ''; ?>>Full-time</option>
                                    <option value="Part-time" <?php echo (isset($vacancy['employment_type']) && $vacancy['employment_type'] === 'Part-time') ? 'selected' : ''; ?>>Part-time</option>
                                    <option value="Contract" <?php echo (isset($vacancy['employment_type']) && $vacancy['employment_type'] === 'Contract') ? 'selected' : ''; ?>>Contract</option>
                                    <option value="Internship" <?php echo (isset($vacancy['employment_type']) && $vacancy['employment_type'] === 'Internship') ? 'selected' : ''; ?>>Internship</option>
                                    <option value="Remote" <?php echo (isset($vacancy['employment_type']) && $vacancy['employment_type'] === 'Remote') ? 'selected' : ''; ?>>Remote</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Job Description</label>
                        <textarea class="form-control editor" id="description" name="description" rows="4"><?php echo $vacancy['description'] ?? ''; ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="requirements" class="form-label">Requirements</label>
                        <textarea class="form-control editor" id="requirements" name="requirements" rows="4"><?php echo $vacancy['requirements'] ?? ''; ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="responsibilities" class="form-label">Responsibilities</label>
                        <textarea class="form-control editor" id="responsibilities" name="responsibilities" rows="4"><?php echo $vacancy['responsibilities'] ?? ''; ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="salary_range" class="form-label">Salary Range</label>
                                <input type="text" class="form-control" id="salary_range" name="salary_range" value="<?php echo $vacancy['salary_range'] ?? ''; ?>" placeholder="e.g., $40,000 - $60,000">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="display_order" class="form-label">Display Order</label>
                                <input type="number" class="form-control" id="display_order" name="display_order" value="<?php echo $vacancy['display_order'] ?? 0; ?>" min="0">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="benefits" class="form-label">Benefits</label>
                        <textarea class="form-control editor" id="benefits" name="benefits" rows="3"><?php echo $vacancy['benefits'] ?? ''; ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="how_to_apply" class="form-label">How to Apply</label>
                        <textarea class="form-control editor" id="how_to_apply" name="how_to_apply" rows="2"><?php echo $vacancy['how_to_apply'] ?? 'Send your resume to careers@example.com'; ?></textarea>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" <?php echo (!isset($vacancy['is_active']) || $vacancy['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>
                </div>
                
                <!-- SEO Settings Tab -->
                <div class="tab-pane fade" id="seo">
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>SEO Settings:</strong> These settings are saved to the centralized seo_data table. 
                        Career page SEO is managed here and displayed in General SEO Settings.
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="page_title" class="form-label">SEO Title</label>
                                <input type="text" class="form-control" id="page_title" name="page_title" 
                                       value="<?php echo htmlspecialchars($vacancy_seo['page_title'] ?? ''); ?>" 
                                       placeholder="<?php echo htmlspecialchars($vacancy['title'] ?? ''); ?> | Your Site Name">
                                <small class="text-muted">Recommended: 50-60 characters</small>
                                <div class="form-text text-primary" id="seo_title_count">0/60 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="meta_description" class="form-label">Meta Description</label>
                                <textarea class="form-control" id="meta_description" name="meta_description" rows="4" 
                                          placeholder="Brief description for search engines"><?php echo htmlspecialchars($vacancy_seo['meta_description'] ?? ''); ?></textarea>
                                <small class="text-muted">Recommended: 150-160 characters</small>
                                <div class="form-text text-primary" id="seo_desc_count">0/160 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="meta_keywords" class="form-label">Meta Keywords</label>
                                <input type="text" class="form-control" id="meta_keywords" name="meta_keywords" 
                                       value="<?php echo htmlspecialchars($vacancy_seo['meta_keywords'] ?? ''); ?>" 
                                       placeholder="e.g., jobs, careers, hiring">
                                <small class="text-muted">Comma-separated keywords</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="canonical_url" class="form-label">Canonical URL</label>
                                <input type="text" class="form-control" id="canonical_url" name="canonical_url" 
                                       value="<?php echo htmlspecialchars($vacancy_seo['canonical_url'] ?? ''); ?>" 
                                       placeholder="<?php echo BASE_URL; ?>/careers/<?php echo htmlspecialchars($vacancy['slug'] ?? 'job-slug'); ?>">
                                <small class="text-muted">Leave empty to auto-generate from slug</small>
                            </div>
                            
                           
                        </div>
                        
                        <div class="col-md-6">
                            <!-- SEO Preview - Google Style -->
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6><i class="fas fa-search me-2"></i>Google Search Preview</h6>
                                    <div class="google-preview mt-3" style="font-family: arial, sans-serif; padding: 10px; background: #fff; border-radius: 8px;">
                                        <div class="preview-title" id="preview_title" style="color: #1a0dab; font-size: 20px; cursor: pointer; text-decoration: none; display: block; margin-bottom: 3px; line-height: 1.3;">
                                            <?php echo !empty($vacancy_seo['page_title']) ? htmlspecialchars($vacancy_seo['page_title']) : htmlspecialchars($vacancy['title'] ?? 'Job Title') . ' | ' . getSetting('site_title'); ?>
                                        </div>
                                        <div class="preview-url" id="preview_url" style="color: #006621; font-size: 14px; line-height: 1.3; display: block; margin-bottom: 3px;">
                                            <span style="color: #545252;">▶ </span><?php echo BASE_URL; ?>/careers/<span id="preview_slug"><?php echo htmlspecialchars($vacancy['slug'] ?? 'job-slug'); ?></span>
                                        </div>
                                        <div class="preview-description" id="preview_description" style="color: #4d5156; font-size: 14px; line-height: 1.58; display: block;">
                                            <?php echo !empty($vacancy_seo['meta_description']) ? htmlspecialchars($vacancy_seo['meta_description']) : htmlspecialchars($vacancy['description'] ?? 'Job description will appear here...'); ?>
                                        </div>
                                    </div>
                                    <small class="text-muted mt-2 d-block"><i class="fas fa-info-circle me-1"></i>This preview shows how your page will appear in Google search results</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i><?php echo $action === 'edit' ? 'Update' : 'Create'; ?> Vacancy
                </button>
                <a href="careers.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-generate slug from title
    const titleInput = document.getElementById('title');
    const slugInput = document.getElementById('slug');
    
    if (titleInput && slugInput) {
        titleInput.addEventListener('blur', function() {
            if (!slugInput.dataset.edited) {
                const slug = this.value.toLowerCase().trim()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
                slugInput.value = slug;
            }
        });
        
        slugInput.addEventListener('input', function() {
            this.dataset.edited = 'true';
        });
    }
    
    // SEO title character counter
    const pageTitle = document.getElementById('page_title');
    const titleCount = document.getElementById('seo_title_count');
    
    if (pageTitle && titleCount) {
        pageTitle.addEventListener('input', function() {
            const length = this.value.length;
            titleCount.textContent = length + '/60 characters';
            
            if (length > 60) {
                titleCount.classList.remove('text-primary');
                titleCount.classList.add('text-danger');
            } else {
                titleCount.classList.remove('text-danger');
                titleCount.classList.add('text-primary');
            }
        });
        
        if (pageTitle.value.length > 0) {
            titleCount.textContent = pageTitle.value.length + '/60 characters';
            if (pageTitle.value.length > 60) {
                titleCount.classList.remove('text-primary');
                titleCount.classList.add('text-danger');
            }
        }
    }
    
    // Meta description character counter
    const metaDesc = document.getElementById('meta_description');
    const descCount = document.getElementById('seo_desc_count');
    const previewDescription = document.getElementById('preview_description');
    
    if (metaDesc && descCount) {
        metaDesc.addEventListener('input', function() {
            const length = this.value.length;
            descCount.textContent = length + '/160 characters';
            
            if (length > 160) {
                descCount.classList.remove('text-primary');
                descCount.classList.add('text-danger');
            } else {
                descCount.classList.remove('text-danger');
                descCount.classList.add('text-primary');
            }
            
            if (previewDescription) {
                previewDescription.textContent = this.value || 'Job description will appear here...';
            }
        });
        
        if (metaDesc.value.length > 0) {
            descCount.textContent = metaDesc.value.length + '/160 characters';
            if (metaDesc.value.length > 160) {
                descCount.classList.remove('text-primary');
                descCount.classList.add('text-danger');
            }
        }
    }
    
    // Update preview on title/slug change
    const previewTitle = document.getElementById('preview_title');
    const previewSlug = document.getElementById('preview_slug');
    
    if (pageTitle && previewTitle) {
        pageTitle.addEventListener('input', function() {
            previewTitle.textContent = this.value || (titleInput ? titleInput.value : 'Job Title') + ' | Site Name';
        });
    }
    
    if (slugInput && previewSlug) {
        slugInput.addEventListener('input', function() {
            previewSlug.textContent = this.value || 'job-slug';
        });
    }
});
</script>
<?php endif; ?>

<?php include '../layout/admin/footer.php'; ?>
