<?php
require_once '../app/config.php';
require_once '../app/helpers.php';
require_once '../modules/settings.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    jsonResponse(false, 'Unauthorized access');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'save') {
        $settings = $_POST['settings'] ?? [];
        $success = saveSettingsBatch($settings);
        $message = $success ? 'Settings updated successfully!' : 'Failed to update settings.';
        
        jsonResponse($success, $message);
    }
}

jsonResponse(false, 'Invalid request');
?>