<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/faqs.php';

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
            $faq = getFAQById($delete_id);
            if (!$faq) {
                $_SESSION['error'] = 'FAQ not found.';
            } elseif (deleteFAQ($delete_id)) {
                $_SESSION['success'] = 'FAQ deleted successfully!';
            } else {
                $_SESSION['error'] = 'Failed to delete FAQ. Please try again.';
            }
        } else {
            $_SESSION['error'] = 'Invalid FAQ ID.';
        }
        redirect(ADMIN_URL . '/faqs.php');
        exit;
    }
    
    // Handle create/update actions
    $data = [
        'question' => trim($_POST['question'] ?? ''),
        'answer' => trim($_POST['answer'] ?? ''),
        'category' => trim($_POST['category'] ?? ''),
        'display_order' => intval($_POST['display_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        // SEO Fields
        'seo_title' => trim($_POST['seo_title'] ?? ''),
        'seo_description' => trim($_POST['seo_description'] ?? ''),
        'focus_keywords' => trim($_POST['focus_keywords'] ?? '')
    ];
    
    // Validate required fields
    $validation_errors = [];
    if (empty($data['question'])) {
        $validation_errors[] = 'Question is required';
    }
    if (empty($data['answer'])) {
        $validation_errors[] = 'Answer is required';
    }
    if (empty($data['category'])) {
        $validation_errors[] = 'Category is required';
    }
    
    if (!empty($validation_errors)) {
        $_SESSION['error'] = implode('<br>', $validation_errors);
        redirect(ADMIN_URL . '/faqs.php?action=' . ($id ? 'edit&id=' . $id : 'create'));
        exit;
    }
    
    if ($id) {
        if (updateFAQ($id, $data)) {
            $_SESSION['success'] = 'FAQ updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update FAQ. Please check all required fields.';
        }
    } else {
        if (createFAQ($data)) {
            $_SESSION['success'] = 'FAQ created successfully!';
        } else {
            $_SESSION['error'] = 'Failed to create FAQ. Please check all required fields.';
        }
    }
    
    redirect(ADMIN_URL . '/faqs.php');
}

if ($action === 'delete' && $id) {
    // Check if this is a POST request
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Already handled above, just redirect
        redirect(ADMIN_URL . '/faqs.php');
        exit;
    }
    
    // GET request delete
    $faq = getFAQById($id);
    if (!$faq) {
        $_SESSION['error'] = 'FAQ not found.';
    } elseif (deleteFAQ($id)) {
        $_SESSION['success'] = 'FAQ deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete FAQ. Please try again.';
    }
    redirect(ADMIN_URL . '/faqs.php');
}

include '../layout/admin/header.php';

$current_page = 'faqs.php';
$page_title = getAdminPageTitle($action, [
    'list' => 'FAQs Management',
    'create' => 'Add FAQ',
    'edit' => 'Edit FAQ'
]);
?>

<?php if ($action === 'list'): ?>
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">FAQs Management</h1>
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
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs" id="faqTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="all-tab" data-bs-toggle="tab" data-bs-target="#all" type="button">
                    All FAQs
                </button>
            </li>
            <?php
            $categories = getFAQCategories();
            foreach ($categories as $category):
            ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="<?php echo $category; ?>-tab" data-bs-toggle="tab" 
                        data-bs-target="#<?php echo $category; ?>" type="button">
                    <?php echo ucfirst($category); ?>
                </button>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content" id="faqContent">
            <div class="tab-pane fade show active" id="all" role="tabpanel">
                <?php
                $faqs = getAllFAQs(false);
                if (empty($faqs)):
                ?>
                    <p class="text-muted">No FAQs found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th data-sort="number">ID</th>
                                    <th>Question</th>
                                    <th>Category</th>
                                    <th data-sort="number">Order</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $serial = 1; foreach ($faqs as $faq): ?>
                                <tr>
                                    <td><?php echo $serial++; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($faq['question']); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($faq['category']); ?></span>
                                    </td>
                                    <td><?php echo $faq['display_order']; ?></td>
                                    <td>
                                        <?php if ($faq['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="?action=edit&id=<?php echo $faq['id']; ?>" class="btn btn-primary btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $faq['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" 
                                                        onclick="return confirm('Are you sure you want to delete this FAQ?')">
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
                <?php endif; ?>
            </div>
            
            <?php foreach ($categories as $category): ?>
            <div class="tab-pane fade" id="<?php echo $category; ?>" role="tabpanel">
                <?php
                $db = getDB();
                $stmt = $db->prepare("SELECT * FROM faqs WHERE category = ? ORDER BY display_order, id");
                $stmt->bind_param("s", $category);
                $stmt->execute();
                $result = $stmt->get_result();
                $category_faqs = [];
                while ($row = $result->fetch_assoc()) {
                    $category_faqs[] = $row;
                }
                
                if (empty($category_faqs)):
                ?>
                    <p class="text-muted">No FAQs in this category.</p>
                <?php else: ?>
                    <div class="accordion" id="accordion<?php echo $category; ?>">
                        <?php foreach ($category_faqs as $index => $faq): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button <?php echo $index > 0 ? 'collapsed' : ''; ?>" 
                                        type="button" data-bs-toggle="collapse" 
                                        data-bs-target="#collapse<?php echo $faq['id']; ?>">
                                    <?php echo htmlspecialchars($faq['question']); ?>
                                    <span class="badge ms-2 <?php echo $faq['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo $faq['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </button>
                            </h2>
                            <div id="collapse<?php echo $faq['id']; ?>" 
                                 class="accordion-collapse collapse <?php echo $index == 0 ? 'show' : ''; ?>">
                                <div class="accordion-body">
                                    <p><?php echo nl2br(htmlspecialchars($faq['answer'])); ?></p>
                                    <div class="mt-3">
                                        <a href="?action=edit&id=<?php echo $faq['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit me-1"></i> Edit
                                        </a>
                                        <a href="?action=delete&id=<?php echo $faq['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this FAQ?')">
                                            <i class="fas fa-trash me-1"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php elseif ($action === 'create' || $action === 'edit'): ?>
<?php
$faq = $id ? getFAQById($id) : null;
?>
<div class="page-header mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <h1 class="page-title mb-0"><?php echo $id ? 'Edit FAQ' : 'Add FAQ'; ?></h1>
        <a href="faqs.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i><span class="d-none d-md-inline">Back to List</span><span class="d-inline d-md-none">Back</span>
        </a>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="faqTab" role="tablist">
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
        <form method="POST" action="?action=save&id=<?php echo $id; ?>">
            <div class="tab-content" id="faqTabContent">
                <!-- Basic Info Tab -->
                <div class="tab-pane fade show active" id="basic">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="question" class="form-label">Question *</label>
                                <input type="text" class="form-control" id="question" name="question" 
                                       value="<?php echo htmlspecialchars($faq['question'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="answer" class="form-label">Answer *</label>
                                <textarea class="form-control" id="answer" name="answer" rows="5" required><?php echo htmlspecialchars($faq['answer'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="category" class="form-label">Category *</label>
                                <input type="text" class="form-control" id="category" name="category" 
                                       value="<?php echo htmlspecialchars($faq['category'] ?? 'general'); ?>" required>
                                <small class="text-muted">e.g., general, services, pricing</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="display_order" class="form-label">Display Order</label>
                                <input type="number" class="form-control" id="display_order" name="display_order" 
                                       value="<?php echo $faq['display_order'] ?? 0; ?>">
                                <small class="text-muted">Lower numbers appear first</small>
                            </div>
                            
                            <div class="mb-4">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                           <?php echo ($faq['is_active'] ?? 1) ? 'checked' : ''; ?>>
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
                                       value="<?php echo htmlspecialchars($faq['seo_title'] ?? ''); ?>" 
                                       placeholder="<?php echo htmlspecialchars($faq['question'] ?? ''); ?> | Your Site Name">
                                <small class="text-muted">Recommended: 50-60 characters. Leave empty to use default title.</small>
                                <div class="form-text text-primary" id="seo_title_count">0/60 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="seo_description" class="form-label">Meta Description</label>
                                <textarea class="form-control" id="seo_description" name="seo_description" rows="4" 
                                          placeholder="Brief description for search engines"><?php echo htmlspecialchars($faq['seo_description'] ?? ''); ?></textarea>
                                <small class="text-muted">Recommended: 150-160 characters</small>
                                <div class="form-text text-primary" id="seo_desc_count">0/160 characters</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="focus_keywords" class="form-label">Focus Keywords</label>
                                <input type="text" class="form-control" id="focus_keywords" name="focus_keywords" 
                                       value="<?php echo htmlspecialchars($faq['focus_keywords'] ?? ''); ?>" 
                                       placeholder="e.g., faq, question, help">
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
                                            <?php echo !empty($faq['seo_title']) ? htmlspecialchars($faq['seo_title']) : (htmlspecialchars($faq['question'] ?? 'FAQ Question') . ' | Your Site Name'); ?>
                                        </div>
                                        <div class="preview-url" id="preview_url">
                                            <?php echo BASE_URL; ?>/faqs
                                        </div>
                                        <div class="preview-description" id="preview_description">
                                            <?php echo !empty($faq['seo_description']) ? htmlspecialchars($faq['seo_description']) : htmlspecialchars($faq['answer'] ?? 'FAQ answer will appear here...'); ?>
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
                    <i class="fas fa-save me-2"></i> Save FAQ
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var questionInput = document.getElementById('question');
    var answerInput = document.getElementById('answer');
    var seoTitle = document.getElementById('seo_title');
    var seoDesc = document.getElementById('seo_description');
    var seoTitleCount = document.getElementById('seo_title_count');
    var seoDescCount = document.getElementById('seo_desc_count');
    var previewTitle = document.getElementById('preview_title');
    var previewDesc = document.getElementById('preview_description');
    
    // SEO title character counter and preview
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
                previewTitle.textContent = this.value || (questionInput ? questionInput.value : 'FAQ Question') + ' | Your Site Name';
            }
        });
    }
    
    // SEO description character counter and preview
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
                previewDesc.textContent = this.value || (answerInput ? answerInput.value.substring(0, 160) : 'FAQ answer will appear here...');
            }
        });
    }
});
</script>

<?php 
include '../layout/admin/footer.php';
?>
