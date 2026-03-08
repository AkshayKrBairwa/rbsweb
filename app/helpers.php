<?php
require_once 'config.php';

// Safe HTML escape function - handles null values
function esc($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Allow safe HTML content (for CKEditor output)
function allowHtml($string) {
    if (empty($string)) return '';
    // Allow common HTML tags from CKEditor while preventing XSS
    $allowed_tags = '<p><br><strong><b><em><i><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6><span><div><table><tr><td><th><thead><tbody><img>';
    $string = strip_tags($string, $allowed_tags);
    // Basic XSS prevention - remove javascript: and on* events
    $string = preg_replace('/javascript:/i', '', $string);
    $string = preg_replace('/on\w+\s*=/i', '', $string);
    return $string;
}

// Generate slug from title
function generateSlug($title) {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug;
}

// Get page URL
function getPageURL($slug) {
    if ($slug == 'home') {
        return BASE_URL . '/';
    }
    return BASE_URL . '/' . $slug;
}

// Get current page slug
function getCurrentPageSlug() {
    $request_uri = $_SERVER['REQUEST_URI'];
    $base_path = parse_url(BASE_URL, PHP_URL_PATH);
    
    // Remove base path from request URI
    if ($base_path && strpos($request_uri, $base_path) === 0) {
        $request_uri = substr($request_uri, strlen($base_path));
    }
    
    // Remove query string
    $request_uri = strtok($request_uri, '?');
    
    // Remove trailing slash
    $request_uri = trim($request_uri, '/');
    
    // If empty, it's home page
    if (empty($request_uri)) {
        return 'home';
    }
    
    return $request_uri;
}

// Format date safely (avoid bogus dates for invalid values like 0000-00-00)
function formatDate($date, $format = 'F j, Y') {
    if (empty($date)) return '';

    $timestamp = strtotime($date);
    if ($timestamp === false || $timestamp <= 0) {
        // Invalid or zero timestamp, return empty to avoid showing nonsense dates
        return '';
    }

    return date($format, $timestamp);
}

// Upload file
function uploadFile($file, $subdirectory = '', $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp']) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error: ' . $file['error']];
    }
    
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    if (!in_array($file_ext, $allowed_types)) {
        return ['success' => false, 'error' => 'Invalid file type. Allowed: ' . implode(', ', $allowed_types)];
    }
    
    if ($file_size > 5000000) { // 5MB
        return ['success' => false, 'error' => 'File too large (max 5MB)'];
    }
    
    $new_filename = uniqid() . '.' . $file_ext;
    
    // Build upload path with optional subdirectory
    $upload_base = UPLOAD_PATH;
    if (!empty($subdirectory)) {
        $upload_base = UPLOAD_PATH . $subdirectory . '/';
        // Create subdirectory if it doesn't exist
        if (!is_dir($upload_base)) {
            mkdir($upload_base, 0755, true);
        }
    }
    
    $upload_path = $upload_base . $new_filename;
    
    if (move_uploaded_file($file_tmp, $upload_path)) {
        // Return just the filename, not the subdirectory path
        return ['success' => true, 'filename' => $new_filename, 'subdirectory' => $subdirectory];
    }
    
    return ['success' => false, 'error' => 'Upload failed to move file'];
}

// Get client IP
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

// Sanitize output
function sanitizeOutput($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Sanitize HTML content while keeping allowed tags (for rich text fields)
function sanitizeHtml($html) {
    if (empty($html)) return '';
    // Remove script tags and potentially dangerous content
    $html = preg_replace('/<script[^>]*>.*?<\/script>/is', '', $html);
    $html = preg_replace('/<iframe[^>]*>.*?<\/iframe>/is', '', $html);
    $html = preg_replace('/<object[^>]*>.*?<\/object>/is', '', $html);
    $html = preg_replace('/<embed[^>]*>/is', '', $html);
    $html = preg_replace('/on\w+="[^"]*"/is', '', $html);
    $html = preg_replace('/on\w+=\'[^\']*\'/is', '', $html);
    $html = trim($html);
    return $html;
}

// JSON response helper
function jsonResponse($success = true, $message = '', $data = []) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}

// Get menu items
function getMenuItems($type = 'header') {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT id, title, url, parent_id, sort_order 
        FROM menus 
        WHERE menu_type = ? AND is_active = 1 
        ORDER BY sort_order, title
    ");
    $stmt->bind_param("s", $type);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $items = [];
    while ($row = $result->fetch_assoc()) {
        // Prepend BASE_URL to relative URLs
        if (strpos($row['url'], 'http') !== 0 && strpos($row['url'], '/') !== 0) {
            // URL doesn't start with http or /, prepend base path
            $row['url'] = BASE_URL . '/' . ltrim($row['url'], '/');
        } elseif (strpos($row['url'], '/') === 0) {
            // URL starts with /, prepend BASE_URL
            $row['url'] = BASE_URL . $row['url'];
        }
        $items[] = $row;
    }
    
    // Organize into hierarchy
    $hierarchy = [];
    foreach ($items as $item) {
        if ($item['parent_id'] == 0) {
            $hierarchy[$item['id']] = $item;
            $hierarchy[$item['id']]['children'] = [];
        }
    }
    
    foreach ($items as $item) {
        if ($item['parent_id'] != 0 && isset($hierarchy[$item['parent_id']])) {
            $hierarchy[$item['parent_id']]['children'][] = $item;
        }
    }
    
    return array_values($hierarchy);
}

// Generate initials
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    
    foreach ($words as $word) {
        if (!empty($word)) {
            $initials .= strtoupper($word[0]);
        }
    }
    
    return substr($initials, 0, 2);
}

// Get contact settings
function getContactSettings() {
    $db = getDB();
    $result = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_group = 'contact'");
    
    $settings = [];
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    // Set defaults if not found
    return [
        'phone' => isset($settings['phone']) ? $settings['phone'] : '+918560030482',
        'whatsapp' => isset($settings['whatsapp']) ? $settings['whatsapp'] : '+918560030482',
        'email' => isset($settings['email']) ? $settings['email'] : 'info@rajoriya.in'
    ];
}

// Delete a setting - only if not already defined
if (!function_exists('deleteSetting')) {
    function deleteSetting($key) {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM settings WHERE setting_key = ?");
        $stmt->bind_param("s", $key);
        return $stmt->execute();
    }
}

// Delete file from uploads folder
function deleteUploadFile($filename, $subdirectory = '') {
    if (empty($filename)) {
        return false;
    }
    
    $upload_base = UPLOAD_PATH;
    if (!empty($subdirectory)) {
        $upload_base = UPLOAD_PATH . $subdirectory . '/';
    }
    
    $file_path = $upload_base . $filename;
    
    // Check if file exists and delete it
    if (file_exists($file_path)) {
        return unlink($file_path);
    }
    
    return false;
}
?>
