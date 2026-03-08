<?php
require_once '../app/config.php';
require_once '../app/helpers.php';
require_once '../modules/testimonials.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    jsonResponse(false, 'Unauthorized access');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'save') {
        $id = $_POST['id'] ?? 0;
        $data = [
            'client_name' => trim($_POST['client_name'] ?? ''),
            'client_initials' => trim($_POST['client_initials'] ?? ''),
            'position' => trim($_POST['position'] ?? ''),
            'company' => trim($_POST['company'] ?? ''),
            'content' => trim($_POST['content'] ?? ''),
            'rating' => intval($_POST['rating'] ?? 5),
            'avatar_type' => $_POST['avatar_type'] ?? 'initials',
            'avatar_color' => $_POST['avatar_color'] ?? '#4a6cf7',
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'display_order' => intval($_POST['display_order'] ?? 0)
        ];
        
        // Handle avatar image upload
        $avatar_uploaded = false;
        if (!empty($_FILES['avatar_image']['name'])) {
            $upload = uploadFile($_FILES['avatar_image'], 'testimonials');
            if ($upload['success']) {
                $data['avatar_image'] = $upload['filename'];
                $avatar_uploaded = true;
            } else {
                jsonResponse(false, 'Upload failed: ' . $upload['error']);
            }
        } elseif (!empty($_POST['existing_avatar_image'])) {
            $data['avatar_image'] = trim($_POST['existing_avatar_image']);
        }
        
        // Validate required fields
        $errors = [];
        if (empty($data['client_name'])) {
            $errors[] = 'Client name is required';
        }
        if (empty($data['content'])) {
            $errors[] = 'Testimonial content is required';
        }
        if ($data['avatar_type'] === 'initials' && empty($data['client_initials'])) {
            $errors[] = 'Client initials are required when avatar type is initials';
        }
        if ($data['avatar_type'] === 'image' && !$avatar_uploaded && empty($_POST['existing_avatar_image'])) {
            $errors[] = 'Avatar image is required when avatar type is image';
        }
        
        if (!empty($errors)) {
            jsonResponse(false, implode(', ', $errors));
        }
        
        if ($id) {
            $success = updateTestimonial($id, $data);
            $message = $success ? 'Testimonial updated successfully!' : 'Failed to update testimonial.';
        } else {
            $success = createTestimonial($data);
            $message = $success ? 'Testimonial created successfully!' : 'Failed to create testimonial.';
        }
        
        jsonResponse($success, $message);
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            jsonResponse(false, 'Testimonial ID is required');
        }
        
        // Check if testimonial exists
        $testimonial = getTestimonialById($id);
        if (!$testimonial) {
            jsonResponse(false, 'Testimonial not found');
        }
        
        $success = deleteTestimonial($id);
        $message = $success ? 'Testimonial deleted successfully!' : 'Failed to delete testimonial.';
        
        jsonResponse($success, $message);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'get' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $testimonial = getTestimonialById($id);
        
        if ($testimonial) {
            jsonResponse(true, '', $testimonial);
        } else {
            jsonResponse(false, 'Testimonial not found');
        }
    }
    
    if ($action === 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        
        if (!$id) {
            jsonResponse(false, 'Testimonial ID is required');
        }
        
        // Check if testimonial exists
        $testimonial = getTestimonialById($id);
        if (!$testimonial) {
            jsonResponse(false, 'Testimonial not found');
        }
        
        $success = deleteTestimonial($id);
        $message = $success ? 'Testimonial deleted successfully!' : 'Failed to delete testimonial.';
        
        jsonResponse($success, $message);
    }
}

jsonResponse(false, 'Invalid request');
?>
