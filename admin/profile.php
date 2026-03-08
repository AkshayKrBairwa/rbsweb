<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../app/helpers.php';

requireAdminLogin();

$user_id = $_SESSION['admin_id'];
$db = getDB();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $full_name = cleanInput($_POST['full_name'] ?? '');
        $email = cleanInput($_POST['email'] ?? '');
        $phone = cleanInput($_POST['phone'] ?? '');
        $bio = cleanInput($_POST['bio'] ?? '');
        
        // Handle profile image upload
        $profile_image = '';
        if (!empty($_FILES['profile_image']['name'])) {
            $upload = uploadFile($_FILES['profile_image'], 'profile');
            if ($upload['success']) {
                $profile_image = $upload['filename'];
                // Update with image
                $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, bio = ?, profile_image = ? WHERE id = ?");
                $stmt->bind_param("sssssi", $full_name, $email, $phone, $bio, $profile_image, $user_id);
            } else {
                $_SESSION['error'] = 'Failed to upload profile image: ' . $upload['message'];
                redirect(ADMIN_URL . '/profile.php');
            }
        } else {
            $existing_image = cleanInput($_POST['existing_image'] ?? '');
            $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, bio = ?, profile_image = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $full_name, $email, $phone, $bio, $existing_image, $user_id);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Profile updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update profile.';
        }
        redirect(ADMIN_URL . '/profile.php');
    }
    
    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Get current user
        $result = $db->query("SELECT password FROM users WHERE id = $user_id");
        $user = $result->fetch_assoc();
        
        // Verify current password
        if (!password_verify($current_password, $user['password'])) {
            $_SESSION['error'] = 'Current password is incorrect.';
            redirect(ADMIN_URL . '/profile.php');
        }
        
        // Validate new password
        if (strlen($new_password) < 6) {
            $_SESSION['error'] = 'New password must be at least 6 characters long.';
            redirect(ADMIN_URL . '/profile.php');
        }
        
        if ($new_password !== $confirm_password) {
            $_SESSION['error'] = 'New passwords do not match.';
            redirect(ADMIN_URL . '/profile.php');
        }
        
        // Hash and update password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Password changed successfully!';
        } else {
            $_SESSION['error'] = 'Failed to change password.';
        }
        redirect(ADMIN_URL . '/profile.php');
    }
}

// Get current user info
$result = $db->query("SELECT * FROM users WHERE id = $user_id");
$user = $result->fetch_assoc();

$current_page = 'profile.php';
include '../layout/admin/header.php';

$page_title = 'User Profile';
?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title">My Profile</h1>
            <p class="text-muted mb-0">Manage your personal information and account settings</p>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>
    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle me-2"></i>
    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Profile Card -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <!-- Profile Image -->
                <div class="profile-image-container mb-4">
                    <div class="profile-image-wrapper">
                        <?php if (!empty($user['profile_image']) && file_exists('../assets/uploads/profile/' . $user['profile_image'])): ?>
                        <img src="<?php echo BASE_URL; ?>/assets/uploads/profile/<?php echo $user['profile_image']; ?>" 
                             alt="Profile Image" class="profile-image" id="profile-preview">
                        <?php else: ?>
                        <div class="profile-image-placeholder" id="profile-preview">
                            <i class="fas fa-user"></i>
                        </div>
                        <?php endif; ?>
                    </div>
                    <label for="profile_image" class="profile-image-edit" title="Change Photo">
                        <i class="fas fa-camera"></i>
                    </label>
                    <input type="file" class="d-none" id="profile_image" name="profile_image" accept="image/*">
                </div>
                
                <h4 class="mb-1"><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></h4>
                <p class="text-muted mb-2"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                <span class="badge <?php echo $user['role'] === 'admin' ? 'bg-primary' : 'bg-info'; ?>">
                    <?php echo ucfirst($user['role']); ?>
                </span>
                
                <hr class="my-4">
                
                <div class="text-start">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Username</span>
                        <span class="fw-medium"><?php echo htmlspecialchars($user['username']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Phone</span>
                        <span class="fw-medium"><?php echo htmlspecialchars($user['phone'] ?? 'Not set'); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Member Since</span>
                        <span class="fw-medium"><?php echo formatDate($user['created_at']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Last Login</span>
                        <span class="fw-medium"><?php echo !empty($user['last_login']) ? formatDate($user['last_login']) : 'Never'; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Profile & Change Password -->
    <div class="col-lg-8">
        <div class="row g-4">
            <!-- Edit Profile Form -->
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Edit Profile</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_profile">
                            <input type="hidden" name="existing_image" value="<?php echo $user['profile_image'] ?? ''; ?>">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" 
                                           value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                    <small class="text-muted">Username cannot be changed</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" 
                                           value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="bio" class="form-label">Bio / About</label>
                                <textarea class="form-control" id="bio" name="bio" rows="4" 
                                          placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="profile_image_upload" class="form-label">Profile Photo</label>
                                <input type="file" class="form-control" id="profile_image_upload" name="profile_image" accept="image/*">
                                <small class="text-muted">Allowed formats: JPG, PNG, GIF (Max 2MB)</small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Profile
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Change Password -->
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Change Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('current_password', this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="new_password" name="new_password" minlength="6" required>
                                        <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('new_password', this)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" required>
                                        <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('confirm_password', this)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info" role="alert">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Password Requirements:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Minimum 6 characters</li>
                                    <li>Use uppercase, lowercase, and numbers for security</li>
                                    <li>Avoid using common words</li>
                                </ul>
                            </div>
                            
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>Change Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.profile-image-container {
    position: relative;
    display: inline-block;
}

.profile-image-wrapper {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    overflow: hidden;
    border: 4px solid #e9ecef;
    background: #f8f9fa;
}

.profile-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.profile-image-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    font-size: 3rem;
}

.profile-image-edit {
    position: absolute;
    bottom: 10px;
    right: 10px;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #0d6efd;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid white;
}

.profile-image-edit:hover {
    background: #0b5ed7;
    transform: scale(1.1);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Profile image preview
    const profileInput = document.getElementById('profile_image_upload');
    if (profileInput) {
        profileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('profile-preview');
                    if (preview.tagName === 'IMG') {
                        preview.src = e.target.result;
                    } else {
                        preview.innerHTML = '<img src="' + e.target.result + '" class="profile-image">';
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Toggle password visibility is handled by assets/js/admin.js
    
    // Edit profile image on card click
    const profileImageEdit = document.querySelector('.profile-image-edit');
    if (profileImageEdit) {
        profileImageEdit.addEventListener('click', function() {
            document.getElementById('profile_image_upload').click();
        });
    }
});
</script>

<?php include '../layout/admin/footer.php'; ?>

<script>
function togglePassword(inputId, btn) {
    var target = document.getElementById(inputId);
    var icon = btn.querySelector('i');
    
    if (target && icon) {
        if (target.type === 'password') {
            target.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            target.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
}
</script>
