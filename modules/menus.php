<?php
require_once __DIR__ . '/../app/config.php';

function getAllMenus($type = null, $active_only = true) {
    $db = getDB();
    $sql = "SELECT * FROM menus";
    
    $conditions = [];
    $params = [];
    $types = "";
    
    if ($type) {
        $conditions[] = "menu_type = ?";
        $params[] = $type;
        $types .= "s";
    }
    
    if ($active_only) {
        $conditions[] = "is_active = 1";
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $sql .= " ORDER BY menu_type, parent_id, sort_order, title";
    
    if (!empty($params)) {
        $stmt = $db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $db->query($sql);
    }
    
    $menus = [];
    while ($row = $result->fetch_assoc()) {
        $menus[] = $row;
    }
    
    return $menus;
}

function getMenuById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM menus WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function createMenu($data) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO menus (title, url, parent_id, menu_type, sort_order, is_active) 
                         VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssisii", 
        $data['title'],
        $data['url'],
        $data['parent_id'],
        $data['menu_type'],
        $data['sort_order'],
        $data['is_active']
    );
    
    return $stmt->execute();
}

function updateMenu($id, $data) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE menus SET 
                         title = ?, 
                         url = ?, 
                         parent_id = ?, 
                         menu_type = ?, 
                         sort_order = ?, 
                         is_active = ? 
                         WHERE id = ?");
    $stmt->bind_param("ssisiii", 
        $data['title'],
        $data['url'],
        $data['parent_id'],
        $data['menu_type'],
        $data['sort_order'],
        $data['is_active'],
        $id
    );
    
    return $stmt->execute();
}

function deleteMenu($id) {
    $db = getDB();
    
    // First delete all child items
    $stmt = $db->prepare("DELETE FROM menus WHERE parent_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    // Then delete the menu item itself
    $stmt = $db->prepare("DELETE FROM menus WHERE id = ?");
    $stmt->bind_param("i", $id);
    return $stmt->execute();
}

function getMenuTypes() {
    return ['header', 'footer'];
}

function getParentMenus($type = null, $exclude_id = null) {
    $db = getDB();
    $sql = "SELECT * FROM menus WHERE parent_id = 0";
    
    $conditions = [];
    $params = [];
    $types = "";
    
    if ($type) {
        $conditions[] = "menu_type = ?";
        $params[] = $type;
        $types .= "s";
    }
    
    if ($exclude_id) {
        $conditions[] = "id != ?";
        $params[] = $exclude_id;
        $types .= "i";
    }
    
    if (!empty($conditions)) {
        $sql .= " AND " . implode(" AND ", $conditions);
    }
    
    $sql .= " ORDER BY title";
    
    if (!empty($params)) {
        $stmt = $db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $db->query($sql);
    }
    
    $menus = [];
    while ($row = $result->fetch_assoc()) {
        $menus[] = $row;
    }
    
    return $menus;
}
?>