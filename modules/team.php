<?php
require_once __DIR__ . '/../app/config.php';

/**
 * Validate team member data before create/update
 */
function validateTeamMemberData($data, $is_update = false) {
    $errors = [];
    
    // Required fields validation
    if (empty(trim($data['name'] ?? ''))) {
        $errors['name'] = 'Name is required';
    }
    
    if (empty(trim($data['position'] ?? ''))) {
        $errors['position'] = 'Position is required';
    }
    
    if (empty(trim($data['bio'] ?? ''))) {
        $errors['bio'] = 'Bio is required';
    }
    
    // Validate email format if provided
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

function getAllTeamMembers($active_only = true) {
    $db = getDB();
    $sql = "SELECT * FROM team";
    
    if ($active_only) {
        $sql .= " WHERE is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, name";
    
    $result = $db->query($sql);
    $members = [];
    
    while ($row = $result->fetch_assoc()) {
        $members[] = $row;
    }
    
    return $members;
}

function getTeamMemberById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM team WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function createTeamMember($data) {
    // Validate data first
    $validation = validateTeamMemberData($data, false);
    if (!$validation['valid']) {
        error_log('Team member validation failed: ' . print_r($validation['errors'], true));
        return false;
    }
    
    $db = getDB();
    
    $name = trim($data['name']) ?? '';
    $position = trim($data['position']) ?? '';
    $bio = trim($data['bio']) ?? '';
    $image = $data['image'] ?? '';
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $social_links = $data['social_links'] ?? '{}';
    $display_order = intval($data['display_order'] ?? 0);
    $is_active = isset($data['is_active']) ? 1 : 0;
    $seo_title = trim($data['seo_title'] ?? '');
    $seo_description = trim($data['seo_description'] ?? '');
    $focus_keywords = trim($data['focus_keywords'] ?? '');
    
    $stmt = $db->prepare("INSERT INTO team (name, position, bio, image, email, phone, social_links, display_order, is_active, seo_title, seo_description, focus_keywords) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssissss", 
        $name,
        $position,
        $bio,
        $image,
        $email,
        $phone,
        $social_links,
        $display_order,
        $is_active,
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

function updateTeamMember($id, $data) {
    // Validate data first
    $validation = validateTeamMemberData($data, true);
    if (!$validation['valid']) {
        error_log('Team member validation failed: ' . print_r($validation['errors'], true));
        return false;
    }
    
    $db = getDB();
    
    // Check if team member exists
    $existing = getTeamMemberById($id);
    if (!$existing) {
        error_log("Team member with id=$id not found for update");
        return false;
    }
    
    // Get existing image for potential deletion
    $old_image = $existing['image'] ?? '';
    
    $name = trim($data['name']) ?? '';
    $position = trim($data['position']) ?? '';
    $bio = trim($data['bio']) ?? '';
    $image = $data['image'] ?? $old_image;
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $social_links = $data['social_links'] ?? '{}';
    $display_order = intval($data['display_order'] ?? 0);
    $is_active = isset($data['is_active']) ? 1 : 0;
    $seo_title = trim($data['seo_title'] ?? '');
    $seo_description = trim($data['seo_description'] ?? '');
    $focus_keywords = trim($data['focus_keywords'] ?? '');
    
    $stmt = $db->prepare("UPDATE team SET 
                         name = ?, 
                         position = ?, 
                         bio = ?, 
                         image = ?, 
                         email = ?, 
                         phone = ?, 
                         social_links = ?, 
                         display_order = ?, 
                         is_active = ?,
                         seo_title = ?,
                         seo_description = ?,
                         focus_keywords = ?
                         WHERE id = ?");
    $stmt->bind_param("sssssssisssii", 
        $name,
        $position,
        $bio,
        $image,
        $email,
        $phone,
        $social_links,
        $display_order,
        $is_active,
        $seo_title,
        $seo_description,
        $focus_keywords,
        $id
    );
    
    $success = $stmt->execute();
    
    // Delete old image if new image is uploaded and old image exists
    if ($success && !empty($data['image']) && !empty($old_image) && $old_image !== $data['image']) {
        deleteTeamMemberImage($old_image);
    }
    
    $stmt->close();
    
    return $success;
}

function deleteTeamMember($id) {
    $db = getDB();
    
    // First check if team member exists
    $existing = getTeamMemberById($id);
    if (!$existing) {
        error_log("Team member with id=$id not found for deletion");
        return false;
    }
    
    // Get image filename before deleting
    $image = $existing['image'] ?? '';

    // Delete member from DB
    $stmt = $db->prepare("DELETE FROM team WHERE id = ?");
    $stmt->bind_param("i", $id);
    $success = $stmt->execute();
    $stmt->close();

    // Delete image file if exists and not a URL
    if ($success && !empty($image)) {
        deleteTeamMemberImage($image);
    }
    
    return $success;
}

/**
 * Delete team member image file from directory
 */
function deleteTeamMemberImage($image) {
    if (empty($image) || filter_var($image, FILTER_VALIDATE_URL)) {
        return false;
    }
    
    $path = UPLOAD_PATH . 'team/' . ltrim($image, '/');
    if (file_exists($path)) {
        @unlink($path);
        return true;
    }
    
    return false;
}

/**
 * Get team member image URL
 */
function getTeamMemberImageUrl($image) {
    if (empty($image)) {
        return null;
    }
    
    if (filter_var($image, FILTER_VALIDATE_URL)) {
        return $image;
    }
    
    $teamPath = UPLOAD_PATH . 'team/' . ltrim($image, '/');
    if (file_exists($teamPath)) {
        return UPLOAD_URL . 'team/' . ltrim($image, '/');
    }
    
    return null;
}

/**
 * Clean up team members with empty required fields (orphaned records)
 */
function cleanupOrphanTeamMembers() {
    $db = getDB();
    
    // Find team members missing required fields
    $stmt = $db->prepare("SELECT id, image FROM team WHERE name = '' OR position = '' OR bio = ''");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $deleted_count = 0;
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        $image = $row['image'] ?? '';
        
        $delete_stmt = $db->prepare("DELETE FROM team WHERE id = ?");
        $delete_stmt->bind_param("i", $id);
        $success = $delete_stmt->execute();
        $delete_stmt->close();
        
        // Delete associated image
        if ($success && !empty($image)) {
            deleteTeamMemberImage($image);
        }
        
        if ($success) {
            $deleted_count++;
        }
    }
    $stmt->close();
    
    return $deleted_count;
}
?>
