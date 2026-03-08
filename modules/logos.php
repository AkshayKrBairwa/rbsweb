<?php
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';

/**
 * Upload a logo file
 */
function uploadLogo($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error'];
    }
    
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    // Allow only image types
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];
    if (!in_array($file_ext, $allowed_types)) {
        return ['success' => false, 'error' => 'Only image files are allowed (jpg, png, gif, svg, webp)'];
    }
    
    // Check file size (max 2MB for logo)
    if ($file_size > 2000000) {
        return ['success' => false, 'error' => 'Logo file must be less than 2MB'];
    }
    
    // Create logos directory inside uploads if it doesn't exist
    $logo_path = UPLOAD_PATH . 'clientLogos/';
    if (!is_dir($logo_path)) {
        mkdir($logo_path, 0755, true);
    }
    
    $new_filename = 'logo-' . time() . '-' . uniqid() . '.' . $file_ext;
    $upload_path = $logo_path . $new_filename;
    
    if (move_uploaded_file($file_tmp, $upload_path)) {
        return ['success' => true, 'filename' => $new_filename, 'path' => $upload_path];
    }
    
    return ['success' => false, 'error' => 'Failed to upload logo'];
}

/**
 * Delete a logo file and database record
 */
function deleteLogo($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT filename FROM client_logos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $logo = $result->fetch_assoc();
    
    if (!$logo) {
        return false;
    }
    
    // Delete file from uploads/logos/
    $logo_path = UPLOAD_PATH . 'clientLogos/' . $logo['filename'];
    if (file_exists($logo_path)) {
        unlink($logo_path);
    }
    
    // Delete from database
    $stmt = $db->prepare("DELETE FROM client_logos WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    return $stmt->execute();
}

/**
 * Get logo URL
 */
function getLogoUrl($filename = null) {
    if (!$filename) {
        // Get first active logo
        $db = getDB();
        $result = $db->query("SELECT filename FROM client_logos WHERE is_active = 1 ORDER BY display_order LIMIT 1");
        if ($result) {
            $row = $result->fetch_assoc();
            $filename = $row['filename'] ?? null;
        }
    }
    
    if ($filename) {
        return UPLOAD_URL . 'clientLogos/' . $filename;
    }
    
    return BASE_URL . '/assets/RECD.png'; // Default logo fallback
}

/**
 * Get all logos from database
 */
function getAllLogos($active_only = false) {
    $db = getDB();
    
    if ($active_only) {
        $result = $db->query("SELECT * FROM client_logos WHERE is_active = 1 ORDER BY display_order, id");
    } else {
        $result = $db->query("SELECT * FROM client_logos ORDER BY display_order, id");
    }
    
    $logos = [];
    while ($row = $result->fetch_assoc()) {
        $logos[] = $row;
    }
    
    return $logos;
}

/**
 * Get logo by ID
 */
function getLogoById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM client_logos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

/**
 * Update logo details
 */
function updateLogo($id, $data) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE client_logos SET alt_text = ?, website_url = ?, display_order = ?, is_active = ? WHERE id = ?");
    $stmt->bind_param("sssii", 
        $data['alt_text'],
        $data['website_url'],
        $data['display_order'],
        $data['is_active'],
        $id
    );
    
    return $stmt->execute();
}

/**
 * Create a new logo record
 */
function createLogo($data) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO client_logos (filename, alt_text, website_url, display_order, is_active) VALUES (?, ?, ?, ?, ?)");
    $is_active = $data['is_active'] ?? 1;
    $stmt->bind_param("ssssi", 
        $data['filename'],
        $data['alt_text'],
        $data['website_url'],
        $data['display_order'],
        $is_active
    );
    
    return $stmt->execute();
}

/**
 * Get logos for frontend display
 */
function getLogosForFrontend() {
    return getAllLogos(true);
}
