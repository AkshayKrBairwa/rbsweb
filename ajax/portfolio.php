<?php
require_once '../app/config.php';
require_once '../app/helpers.php';
require_once '../modules/portfolio.php';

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
            'full_description' => $_POST['full_description'], // Don't clean HTML content
            'category' => cleanInput($_POST['category']),
            'tags' => cleanInput($_POST['tags']),
            'client_name' => cleanInput($_POST['client_name']),
            'project_date' => cleanInput($_POST['project_date']),
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        // Handle image upload
        if (!empty($_FILES['image']['name'])) {
            $upload = uploadFile($_FILES['image']);
            if ($upload['success']) {
                $data['image'] = $upload['filename'];
            }
        } elseif (!empty($_POST['existing_image'])) {
            $data['image'] = cleanInput($_POST['existing_image']);
        }
        
        if ($id) {
            $success = updatePortfolio($id, $data);
            $message = $success ? 'Portfolio item updated successfully!' : 'Failed to update portfolio item.';
        } else {
            $success = createPortfolio($data);
            $message = $success ? 'Portfolio item created successfully!' : 'Failed to create portfolio item.';
        }
        
        jsonResponse($success, $message);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'get' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $portfolio = getPortfolioById($id);
        
        if ($portfolio) {
            jsonResponse(true, '', $portfolio);
        } else {
            jsonResponse(false, 'Portfolio item not found');
        }
    }
    
    if ($action === 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $success = deletePortfolio($id);
        $message = $success ? 'Portfolio item deleted successfully!' : 'Failed to delete portfolio item.';
        
        jsonResponse($success, $message);
    }
}

jsonResponse(false, 'Invalid request');
?>