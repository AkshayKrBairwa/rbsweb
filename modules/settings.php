<?php
require_once __DIR__ . '/../app/config.php';

/**
 * Get all settings from database
 * @param string|null $group Optional group filter
 * @return array Array of setting rows
 */
function getAllSettings($group = null) {
    $db = getDB();
    
    if ($group) {
        $stmt = $db->prepare("SELECT * FROM settings WHERE setting_group = ? ORDER BY setting_key");
        $stmt->bind_param("s", $group);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $db->query("SELECT * FROM settings ORDER BY setting_group, setting_key");
    }
    
    $settings = [];
    while ($row = $result->fetch_assoc()) {
        $settings[] = $row;
    }
    
    return $settings;
}

function saveSettingsBatch($settings) {
    $db = getDB();
    $success = true;
    
    foreach ($settings as $key => $value) {
        $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                             ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param("sss", $key, $value, $value);
        if (!$stmt->execute()) {
            $success = false;
        }
    }
    
    return $success;
}

/**
 * Upload website logo with automatic old file deletion
 */
function uploadWebsiteLogo($file, $old_logo = '') {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error: ' . $file['error']];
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
    
    // Check file size (max 2MB)
    if ($file_size > 2000000) {
        return ['success' => false, 'error' => 'Logo file must be less than 2MB'];
    }
    
    // Create logos directory if it doesn't exist
    $logo_path = UPLOAD_PATH . 'mainLogos/';
    if (!is_dir($logo_path)) {
        mkdir($logo_path, 0755, true);
    }
    
    // Delete old logo file if exists and is not a URL
    if (!empty($old_logo) && !filter_var($old_logo, FILTER_VALIDATE_URL)) {
        $old_file_path = $logo_path . $old_logo;
        if (file_exists($old_file_path)) {
            @unlink($old_file_path);
        }
    }
    
    $new_filename = 'site-logo-' . time() . '-' . uniqid() . '.' . $file_ext;
    $upload_path = $logo_path . $new_filename;
    
    if (move_uploaded_file($file_tmp, $upload_path)) {
        // Update setting in database
        updateSetting('site_logo', $new_filename);
        return ['success' => true, 'filename' => $new_filename, 'path' => $upload_path];
    }
    
    return ['success' => false, 'error' => 'Failed to upload logo'];
}

/**
 * Delete website logo and remove from settings
 */
function deleteWebsiteLogo($filename) {
    if (empty($filename) || filter_var($filename, FILTER_VALIDATE_URL)) {
        return false;
    }
    
    $logo_path = UPLOAD_PATH . 'mainLogos/' . $filename;
    
    // Delete file from directory
    $deleted = false;
    if (file_exists($logo_path)) {
        $deleted = @unlink($logo_path);
    }
    
    // Remove from settings
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM settings WHERE setting_key = 'site_logo'");
    $stmt->execute();
    
    return $deleted;
}

/**
 * Get website logo URL
 */
function getWebsiteLogoUrl() {
    $filename = getSetting('site_logo');
    
    if ($filename) {
        if (filter_var($filename, FILTER_VALIDATE_URL)) {
            return $filename;
        }
        return UPLOAD_URL . 'mainLogos/' . $filename;
    }
    
    // Fall back to .env default or default logo
    $defaultLogo = env('DEFAULT_LOGO', 'RECD.png');
    return BASE_URL . '/assets/' . $defaultLogo;
}

/**
 * Upload favicon with automatic old file deletion
 */
function uploadFavicon($file, $old_favicon = '') {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error: ' . $file['error']];
    }
    
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    // Only allow ico and png for favicon
    $allowed_types = ['ico', 'png'];
    if (!in_array($file_ext, $allowed_types)) {
        return ['success' => false, 'error' => 'Only ICO and PNG files are allowed for favicon'];
    }
    
    // Check file size (max 512KB)
    if ($file_size > 512000) {
        return ['success' => false, 'error' => 'Favicon must be less than 512KB'];
    }
    
    // Create favicon directory if it doesn't exist
    $upload_path = UPLOAD_PATH . 'favicon/';
    if (!is_dir($upload_path)) {
        mkdir($upload_path, 0755, true);
    }
    
    // Delete old favicon file if exists
    if (!empty($old_favicon)) {
        $old_file_path = $upload_path . $old_favicon;
        if (file_exists($old_file_path)) {
            @unlink($old_file_path);
        }
    }
    
    $new_filename = 'favicon.' . $file_ext;
    $upload_file_path = $upload_path . $new_filename;
    
    if (move_uploaded_file($file_tmp, $upload_file_path)) {
        // Update setting in database
        updateSetting('site_favicon', $new_filename);
        return ['success' => true, 'filename' => $new_filename, 'path' => $upload_file_path];
    }
    
    return ['success' => false, 'error' => 'Failed to upload favicon'];
}

/**
 * Delete uploaded file safely
 */
function deleteUploadedFile($filepath) {
    if (empty($filepath) || !file_exists($filepath)) {
        return false;
    }
    return @unlink($filepath);
}
