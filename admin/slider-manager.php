<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/sliders.php';

requireAdminLogin();

$db = getDB();
$action = $_POST['action'] ?? '';
$slider_type = $_POST['slider_type'] ?? 'hero';
$filename = $_POST['filename'] ?? '';

$valid_types = ['hero', 'testimonials', 'portfolio', 'team', 'services'];
if (!in_array($slider_type, $valid_types)) {
    $slider_type = 'hero';
}

// Handle file upload
if ($action === 'upload' && isset($_FILES['image'])) {
    $result = uploadSliderImage($_FILES['image'], $slider_type);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }
    
    // Redirect to same page
    redirect(ADMIN_URL . '/slider-manager.php?type=' . $slider_type);
}

// Handle set active
if ($action === 'set_active' && $filename) {
    $result = setActiveSliderImage($slider_type, $filename);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }
    
    redirect(ADMIN_URL . '/slider-manager.php?type=' . $slider_type);
}

// Handle delete
if ($action === 'delete' && $filename) {
    $result = deleteSliderImage($filename, $slider_type);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }
    
    redirect(ADMIN_URL . '/slider-manager.php?type=' . $slider_type);
}

// Get current type from GET if provided
$current_type = $_GET['type'] ?? $slider_type;
if (!in_array($current_type, $valid_types)) {
    $current_type = 'hero';
}

$current_page = 'slider-manager.php';
include '../layout/admin/header.php';

$slider_labels = [
    'hero' => ['label' => 'Hero Slider', 'icon' => 'fa-image'],
    'testimonials' => ['label' => 'Testimonials', 'icon' => 'fa-star'],
    'portfolio' => ['label' => 'Portfolio', 'icon' => 'fa-briefcase'],
    'team' => ['label' => 'Team Members', 'icon' => 'fa-users'],
    'services' => ['label' => 'Services', 'icon' => 'fa-cogs']
];
?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">Slider Images</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
            <i class="fas fa-upload me-2"></i> Upload New Image
        </button>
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

<!-- Slider Type Tabs -->
<div class="card mb-4">
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <?php foreach ($slider_labels as $type => $info): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $type === $current_type ? 'active' : ''; ?>" 
                            id="<?php echo $type; ?>-tab" 
                            data-bs-toggle="tab" 
                            data-bs-target="#<?php echo $type; ?>" 
                            type="button"
                            data-slider-type="<?php echo $type; ?>">
                        <i class="fas <?php echo $info['icon']; ?> me-2"></i>
                        <?php echo $info['label']; ?>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    
    <div class="tab-content">
        <?php foreach ($slider_labels as $type => $info): ?>
        <div class="tab-pane fade <?php echo $type === $current_type ? 'show active' : ''; ?>" 
             id="<?php echo $type; ?>" 
             role="tabpanel">
            
            <div class="card-body">
                <?php
                $images = getSliderImages($type);
                $active_image = getActiveSliderImage($type);
                
                if (empty($images)):
                ?>
                    <div class="text-center py-5">
                        <i class="fas fa-image fa-3x text-muted mb-3" style="opacity: 0.5;"></i>
                        <p class="text-muted">No images uploaded yet for this slider</p>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal" data-slider-type="<?php echo $type; ?>">
                            <i class="fas fa-upload me-1"></i> Upload First Image
                        </button>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($images as $image): 
                            $image_url = getSliderImageUrl($type, $image['filename']);
                            $is_active = $active_image === $image['filename'];
                        ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm <?php echo $is_active ? 'border-primary border-2' : ''; ?>">
                                <div class="position-relative">
                                    <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                         class="card-img-top" 
                                         alt="Slider Image"
                                         style="height: 250px; object-fit: cover;">
                                    
                                    <?php if ($is_active): ?>
                                        <div class="position-absolute top-0 end-0 m-2">
                                            <span class="badge bg-primary">
                                                <i class="fas fa-check me-1"></i> Active
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-body">
                                    <p class="card-text text-muted small">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo formatDate($image['created_at']); ?>
                                    </p>
                                </div>
                                
                                <div class="card-footer bg-transparent border-top">
                                    <div class="btn-group w-100" role="group">
                                        <?php if (!$is_active): ?>
                                            <form method="POST" style="flex: 1;">
                                                <input type="hidden" name="action" value="set_active">
                                                <input type="hidden" name="slider_type" value="<?php echo htmlspecialchars($type); ?>">
                                                <input type="hidden" name="filename" value="<?php echo htmlspecialchars($image['filename']); ?>">
                                                <button type="submit" class="btn btn-success btn-sm w-100" title="Set as Active">
                                                    <i class="fas fa-star"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" style="flex: 1;" onsubmit="return confirm('Are you sure you want to delete this image?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="slider_type" value="<?php echo htmlspecialchars($type); ?>">
                                            <input type="hidden" name="filename" value="<?php echo htmlspecialchars($image['filename']); ?>">
                                            <button type="submit" class="btn btn-danger btn-sm w-100" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload Slider Image</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="upload">
                    
                    <div class="mb-3">
                        <label for="sliderTypeSelect" class="form-label">Slider Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="sliderTypeSelect" name="slider_type" required>
                            <?php foreach ($slider_labels as $type => $info): ?>
                                <option value="<?php echo $type; ?>" <?php echo $type === $current_type ? 'selected' : ''; ?>>
                                    <?php echo $info['label']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="imageFile" class="form-label">Image File <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="imageFile" name="image" accept="image/*" required>
                        <small class="text-muted d-block mt-2">
                            Accepted formats: JPG, PNG, GIF, WebP (Max 5MB)
                        </small>
                    </div>
                    
                    <div class="preview-container" id="previewContainer" style="display: none;">
                        <label class="form-label">Preview</label>
                        <img id="previewImage" src="" alt="Preview" style="max-width: 100%; max-height: 300px; border-radius: 8px;">
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload me-2"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Handle image preview
const imageInput = document.getElementById('imageFile');
const previewContainer = document.getElementById('previewContainer');
const previewImage = document.getElementById('previewImage');

imageInput.addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(event) {
            previewImage.src = event.target.result;
            previewContainer.style.display = 'block';
        };
        reader.readAsDataURL(this.files[0]);
    } else {
        previewContainer.style.display = 'none';
    }
});

// Handle modal slider type selection
const uploadModal = document.getElementById('uploadModal');
uploadModal.addEventListener('show.bs.modal', function(e) {
    const button = e.relatedTarget;
    const sliderType = button.getAttribute('data-slider-type');
    if (sliderType) {
        document.getElementById('sliderTypeSelect').value = sliderType;
    }
});
</script>

<?php include '../layout/admin/footer.php'; ?>
