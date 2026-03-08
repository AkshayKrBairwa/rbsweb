<?php
require_once '../app/config.php';
require_once '../app/helpers.php';
require_once '../modules/faqs.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    jsonResponse(false, 'Unauthorized access');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'save') {
        $id = $_POST['id'] ?? 0;
        $data = [
            'question' => trim($_POST['question'] ?? ''),
            'answer' => trim($_POST['answer'] ?? ''),
            'category' => trim($_POST['category'] ?? ''),
            'display_order' => intval($_POST['display_order'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'seo_title' => trim($_POST['seo_title'] ?? ''),
            'seo_description' => trim($_POST['seo_description'] ?? ''),
            'focus_keywords' => trim($_POST['focus_keywords'] ?? '')
        ];
        
        // Validate required fields
        $errors = [];
        if (empty($data['question'])) {
            $errors[] = 'Question is required';
        }
        if (empty($data['answer'])) {
            $errors[] = 'Answer is required';
        }
        if (empty($data['category'])) {
            $errors[] = 'Category is required';
        }
        
        if (!empty($errors)) {
            jsonResponse(false, implode(', ', $errors));
        }
        
        if ($id) {
            $success = updateFAQ($id, $data);
            $message = $success ? 'FAQ updated successfully!' : 'Failed to update FAQ.';
        } else {
            $success = createFAQ($data);
            $message = $success ? 'FAQ created successfully!' : 'Failed to create FAQ.';
        }
        
        jsonResponse($success, $message);
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            jsonResponse(false, 'FAQ ID is required');
        }
        
        // Check if FAQ exists
        $faq = getFAQById($id);
        if (!$faq) {
            jsonResponse(false, 'FAQ not found');
        }
        
        $success = deleteFAQ($id);
        $message = $success ? 'FAQ deleted successfully!' : 'Failed to delete FAQ.';
        
        jsonResponse($success, $message);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'get' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $faq = getFAQById($id);
        
        if ($faq) {
            jsonResponse(true, '', $faq);
        } else {
            jsonResponse(false, 'FAQ not found');
        }
    }
    
    if ($action === 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        
        if (!$id) {
            jsonResponse(false, 'FAQ ID is required');
        }
        
        // Check if FAQ exists
        $faq = getFAQById($id);
        if (!$faq) {
            jsonResponse(false, 'FAQ not found');
        }
        
        $success = deleteFAQ($id);
        $message = $success ? 'FAQ deleted successfully!' : 'Failed to delete FAQ.';
        
        jsonResponse($success, $message);
    }
}

jsonResponse(false, 'Invalid request');
?>
