<?php
require_once __DIR__ . '/../app/config.php';

/**
 * Create the service_grid_items table if it doesn't exist
 */
function createGridItemsTable() {
    $db = getDB();
    
    $sql = "CREATE TABLE IF NOT EXISTS service_grid_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_id INT DEFAULT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        image VARCHAR(255),
        display_order INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_service_id (service_id),
        INDEX idx_display_order (display_order),
        INDEX idx_is_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->query($sql);
}

/**
 * Get all grid items
 */
function getAllGridItems($active_only = false) {
    $db = getDB();
    
    // Ensure table exists
    createGridItemsTable();
    
    $sql = "SELECT * FROM service_grid_items";
    
    if ($active_only) {
        $sql .= " WHERE is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, title";
    
    $result = $db->query($sql);
    $items = [];
    
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    
    return $items;
}

/**
 * Get grid items by service ID - only service-specific items (not default)
 */
function getGridItemsByServiceId($service_id, $active_only = true) {
    $db = getDB();
    
    // Ensure table exists
    createGridItemsTable();
    
    $service_id = intval($service_id);
    
    // Build query - get items for this specific service ONLY (not default items)
    $sql = "SELECT * FROM service_grid_items WHERE service_id = $service_id";
    
    if ($active_only) {
        $sql .= " AND is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, title";
    
    $result = $db->query($sql);
    
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    
    return $items;
}

/**
 * Get default grid items (items with no specific service - shown on all services)
 */
function getDefaultGridItems($active_only = false) {
    $db = getDB();
    
    createGridItemsTable();
    
    $sql = "SELECT * FROM service_grid_items WHERE service_id IS NULL";
    
    if ($active_only) {
        $sql .= " AND is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, title";
    
    $result = $db->query($sql);
    
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    
    return $items;
}

/**
 * Get service-specific grid items (items with a specific service assigned)
 */
function getServiceSpecificGridItems($active_only = false) {
    $db = getDB();
    
    createGridItemsTable();
    
    $sql = "SELECT * FROM service_grid_items WHERE service_id IS NOT NULL";
    
    if ($active_only) {
        $sql .= " AND is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, title";
    
    $result = $db->query($sql);
    
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    
    return $items;
}

/**
 * Get grid item by ID
 */
function getGridItemById($id) {
    $db = getDB();
    
    // Ensure table exists
    createGridItemsTable();
    
    $stmt = $db->prepare("SELECT * FROM service_grid_items WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

/**
 * Create grid item
 */
function createGridItem($data) {
    $db = getDB();
    
    // Ensure table exists
    createGridItemsTable();
    
    $title = $data['title'] ?? '';
    $description = $data['description'] ?? '';
    $image = $data['image'] ?? '';
    $service_id = isset($data['service_id']) ? intval($data['service_id']) : null;
    $display_order = isset($data['display_order']) ? intval($data['display_order']) : 0;
    $is_active = isset($data['is_active']) ? 1 : 0;
    
    $stmt = $db->prepare("INSERT INTO service_grid_items (title, description, image, service_id, display_order, is_active) 
                         VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssiii", $title, $description, $image, $service_id, $display_order, $is_active);
    
    if ($stmt->execute()) {
        return $stmt->insert_id;
    }
    
    return false;
}

/**
 * Update grid item
 */
function updateGridItem($id, $data) {
    $db = getDB();
    
    $title = $data['title'] ?? '';
    $description = $data['description'] ?? '';
    $image = $data['image'] ?? '';
    $service_id = isset($data['service_id']) ? intval($data['service_id']) : null;
    $display_order = isset($data['display_order']) ? intval($data['display_order']) : 0;
    $is_active = isset($data['is_active']) ? 1 : 0;
    
    $stmt = $db->prepare("UPDATE service_grid_items 
                         SET title = ?, description = ?, image = ?, service_id = ?, display_order = ?, is_active = ? 
                         WHERE id = ?");
    $stmt->bind_param("sssiiii", $title, $description, $image, $service_id, $display_order, $is_active, $id);
    
    return $stmt->execute();
}

/**
 * Delete grid item
 */
function deleteGridItem($id) {
    $db = getDB();
    
    // First get the item to check if it has an image
    $item = getGridItemById($id);
    
    if ($item && !empty($item['image'])) {
        // Delete the image file from the uploads folder
        deleteUploadFile($item['image'], 'grid-items');
    }
    
    $stmt = $db->prepare("DELETE FROM service_grid_items WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    return $stmt->execute();
}

/**
 * Toggle grid item status
 */
function toggleGridItemStatus($id) {
    $db = getDB();
    
    $stmt = $db->prepare("UPDATE service_grid_items SET is_active = NOT is_active WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    return $stmt->execute();
}

// Create table on include
createGridItemsTable();

/**
 * Seed default grid items if they don't exist
 */
function seedDefaultGridItems() {
    $db = getDB();
    
    // Check if default items already exist
    $result = $db->query("SELECT COUNT(*) as count FROM service_grid_items WHERE service_id IS NULL");
    $row = $result->fetch_assoc();
    
    if ($row['count'] > 0) {
        return false; // Default items already exist
    }
    
    $default_items = [
        [
            'title' => 'Forward-Thinking Strategies',
            'description' => 'Successful e-commerce marketing requires a well-planned approach that integrates social media, email campaigns, content marketing, and affiliate partnerships. We help you leverage proven and innovative strategies—many of which your competitors have yet to adopt—to maximize growth and visibility.',
            'image' => 'Designer (7).jpeg',
            'display_order' => 1
        ],
        [
            'title' => 'Performance-Driven Solutions',
            'description' => 'Actionable insights — We guide you in building a strong foundation for long-term e-commerce success. Our consulting services are designed to support online businesses, sellers, and vendors with tailored strategies that drive measurable results.',
            'image' => 'Designer (8).jpeg',
            'display_order' => 2
        ],
        [
            'title' => 'Unlock Your Full Potential',
            'description' => 'Customized optimization — By prioritizing advanced e-commerce personalization, you can increase engagement, extend user sessions, and improve conversion rates. A personalized experience also strengthens customer relationships and enhances long-term brand loyalty.',
            'image' => 'Designer (12).jpeg',
            'display_order' => 3
        ]
    ];
    
    $stmt = $db->prepare("INSERT INTO service_grid_items (title, description, image, service_id, display_order, is_active) VALUES (?, ?, ?, NULL, ?, 1)");
    
    foreach ($default_items as $item) {
        $stmt->bind_param("sssi", $item['title'], $item['description'], $item['image'], $item['display_order']);
        $stmt->execute();
    }
    
    return true;
}

// Auto-seed default grid items
seedDefaultGridItems();
