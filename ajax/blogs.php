<?php
require_once '../app/config.php';
require_once '../app/helpers.php';
require_once '../modules/blogs.php';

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
            'excerpt' => cleanInput($_POST['excerpt']),
            'content' => $_POST['content'], // Don't clean HTML content
            'category' => cleanInput($_POST['category']),
            'tags' => cleanInput($_POST['tags']),
            'author' => cleanInput($_POST['author']),
            'read_time' => cleanInput($_POST['read_time']),
            'is_published' => isset($_POST['is_published']) ? 1 : 0,
            'published_at' => isset($_POST['is_published']) ? date('Y-m-d H:i:s') : null
        ];
        
        // Handle featured image upload
        if (!empty($_FILES['featured_image']['name'])) {
            $upload = uploadFile($_FILES['featured_image'], 'blogs');
            if ($upload['success']) {
                $data['featured_image'] = $upload['filename'];
            }
        } elseif (!empty($_POST['existing_image'])) {
            $data['featured_image'] = cleanInput($_POST['existing_image']);
        }
        
        if ($id) {
            $success = updateBlog($id, $data);
            $message = $success ? 'Blog post updated successfully!' : 'Failed to update blog post.';
        } else {
            $success = createBlog($data);
            $message = $success ? 'Blog post created successfully!' : 'Failed to create blog post.';
        }
        
        jsonResponse($success, $message);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'get' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $blog = getBlogById($id);
        
        if ($blog) {
            jsonResponse(true, '', $blog);
        } else {
            jsonResponse(false, 'Blog post not found');
        }
    }
    
    if ($action === 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $success = deleteBlog($id);
        $message = $success ? 'Blog post deleted successfully!' : 'Failed to delete blog post.';
        
        jsonResponse($success, $message);
    }
    
    if ($action === 'toggle_publish' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $blog = getBlogById($id);
        
        if ($blog) {
            $new_status = $blog['is_published'] ? 0 : 1;
            $db = getDB();
            $stmt = $db->prepare("UPDATE blogs SET is_published = ?, published_at = ? WHERE id = ?");
            $published_at = $new_status ? date('Y-m-d H:i:s') : null;
            $stmt->bind_param("isi", $new_status, $published_at, $id);
            $success = $stmt->execute();
            $message = $success ? 'Blog post ' . ($new_status ? 'published' : 'unpublished') . ' successfully!' : 'Failed to update blog post status.';
            
            jsonResponse($success, $message);
        } else {
            jsonResponse(false, 'Blog post not found');
        }
    }
}

jsonResponse(false, 'Invalid request');
?>