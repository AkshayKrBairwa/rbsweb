<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';
require_once '../modules/slider-images.php';

requireAdminLogin();

$db = getDB();

// Handle slider image upload, set, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'upload' && !empty($_FILES['slider_image'])) {
        $upload = uploadSliderImage($_FILES['slider_image']);
        if ($upload['success']) {
            $_SESSION['success'] = 'Slider image uploaded successfully!';
        } else {
            $_SESSION['error'] = $upload['error'];
        }
        redirect(ADMIN_URL . '/slider-images.php');
    }
    if ($action === 'delete' && !empty($_POST['slider_filename'])) {
        $slider_filename = basename($_POST['slider_filename']);
        if (deleteSliderImage($slider_filename)) {
            $_SESSION['success'] = 'Slider image deleted successfully!';
        } else {
            $_SESSION['error'] = 'Failed to delete slider image.';
        }
        redirect(ADMIN_URL . '/slider-images.php');
    }
}

$all_slider_images = getAllSliderImages();

$current_page = 'slider-images.php';
include '../layout/admin/header.php';

$page_title = 'Slider Images';
?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="page-title">Slider Images</h1>
        <div class="action-buttons">
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                <i class="fas fa-upload"></i> Upload
            </button>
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

<!-- Slider Images Gallery -->
<div class="card">
    <div class="card-header bg-info text-white">
        <h5 class="mb-0"><i class="fas fa-images me-2"></i> Slider Gallery (<?php echo count($all_slider_images); ?>)</h5>
    </div>
    <div class="card-body">
        <?php if (empty($all_slider_images)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i> No slider images uploaded yet. Upload a new image to get started.
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($all_slider_images as $img): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 border">
                            <div class="card-body text-center" style="min-height: 180px; display: flex; align-items: center; justify-content: center;">
                                <img src="<?php echo htmlspecialchars($img['url']); ?>" alt="Slider Image" class="img-fluid" style="max-height: 150px;">
                            </div>
                            <div class="card-footer bg-light">
                                <small class="text-muted d-block mb-2">
                                    <i class="fas fa-file me-1"></i> <?php echo htmlspecialchars($img['filename']); ?>
                                </small>
                                <small class="text-muted d-block mb-2">
                                    <i class="fas fa-calendar me-1"></i> <?php echo date('M d, Y', $img['created']); ?>
                                </small>
                                <form method="POST" class="mt-2">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="slider_filename" value="<?php echo htmlspecialchars($img['filename']); ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100" onclick="return confirm('Delete this slider image?')">
                                        <i class="fas fa-trash me-1"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-upload me-2"></i> Upload New Slider Image</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="slider_file" class="form-label">Select Slider Image *</label>
                        <input type="file" class="form-control" id="slider_file" name="slider_image" accept="image/*" required>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle me-1"></i>
                            Supported formats: JPG, PNG, GIF, SVG, WebP (Max 5MB)
                        </small>
                    </div>
                    <div id="preview" class="text-center" style="display: none;">
                        <img id="previewImg" src="" alt="Preview" class="img-fluid" style="max-height: 200px; margin-top: 15px;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload me-2"></i> Upload Image
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Image preview
    $('#slider_file').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#previewImg').attr('src', e.target.result);
                $('#preview').show();
            };
            reader.readAsDataURL(file);
        }
    });
});
</script>

<?php include '../layout/admin/footer.php'; ?>
