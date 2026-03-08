<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';

// Set default page title and current page - will be overwritten by page if needed
$page_title = $page_title ?? 'Admin Panel';
$current_page = $current_page ?? basename($_SERVER['PHP_SELF']);

// Define getAdminPageTitle helper if not already defined
if (!function_exists('getAdminPageTitle')) {
    function getAdminPageTitle($action = null, $titles = []) {
        global $page_title;
        if (!empty($titles) && $action && isset($titles[$action])) {
            return $titles[$action];
        }
        return $page_title ?? 'Admin Panel';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?php echo htmlspecialchars($page_title); ?> | <?php echo htmlspecialchars(getSetting('site_title') ?? 'Admin Panel'); ?></title>
    
    <!-- Favicon -->
    <?php 
    $site_favicon = getSetting('site_favicon');
    $favicon_path = !empty($site_favicon) ? 'favicon/' . $site_favicon : 'favicon/favicon.ico';
    ?>
    <link rel="icon" type="image/x-icon" href="<?php echo BASE_URL; ?>/assets/uploads/<?php echo $favicon_path; ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo BASE_URL; ?>/assets/uploads/favicon/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo BASE_URL; ?>/assets/uploads/favicon/favicon.png">
    
    <!-- Bootstrap CSS -->
    <link href="<?php echo BASE_URL; ?>/assets/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="<?php echo BASE_URL; ?>/assets/libs/fontawesome/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display" rel="stylesheet">
    
    <link href="<?php echo BASE_URL; ?>/assets/css/admin.css" rel="stylesheet">
    
    <!-- CKEditor 5 -->
    <script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/translations/en.js"></script>
    
    <script>
        var BASE_URL = '<?php echo BASE_URL; ?>';
    </script>
</head>
<body>
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>
    
    <!-- Sidebar -->
    <?php include_once __DIR__ . '/sidebar.php'; ?>
    
    <!-- Main Content Area -->
    <div class="main-content-area">
        <?php include_once __DIR__ . '/topbar.php'; ?>
        
        <main class="page-content mt-4">
            <div class="container-fluid">
