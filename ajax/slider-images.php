<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../modules/slider-images.php';

requireAdminLogin();

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'upload' && !empty($_FILES['slider_image'])) {
    $upload = uploadSliderImage($_FILES['slider_image']);
    if ($upload['success']) {
        echo json_encode(['success' => true, 'filename' => $upload['filename'], 'url' => getSliderImageUrl($upload['filename'])]);
    } else {
        echo json_encode(['success' => false, 'error' => $upload['error']]);
    }
    exit;
}

if ($action === 'delete' && !empty($_POST['slider_filename'])) {
    $slider_filename = basename($_POST['slider_filename']);
    if (deleteSliderImage($slider_filename)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to delete slider image.']);
    }
    exit;
}

if ($action === 'list') {
    $images = getAllSliderImages();
    echo json_encode(['success' => true, 'images' => $images]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid action.']);
