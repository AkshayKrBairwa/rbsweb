<?php
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/seo_helper.php';

function getAllServices($active_only = true) {
    $db = getDB();
    $sql = "SELECT * FROM services";
    
    if ($active_only) {
        $sql .= " WHERE is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, title";
    
    $result = $db->query($sql);
    $services = [];
    
    while ($row = $result->fetch_assoc()) {
        $services[] = $row;
    }
    
    return $services;
}

function getServiceBySlug($slug) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM services WHERE slug = ?");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function getServiceById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function createService($data) {
    $db = getDB();
    
    // Prepare variables with defaults
    $title = $data['title'] ?? '';
    $slug = $data['slug'] ?? '';
    $description = $data['description'] ?? '';
    $full_description = $data['full_description'] ?? '';
    $icon = $data['icon'] ?? '';
    $icon_type = $data['icon_type'] ?? 'icon';
    $icon_image = $data['icon_image'] ?? '';
    $category = $data['category'] ?? '';
    $display_order = isset($data['display_order']) ? intval($data['display_order']) : 0;
    $is_featured = isset($data['is_featured']) ? 1 : 0;
    $is_active = isset($data['is_active']) ? 1 : 0;
    
    $stmt = $db->prepare("INSERT INTO services (title, slug, description, full_description, hero_title, hero_subtitle, hero_image, icon, icon_type, icon_image, category, 
                         display_order, is_featured, is_active) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssssiii", 
        $title,
        $slug,
        $description,
        $full_description,
        $data['hero_title'],
        $data['hero_subtitle'],
        $data['hero_image'],
        $icon,
        $icon_type,
        $icon_image,
        $category,
        $display_order,
        $is_featured,
        $is_active
    );
    
    if ($stmt->execute()) {
        return $stmt->insert_id;
    }
    return false;
}

function updateService($id, $data) {
    $db = getDB();
    
    // Get existing icon_image for potential deletion
    $old_icon_image = null;
    if (isset($data['icon_image'])) {
        $stmt = $db->prepare("SELECT icon_image FROM services WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $old_icon_image = $row['icon_image'] ?? null;
    }
    
    // Build dynamic UPDATE query to handle optional icon_image
    $sql = "UPDATE services SET 
            title = ?, 
            slug = ?, 
            description = ?, 
            full_description = ?,
            hero_title = ?,
            hero_subtitle = ?,
            hero_image = ?,
            icon = ?, 
            icon_type = ?, 
            category = ?, 
            display_order = ?, 
            is_featured = ?, 
            is_active = ?";
    
    $params = [
        $data['title'],
        $data['slug'],
        $data['description'],
        $data['full_description'],
        $data['hero_title'] ?? '',
        $data['hero_subtitle'] ?? '',
        $data['hero_image'] ?? '',
        $data['icon'],
        $data['icon_type'] ?? 'icon',
        $data['category'],
        $data['display_order'],
        $data['is_featured'],
        $data['is_active']
    ];
    
    // Add icon_image if provided
    if (isset($data['icon_image']) && $data['icon_image'] !== null) {
        $sql .= ", icon_image = ?";
        $params[] = $data['icon_image'];
    }
    
    $sql .= " WHERE id = ?";
    $params[] = $id;
    
    $types = str_repeat('s', count($params) - 1) . 'i';
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    $success = $stmt->execute();
    
    // Delete old icon image if new image is uploaded and old image exists
    if ($success && isset($data['icon_image']) && !empty($old_icon_image) && $old_icon_image !== $data['icon_image']) {
        deleteServiceIconImage($old_icon_image);
    }
    
    return $success;
}

function deleteService($id) {
    $db = getDB();
    
    // Get icon_image and slug BEFORE deleting
    $stmt = $db->prepare("SELECT icon_image, slug FROM services WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $icon_image = '';
    $slug = '';
    if ($row = $result->fetch_assoc()) {
        $icon_image = $row['icon_image'];
        $slug = $row['slug'];
    }
    $stmt->close();
    
    // Delete SEO data for this service
    if (!empty($slug)) {
        $page_slug = 'services/' . $slug;
        $seo_stmt = $db->prepare("DELETE FROM seo_data WHERE page_slug = ?");
        $seo_stmt->bind_param("s", $page_slug);
        $seo_stmt->execute();
        $seo_stmt->close();
    }
    
    // Delete service from DB
    $stmt = $db->prepare("DELETE FROM services WHERE id = ?");
    $stmt->bind_param("i", $id);
    $success = $stmt->execute();
    $stmt->close();
    
    // Delete icon image file if exists
    if ($success && !empty($icon_image)) {
        deleteServiceIconImage($icon_image);
    }
    
    return $success;
}

/**
 * Delete service icon image file from directory
 */
function deleteServiceIconImage($icon_image) {
    if (empty($icon_image)) {
        return false;
    }
    
    $path = UPLOAD_PATH . 'services/' . ltrim($icon_image, '/');
    if (file_exists($path)) {
        @unlink($path);
        return true;
    }
    
    return false;
}

function getServiceCategories() {
    $db = getDB();
    $result = $db->query("SELECT DISTINCT category FROM services WHERE category IS NOT NULL AND category != '' ORDER BY category");
    $categories = [];
    
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row['category'];
    }
    
    return $categories;
}

/**
 * Get SEO data for a service from centralized seo_data table
 * Uses the new seo_helper functions
 */
function getServiceSEO($service_id) {
    $service = getServiceById($service_id);
    if (!$service) return null;
    return getSEOByEntity('service', $service_id, $service['slug']);
}

/**
 * Get service SEO data by slug from seo_data table
 */
function getServiceSEOBySlug($slug) {
    return getSEODataBySlug('services/' . $slug);
}

/**
 * Get service SEO schema data from service_seo table
 */
function getServiceSchemaData($service_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM service_seo WHERE service_id = ?");
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Get service-specific FAQs
 */
function getServiceFAQs($service_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM service_faqs WHERE service_id = ? AND is_active = 1 ORDER BY display_order");
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $faqs = [];
    
    while ($row = $result->fetch_assoc()) {
        $faqs[] = $row;
    }
    
    return $faqs;
}

/**
 * Get service icon display (returns appropriate icon HTML based on icon_type)
 */
function getServiceIcon($service) {
    if ($service['icon_type'] === 'image' && !empty($service['icon_image'])) {
        $icon_path = UPLOAD_PATH . 'services/' . $service['icon_image'];
        if (file_exists($icon_path)) {
            return '<img src="' . UPLOAD_URL . 'services/' . htmlspecialchars($service['icon_image']) . '" alt="' . htmlspecialchars($service['title']) . '" class="service-icon-img" style="width:50px;height:50px;object-fit:contain;">';
        }
    }
    return '<i class="' . htmlspecialchars($service['icon'] ?? 'fas fa-star') . '"></i>';
}

?>
