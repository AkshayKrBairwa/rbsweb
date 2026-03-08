<?php
require_once '../app/config.php';
require_once '../app/helpers.php';
require_once '../modules/team.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    jsonResponse(false, 'Unauthorized access');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'save') {
        $id = $_POST['id'] ?? 0;
        
        // Convert individual social fields to JSON
        $social_links = [
            'facebook' => trim($_POST['social_facebook'] ?? ''),
            'twitter' => trim($_POST['social_twitter'] ?? ''),
            'instagram' => trim($_POST['social_instagram'] ?? ''),
            'linkedin' => trim($_POST['social_linkedin'] ?? '')
        ];
        
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'position' => trim($_POST['position'] ?? ''),
            'bio' => trim($_POST['bio'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'social_links' => json_encode($social_links),
            'display_order' => intval($_POST['display_order'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'seo_title' => trim($_POST['seo_title'] ?? ''),
            'seo_description' => trim($_POST['seo_description'] ?? ''),
            'focus_keywords' => trim($_POST['focus_keywords'] ?? '')
        ];
        
        // Handle image upload
        if (!empty($_FILES['image']['name'])) {
            $upload = uploadFile($_FILES['image'], 'team');
            if ($upload['success']) {
                $data['image'] = $upload['filename'];
            } else {
                jsonResponse(false, 'Upload failed: ' . $upload['error']);
            }
        } elseif (!empty($_POST['existing_image'])) {
            $data['image'] = trim($_POST['existing_image']);
        }
        
        // Validate required fields
        $errors = [];
        if (empty($data['name'])) {
            $errors[] = 'Name is required';
        }
        if (empty($data['position'])) {
            $errors[] = 'Position is required';
        }
        if (empty($data['bio'])) {
            $errors[] = 'Bio is required';
        }
        
        if (!empty($errors)) {
            jsonResponse(false, implode(', ', $errors));
        }
        
        if ($id) {
            $success = updateTeamMember($id, $data);
            $message = $success ? 'Team member updated successfully!' : 'Failed to update team member.';
        } else {
            $success = createTeamMember($data);
            $message = $success ? 'Team member created successfully!' : 'Failed to create team member.';
        }
        
        jsonResponse($success, $message);
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            jsonResponse(false, 'Team member ID is required');
        }
        
        // Check if team member exists
        $member = getTeamMemberById($id);
        if (!$member) {
            jsonResponse(false, 'Team member not found');
        }
        
        $success = deleteTeamMember($id);
        $message = $success ? 'Team member deleted successfully!' : 'Failed to delete team member.';
        
        jsonResponse($success, $message);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'get' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $member = getTeamMemberById($id);
        
        if ($member) {
            jsonResponse(true, '', $member);
        } else {
            jsonResponse(false, 'Team member not found');
        }
    }
    
    if ($action === 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        
        if (!$id) {
            jsonResponse(false, 'Team member ID is required');
        }
        
        // Check if team member exists
        $member = getTeamMemberById($id);
        if (!$member) {
            jsonResponse(false, 'Team member not found');
        }
        
        $success = deleteTeamMember($id);
        $message = $success ? 'Team member deleted successfully!' : 'Failed to delete team member.';
        
        jsonResponse($success, $message);
    }
}

jsonResponse(false, 'Invalid request');
?>
