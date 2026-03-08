<?php
require_once '../app/config.php';
require_once '../app/auth.php';

requireAdminLogin();

// Static pages SEO management is now centralized in SEO Manager (seo.php)
// This file is kept only for backward compatibility and redirects to the new UI.

redirect(ADMIN_URL . '/seo.php');
