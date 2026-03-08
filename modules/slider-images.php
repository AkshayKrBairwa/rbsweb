<?php
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';

function uploadSliderImage($file) {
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
    
    // Check file size (max 5MB for slider image)
    if ($file_size > 5000000) {
        return ['success' => false, 'error' => 'Slider image must be less than 5MB'];
    }
    
    // Create slider directory if it doesn't exist
    $slider_path = UPLOAD_PATH . 'slider/';
    if (!is_dir($slider_path)) {
        mkdir($slider_path, 0755, true);
    }
    
    $new_filename = 'slider-' . time() . '-' . rand(1000,9999) . '.' . $file_ext;
    $upload_path = $slider_path . $new_filename;
    
    if (move_uploaded_file($file_tmp, $upload_path)) {
        return ['success' => true, 'filename' => $new_filename, 'path' => $upload_path];
    }
    
    return ['success' => false, 'error' => 'Failed to upload slider image'];
}

function deleteSliderImage($filename) {
    $slider_path = UPLOAD_PATH . 'slider/' . $filename;
    if (file_exists($slider_path)) {
        return unlink($slider_path);
    }
    return false;
}

function getSliderImageUrl($filename) {
    if ($filename) {
        return BASE_URL . '/assets/uploads/slider/' . $filename;
    }
    return null;
}

function getAllSliderImages() {
    $slider_path = UPLOAD_PATH . 'slider/';
    if (!is_dir($slider_path)) {
        return [];
    }
    $images = [];
    $files = scandir($slider_path);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && is_file($slider_path . $file)) {
            $images[] = [
                'filename' => $file,
                'url' => BASE_URL . '/assets/uploads/slider/' . $file,
                'size' => filesize($slider_path . $file),
                'created' => filectime($slider_path . $file)
            ];
        }
    }
    // Sort by creation date, newest first
    usort($images, function($a, $b) {
        return $b['created'] - $a['created'];
    });
    return $images;
}
?>
