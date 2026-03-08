<?php
require_once __DIR__ . '/../app/config.php';

/**
 * Validate testimonial data before create/update
 */
function validateTestimonialData($data, $is_update = false) {
    $errors = [];
    
    // Required fields validation
    if (empty(trim($data['client_name'] ?? ''))) {
        $errors['client_name'] = 'Client name is required';
    }
    
    if (empty(trim($data['content'] ?? ''))) {
        $errors['content'] = 'Testimonial content is required';
    }
    
    // Validate rating
    $rating = intval($data['rating'] ?? 5);
    if ($rating < 1 || $rating > 5) {
        $errors['rating'] = 'Rating must be between 1 and 5';
    }
    
    // Validate avatar_type
    $avatar_type = $data['avatar_type'] ?? 'initials';
    if (!in_array($avatar_type, ['initials', 'image'])) {
        $errors['avatar_type'] = 'Invalid avatar type';
    }
    
    // Avatar-specific validation
    if ($avatar_type === 'initials') {
        if (empty(trim($data['client_initials'] ?? ''))) {
            $errors['client_initials'] = 'Client initials are required for avatar type "initials"';
        }
        if (empty(trim($data['avatar_color'] ?? ''))) {
            $errors['avatar_color'] = 'Avatar color is required for avatar type "initials"';
        }
    } elseif ($avatar_type === 'image') {
        // For updates, we need to check if existing image exists
        // For creates, we'll handle in create function
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

function getAllTestimonials($active_only = true) {
    $db = getDB();
    $sql = "SELECT * FROM testimonials";
    
    if ($active_only) {
        $sql .= " WHERE is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, created_at DESC";
    
    $result = $db->query($sql);
    $testimonials = [];
    
    while ($row = $result->fetch_assoc()) {
        $testimonials[] = $row;
    }
    
    return $testimonials;
}

function getTestimonialById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM testimonials WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function createTestimonial($data) {
    // Validate data first
    $validation = validateTestimonialData($data, false);
    if (!$validation['valid']) {
        error_log('Testimonial validation failed: ' . print_r($validation['errors'], true));
        return false;
    }
    
    $db = getDB();
    
    // Ensure all values are properly handled
    $client_name = trim($data['client_name']) ?? '';
    $client_initials = trim($data['client_initials']) ?? '';
    $position = trim($data['position']) ?? '';
    $company = trim($data['company']) ?? '';
    $content = trim($data['content']) ?? '';
    $rating = isset($data['rating']) ? intval($data['rating']) : 5;
    $avatar_type = $data['avatar_type'] ?? 'initials';
    
    // Handle avatar_image
    $avatar_image = '';
    if ($avatar_type === 'image' && !empty($data['avatar_image'])) {
        $avatar_image = $data['avatar_image'];
    } elseif ($avatar_type === 'initials') {
        $avatar_image = '';
    }
    
    $avatar_color = $avatar_type === 'initials' ? ($data['avatar_color'] ?? '#4a6cf7') : '';
    $is_featured = isset($data['is_featured']) ? 1 : 0;
    $is_active = isset($data['is_active']) ? 1 : 0;
    $display_order = isset($data['display_order']) ? intval($data['display_order']) : 0;
    $seo_title = trim($data['seo_title'] ?? '');
    $seo_description = trim($data['seo_description'] ?? '');
    $focus_keywords = trim($data['focus_keywords'] ?? '');
    
    // Check if avatar_type is 'image', then avatar_image is required
    if ($avatar_type === 'image' && empty($avatar_image)) {
        error_log('Testimonial create failed: Avatar image is required when avatar_type is "image"');
        return false;
    }
    
    $stmt = $db->prepare("INSERT INTO testimonials (client_name, client_initials, position, company, content, rating, avatar_type, avatar_image, avatar_color, is_featured, is_active, display_order, seo_title, seo_description, focus_keywords) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssissssissss", 
        $client_name,
        $client_initials,
        $position,
        $company,
        $content,
        $rating,
        $avatar_type,
        $avatar_image,
        $avatar_color,
        $is_featured,
        $is_active,
        $display_order,
        $seo_title,
        $seo_description,
        $focus_keywords
    );
    
    $result = $stmt->execute();
    $stmt->close();
    
    if ($result) {
        return $db->insert_id;
    }
    
    return false;
}

function updateTestimonial($id, $data) {
    // Validate data first
    $validation = validateTestimonialData($data, true);
    if (!$validation['valid']) {
        error_log('Testimonial validation failed: ' . print_r($validation['errors'], true));
        return false;
    }
    
    $db = getDB();
    
    // Get existing testimonial data
    $existing = getTestimonialById($id);
    if (!$existing) {
        error_log("Testimonial with id=$id not found for update");
        return false;
    }
    
    // Get old avatar_image for potential deletion
    $old_avatar_image = $existing['avatar_image'] ?? '';
    
    // Build dynamic UPDATE query
    $sql = "UPDATE testimonials SET 
            client_name = ?, 
            client_initials = ?, 
            position = ?, 
            company = ?, 
            content = ?, 
            rating = ?, 
            avatar_type = ?, 
            avatar_color = ?, 
            is_featured = ?, 
            is_active = ?, 
            display_order = ?,
            seo_title = ?,
            seo_description = ?,
            focus_keywords = ?";
    
    $params = [
        trim($data['client_name']),
        trim($data['client_initials'] ?? ''),
        trim($data['position'] ?? ''),
        trim($data['company'] ?? ''),
        trim($data['content']),
        intval($data['rating']),
        $data['avatar_type'] ?? 'initials',
        ($data['avatar_type'] ?? 'initials') === 'initials' ? ($data['avatar_color'] ?? '#4a6cf7') : '',
        isset($data['is_featured']) ? 1 : 0,
        isset($data['is_active']) ? 1 : 0,
        intval($data['display_order'] ?? 0),
        trim($data['seo_title'] ?? ''),
        trim($data['seo_description'] ?? ''),
        trim($data['focus_keywords'] ?? '')
    ];
    
    $avatar_type = $data['avatar_type'] ?? 'initials';
    
    // Handle avatar_image update
    if (isset($data['avatar_image'])) {
        // New image provided
        $new_avatar_image = $data['avatar_image'];
        $sql .= ", avatar_image = ?";
        $params[] = $new_avatar_image;
        
        // Delete old image if different and exists
        if (!empty($old_avatar_image) && $old_avatar_image !== $new_avatar_image) {
            deleteTestimonialAvatarImage($old_avatar_image);
        }
    } elseif ($avatar_type === 'image' && empty($old_avatar_image)) {
        // Image type but no image provided and no existing image - error
        error_log('Testimonial update failed: Avatar image is required when avatar_type is "image"');
        return false;
    }
    // If avatar_type changed to 'initials' from 'image', we could optionally delete the old image
    // but let's keep it in case they switch back
    
    $sql .= " WHERE id = ?";
    $params[] = $id;
    
    $types = str_repeat('s', count($params) - 1) . 'i';
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    $success = $stmt->execute();
    $stmt->close();
    
    return $success;
}

function deleteTestimonial($id) {
    $db = getDB();
    
    // First check if testimonial exists
    $existing = getTestimonialById($id);
    if (!$existing) {
        error_log("Testimonial with id=$id not found for deletion");
        return false;
    }
    
    // Get avatar_image before deleting
    $avatar_image = $existing['avatar_image'] ?? '';
    
    // Delete testimonial from DB
    $stmt = $db->prepare("DELETE FROM testimonials WHERE id = ?");
    $stmt->bind_param("i", $id);
    $success = $stmt->execute();
    $stmt->close();
    
    // Delete avatar image file if exists
    if ($success && !empty($avatar_image)) {
        deleteTestimonialAvatarImage($avatar_image);
    }
    
    return $success;
}

/**
 * Delete testimonial avatar image file from directory
 */
function deleteTestimonialAvatarImage($avatar_image) {
    if (empty($avatar_image)) {
        return false;
    }
    
    $path = UPLOAD_PATH . 'testimonials/' . ltrim($avatar_image, '/');
    if (file_exists($path)) {
        @unlink($path);
        return true;
    }
    
    return false;
}

/**
 * Get testimonial avatar HTML based on avatar_type
 */
function getTestimonialAvatar($testimonial) {
    if ($testimonial['avatar_type'] === 'image' && !empty($testimonial['avatar_image'])) {
        $avatar_filename = $testimonial['avatar_image'];
        
        $testimonialsPath = UPLOAD_PATH . 'testimonials/' . $avatar_filename;
        if (file_exists($testimonialsPath)) {
            return '<img src="' . UPLOAD_URL . 'testimonials/' . htmlspecialchars($avatar_filename) . '" 
                    alt="' . htmlspecialchars($testimonial['client_name']) . '" 
                    class="testimonial-avatar-img"
                    style="width:64px;height:64px;object-fit:cover;border-radius:50%;">';
        }
        
        // Image not found, log error and fall back to initials
        error_log('Testimonial avatar image not found: ' . $avatar_filename);
    }
    
    // Fallback to initials - using red color (#f71735) to match theme
    return '<div class="client-avatar" 
            style="background-color:' . htmlspecialchars($testimonial['avatar_color'] ?? '#f71735') . ';
                    width:64px;height:64px;border-radius:50%;
                    display:flex;align-items:center;justify-content:center;
                    font-size:1.5rem;font-weight:700;color:#fff;">
            ' . htmlspecialchars($testimonial['client_initials'] ?? '') . '
            </div>';
}

/**
 * Clean up testimonials with empty required fields (orphaned records)
 */
function cleanupOrphanTestimonials() {
    $db = getDB();
    
    // Find testimonials missing required fields
    $stmt = $db->prepare("SELECT id, avatar_image FROM testimonials WHERE client_name = '' OR content = ''");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $deleted_count = 0;
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        $avatar_image = $row['avatar_image'] ?? '';
        
        // Delete the record
        $delete_stmt = $db->prepare("DELETE FROM testimonials WHERE id = ?");
        $delete_stmt->bind_param("i", $id);
        $success = $delete_stmt->execute();
        $delete_stmt->close();
        
        // Delete associated avatar image
        if ($success && !empty($avatar_image)) {
            deleteTestimonialAvatarImage($avatar_image);
        }
        
        if ($success) {
            $deleted_count++;
        }
    }
    $stmt->close();
    
    return $deleted_count;
}
?>
