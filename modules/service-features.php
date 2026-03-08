<?php
require_once __DIR__ . '/../app/config.php';

/**
 * Create the service_features table if it doesn't exist
 */
function createServiceFeaturesTable() {
    $db = getDB();
    
    $sql = "CREATE TABLE IF NOT EXISTS service_features (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_id INT DEFAULT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        icon VARCHAR(100) DEFAULT 'fas fa-star',
        icon_type VARCHAR(20) DEFAULT 'icon',
        icon_image VARCHAR(255) DEFAULT '',
        feature_points TEXT,
        display_order INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_service_id (service_id),
        INDEX idx_display_order (display_order),
        INDEX idx_is_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->query($sql);
    
    // Add icon_type column if it doesn't exist
    $result = $db->query("SHOW COLUMNS FROM service_features LIKE 'icon_type'");
    if ($result->num_rows == 0) {
        $db->query("ALTER TABLE service_features ADD COLUMN icon_type VARCHAR(20) DEFAULT 'icon' AFTER icon");
    } else {
        // Ensure existing NULL values are set to 'icon'
        $db->query("UPDATE service_features SET icon_type = 'icon' WHERE icon_type IS NULL OR icon_type = ''");
    }
    
    // Add icon_image column if it doesn't exist
    $result = $db->query("SHOW COLUMNS FROM service_features LIKE 'icon_image'");
    if ($result->num_rows == 0) {
        $db->query("ALTER TABLE service_features ADD COLUMN icon_image VARCHAR(255) DEFAULT '' AFTER icon_type");
    } else {
        // Ensure existing NULL values are set to empty string
        $db->query("UPDATE service_features SET icon_image = '' WHERE icon_image IS NULL");
    }
}

/**
 * Get all service features
 */
function getAllServiceFeatures($active_only = false) {
    $db = getDB();
    
    // Ensure table exists
    createServiceFeaturesTable();
    
    $sql = "SELECT * FROM service_features";
    
    if ($active_only) {
        $sql .= " WHERE is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, title";
    
    $result = $db->query($sql);
    $features = [];
    
    while ($row = $result->fetch_assoc()) {
        // Parse feature_points JSON if exists
        if (!empty($row['feature_points'])) {
            $row['feature_points'] = json_decode($row['feature_points'], true);
        } else {
            $row['feature_points'] = [];
        }
        $features[] = $row;
    }
    
    return $features;
}

/**
 * Get service features by service ID
 */
function getServiceFeaturesByServiceId($service_id, $active_only = true) {
    $db = getDB();
    
    // Ensure table exists
    createServiceFeaturesTable();
    
    $service_id = intval($service_id);
    
    $sql = "SELECT * FROM service_features WHERE service_id = $service_id";
    
    if ($active_only) {
        $sql .= " AND is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, title";
    
    $result = $db->query($sql);
    
    $features = [];
    while ($row = $result->fetch_assoc()) {
        // Parse feature_points JSON if exists
        if (!empty($row['feature_points'])) {
            $row['feature_points'] = json_decode($row['feature_points'], true);
        } else {
            $row['feature_points'] = [];
        }
        $features[] = $row;
    }
    
    return $features;
}

/**
 * Get default service features (items with no specific service - shown on all services)
 */
function getDefaultServiceFeatures($active_only = false) {
    $db = getDB();
    
    createServiceFeaturesTable();
    
    $sql = "SELECT * FROM service_features WHERE service_id IS NULL";
    
    if ($active_only) {
        $sql .= " AND is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, title";
    
    $result = $db->query($sql);
    
    $features = [];
    while ($row = $result->fetch_assoc()) {
        // Parse feature_points JSON if exists
        if (!empty($row['feature_points'])) {
            $row['feature_points'] = json_decode($row['feature_points'], true);
        } else {
            $row['feature_points'] = [];
        }
        $features[] = $row;
    }
    
    return $features;
}

/**
 * Get service feature by ID
 */
function getServiceFeatureById($id) {
    $db = getDB();
    
    // Ensure table exists
    createServiceFeaturesTable();
    
    $stmt = $db->prepare("SELECT * FROM service_features WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $row = $result->fetch_assoc();
    if ($row && !empty($row['feature_points'])) {
        $row['feature_points'] = json_decode($row['feature_points'], true);
    } elseif ($row) {
        $row['feature_points'] = [];
    }
    
    return $row;
}

/**
 * Create service feature
 */
function createServiceFeature($data) {
    $db = getDB();
    
    // Ensure table exists
    createServiceFeaturesTable();
    
    $title = $data['title'] ?? '';
    $description = $data['description'] ?? '';
    $icon = $data['icon'] ?? 'fas fa-star';
    $icon_type = $data['icon_type'] ?? 'icon';
    $icon_image = $data['icon_image'] ?? '';
    $feature_points = !empty($data['feature_points']) ? json_encode($data['feature_points']) : '[]';
    $service_id = null;
    if (isset($data['service_id']) && $data['service_id'] !== '') {
        $service_id = intval($data['service_id']);
    }
    $display_order = isset($data['display_order']) ? intval($data['display_order']) : 0;
    $is_active = isset($data['is_active']) ? 1 : 0;
    
    $stmt = $db->prepare("INSERT INTO service_features (title, description, icon, icon_type, icon_image, feature_points, service_id, display_order, is_active) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssiii", $title, $description, $icon, $icon_type, $icon_image, $feature_points, $service_id, $display_order, $is_active);
    
    if ($stmt->execute()) {
        return $stmt->insert_id;
    }
    
    return false;
}

/**
 * Update service feature
 */
function updateServiceFeature($id, $data) {
    $db = getDB();
    
    $title = $data['title'] ?? '';
    $description = $data['description'] ?? '';
    $icon = $data['icon'] ?? 'fas fa-star';
    $icon_type = $data['icon_type'] ?? 'icon';
    $icon_image = $data['icon_image'] ?? '';
    $feature_points = !empty($data['feature_points']) ? json_encode($data['feature_points']) : '[]';
    $service_id = null;
    if (isset($data['service_id']) && $data['service_id'] !== '') {
        $service_id = intval($data['service_id']);
    }
    $display_order = isset($data['display_order']) ? intval($data['display_order']) : 0;
    $is_active = isset($data['is_active']) ? 1 : 0;
    
    // Get existing icon_image for potential deletion
    $old_icon_image = null;
    if (isset($data['icon_image'])) {
        $stmt = $db->prepare("SELECT icon_image FROM service_features WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $old_icon_image = $row['icon_image'] ?? null;
    }
    
    // Build dynamic UPDATE query to handle optional icon_image
    $sql = "UPDATE service_features 
            SET title = ?, description = ?, icon = ?, icon_type = ?, feature_points = ?, service_id = ?, display_order = ?, is_active = ?";
    
    $params = [$title, $description, $icon, $icon_type, $feature_points, $service_id, $display_order, $is_active];
    $types = "ssssiiii";
    
    // Add icon_image if provided
    if (isset($data['icon_image']) && $data['icon_image'] !== null) {
        $sql .= ", icon_image = ?";
        $params[] = $data['icon_image'];
        $types .= "s";
    }
    
    $sql .= " WHERE id = ?";
    $params[] = $id;
    $types .= "i";
    
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    $success = $stmt->execute();
    
    // Delete old icon image if new image is uploaded and old image exists
    if ($success && isset($data['icon_image']) && !empty($old_icon_image) && $old_icon_image !== $data['icon_image']) {
        deleteServiceFeatureIconImage($old_icon_image);
    }
    
    return $success;
}

/**
 * Delete service feature icon image file from directory
 */
function deleteServiceFeatureIconImage($icon_image) {
    if (empty($icon_image)) {
        return false;
    }
    
    // Use the deleteUploadFile helper for consistency
    return deleteUploadFile($icon_image, 'services');
}

/**
 * Delete service feature
 */
function deleteServiceFeature($id) {
    $db = getDB();
    
    // Get icon_image BEFORE deleting
    $stmt = $db->prepare("SELECT icon_image FROM service_features WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $icon_image = '';
    if ($row = $result->fetch_assoc()) {
        $icon_image = $row['icon_image'] ?? '';
    }
    
    $stmt = $db->prepare("DELETE FROM service_features WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    $success = $stmt->execute();
    
    // Delete icon image file if exists
    if ($success && !empty($icon_image)) {
        deleteServiceFeatureIconImage($icon_image);
    }
    
    return $success;
}

// Create table on include
createServiceFeaturesTable();

/**
 * Get service feature icon display (returns appropriate icon HTML based on icon_type)
 */
function getServiceFeatureIcon($feature) {
    if ($feature['icon_type'] === 'image' && !empty($feature['icon_image'])) {
        $icon_path = UPLOAD_PATH . 'services/' . $feature['icon_image'];
        if (file_exists($icon_path)) {
            return '<img src="' . UPLOAD_URL . 'services/' . htmlspecialchars($feature['icon_image']) . '" alt="' . htmlspecialchars($feature['title']) . '" class="service-feature-icon-img" style="width:50px;height:50px;object-fit:contain;">';
        }
    }
    // Fall back to icon class
    $icon = $feature['icon'] ?? 'fas fa-star';
    return '<i class="' . htmlspecialchars($icon) . '"></i>';
}
