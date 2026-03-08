<?php
/**
 * Slider Images Management Module
 * Handles upload, delete, and retrieval of slider images
 */

function uploadSliderImage($file, $slider_type) {
    global $db;
    
    // Validate slider type
    $valid_types = ['hero', 'testimonials', 'portfolio', 'team', 'services'];
    if (!in_array($slider_type, $valid_types)) {
        return ['success' => false, 'message' => 'Invalid slider type'];
    }
    
    // Validate file
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB for sliders
    
    // Check file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF, and WebP allowed'];
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File size exceeds 5MB limit'];
    }
    
    // Create directory if not exists
    $upload_dir = BASE_PATH . '/assets/sliders/' . $slider_type . '/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'slider-' . time() . '-' . rand(1000, 9999) . '.' . $ext;
    $filepath = $upload_dir . $filename;
    
    // Move file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }
    
    // Store in database
    $stmt = $db->prepare("INSERT INTO slider_images (slider_type, filename, created_at) VALUES (?, ?, NOW())");
    if ($stmt) {
        $stmt->bind_param("ss", $slider_type, $filename);
        if ($stmt->execute()) {
            return ['success' => true, 'filename' => $filename, 'message' => 'Image uploaded successfully'];
        }
    }
    
    // Clean up file if DB insert fails
    unlink($filepath);
    return ['success' => false, 'message' => 'Failed to save image record'];
}

function deleteSliderImage($filename, $slider_type) {
    global $db;
    
    // Validate slider type
    $valid_types = ['hero', 'testimonials', 'portfolio', 'team', 'services'];
    if (!in_array($slider_type, $valid_types)) {
        return ['success' => false, 'message' => 'Invalid slider type'];
    }
    
    $upload_dir = BASE_PATH . '/assets/sliders/' . $slider_type . '/';
    $filepath = $upload_dir . basename($filename);
    
    // Verify file exists and is in correct directory
    if (!file_exists($filepath)) {
        return ['success' => false, 'message' => 'File not found'];
    }
    
    // Delete file
    if (!unlink($filepath)) {
        return ['success' => false, 'message' => 'Failed to delete file'];
    }
    
    // Check if this is set as active slider
    $setting_key = 'slider_' . $slider_type . '_active';
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    if ($stmt) {
        $stmt->bind_param("s", $setting_key);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row && $row['setting_value'] === $filename) {
            // Reset to default if this was the active image
            $stmt2 = $db->prepare("DELETE FROM settings WHERE setting_key = ?");
            $stmt2->bind_param("s", $setting_key);
            $stmt2->execute();
        }
    }
    
    // Delete from database
    $stmt = $db->prepare("DELETE FROM slider_images WHERE filename = ? AND slider_type = ?");
    if ($stmt) {
        $stmt->bind_param("ss", $filename, $slider_type);
        $stmt->execute();
    }
    
    return ['success' => true, 'message' => 'Image deleted successfully'];
}

function getSliderImages($slider_type) {
    global $db;
    
    $valid_types = ['hero', 'testimonials', 'portfolio', 'team', 'services'];
    if (!in_array($slider_type, $valid_types)) {
        return [];
    }
    
    $stmt = $db->prepare("SELECT * FROM slider_images WHERE slider_type = ? ORDER BY created_at DESC");
    if (!$stmt) {
        return [];
    }
    
    $stmt->bind_param("s", $slider_type);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $images = [];
    while ($row = $result->fetch_assoc()) {
        $images[] = $row;
    }
    
    return $images;
}

function setActiveSliderImage($slider_type, $filename) {
    global $db;
    
    $valid_types = ['hero', 'testimonials', 'portfolio', 'team', 'services'];
    if (!in_array($slider_type, $valid_types)) {
        return ['success' => false, 'message' => 'Invalid slider type'];
    }
    
    // Verify image exists
    $stmt = $db->prepare("SELECT id FROM slider_images WHERE filename = ? AND slider_type = ?");
    if (!$stmt) {
        return ['success' => false, 'message' => 'Database error'];
    }
    
    $stmt->bind_param("ss", $filename, $slider_type);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'Image not found'];
    }
    
    $setting_key = 'slider_' . $slider_type . '_active';
    
    // Update or insert setting
    $stmt = $db->prepare("
        INSERT INTO settings (setting_key, setting_value) 
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = ?
    ");
    
    if (!$stmt) {
        return ['success' => false, 'message' => 'Database error'];
    }
    
    $stmt->bind_param("sss", $setting_key, $filename, $filename);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Image set as active'];
    }
    
    return ['success' => false, 'message' => 'Failed to update setting'];
}

function getActiveSliderImage($slider_type) {
    global $db;
    
    $valid_types = ['hero', 'testimonials', 'portfolio', 'team', 'services'];
    if (!in_array($slider_type, $valid_types)) {
        return null;
    }
    
    $setting_key = 'slider_' . $slider_type . '_active';
    
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    if (!$stmt) {
        return null;
    }
    
    $stmt->bind_param("s", $setting_key);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row ? $row['setting_value'] : null;
}

function getSliderImageUrl($slider_type, $filename = null) {
    if ($filename === null) {
        $filename = getActiveSliderImage($slider_type);
    }
    
    if (!$filename) {
        return null;
    }
    
    $valid_types = ['hero', 'testimonials', 'portfolio', 'team', 'services'];
    if (!in_array($slider_type, $valid_types)) {
        return null;
    }
    
    $path = '/assets/sliders/' . $slider_type . '/' . basename($filename);
    return BASE_URL . $path;
}
?>
