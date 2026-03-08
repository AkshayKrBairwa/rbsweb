<?php
require_once '../app/config.php';
require_once '../app/helpers.php';
require_once '../modules/services.php';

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
            'slug' => cleanInput($_POST['slug']),
            'description' => cleanInput($_POST['description']),
            'full_description' => cleanInput($_POST['full_description']),
            'icon' => cleanInput($_POST['icon']),
            'icon_type' => cleanInput($_POST['icon_type']),
            'category' => cleanInput($_POST['category']),
            'display_order' => intval($_POST['display_order']),
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        // Handle icon image upload
        if (!empty($_FILES['icon_image']['name'])) {
            $upload = uploadFile($_FILES['icon_image']);
            if ($upload['success']) {
                $data['icon_image'] = $upload['filename'];
            }
        }
        
        if ($id) {
            $success = updateService($id, $data);
            $message = $success ? 'Service updated successfully!' : 'Failed to update service.';
        } else {
            $success = createService($data);
            $message = $success ? 'Service created successfully!' : 'Failed to create service.';
        }
        
        jsonResponse($success, $message);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'get' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $service = getServiceById($id);
        
        if ($service) {
            jsonResponse(true, '', $service);
        } else {
            jsonResponse(false, 'Service not found');
        }
    }
    
    if ($action === 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $success = deleteService($id);
        $message = $success ? 'Service deleted successfully!' : 'Failed to delete service.';
        
        jsonResponse($success, $message);
    }
}

jsonResponse(false, 'Invalid request');
?>
