<?php
require_once '../app/config.php';
require_once '../app/helpers.php';
require_once '../modules/menus.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    jsonResponse(false, 'Unauthorized access');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'save') {
        $id = $_POST['id'] ?? 0;
        $data = [
            'title' => cleanInput($_POST['title']),
            'url' => cleanInput($_POST['url']),
            'parent_id' => intval($_POST['parent_id']),
            'menu_type' => cleanInput($_POST['menu_type']),
            'sort_order' => intval($_POST['sort_order']),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        if ($id) {
            $success = updateMenu($id, $data);
            $message = $success ? 'Menu item updated successfully!' : 'Failed to update menu item.';
        } else {
            $success = createMenu($data);
            $message = $success ? 'Menu item created successfully!' : 'Failed to create menu item.';
        }
        
        jsonResponse($success, $message);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'get' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $menu = getMenuById($id);
        
        if ($menu) {
            jsonResponse(true, '', $menu);
        } else {
            jsonResponse(false, 'Menu item not found');
        }
    }
    
    if ($action === 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $success = deleteMenu($id);
        $message = $success ? 'Menu item deleted successfully!' : 'Failed to delete menu item.';
        
        jsonResponse($success, $message);
    }
}

jsonResponse(false, 'Invalid request');
?>