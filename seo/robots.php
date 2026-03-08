<?php
require_once '../app/config.php';
require_once '../app/helpers.php';

header('Content-Type: text/plain; charset=utf-8');

// Get settings from database
$robots_user_agent = getSetting('robots_user_agent') ?: '*';
$robots_allow = getSetting('robots_allow') ?: '';
$robots_disallow = getSetting('robots_disallow') ?: '/admin/, /ajax/, /assets/, /layout/, /modules/, /seo/, /app/';
$robots_sitemap_url = getSetting('robots_sitemap_url') ?: BASE_URL . '/sitemap.xml';
$robots_crawl_delay = getSetting('robots_crawl_delay') ?: '';
$robots_custom_content = getSetting('robots_custom_content') ?: '';
$site_name = getSetting('site_name') ?: 'Website';

echo "# robots.txt for " . $site_name . "\n";
echo "# Generated: " . date('Y-m-d H:i:s') . "\n\n";

echo "User-agent: " . $robots_user_agent . "\n";

// Handle Allow rules
if (!empty($robots_allow)) {
    $allows = explode("\n", $robots_allow);
    foreach ($allows as $allow) {
        $allow = trim($allow);
        if (!empty($allow)) {
            echo "Allow: " . $allow . "\n";
        }
    }
} else {
    echo "Allow: /\n";
}
echo "\n";

// Handle Disallow rules
if (!empty($robots_disallow)) {
    $disallows = explode("\n", $robots_disallow);
    foreach ($disallows as $disallow) {
        $disallow = trim($disallow);
        if (!empty($disallow)) {
            echo "Disallow: " . $disallow . "\n";
        }
    }
}

// Handle Crawl-delay
if (!empty($robots_crawl_delay)) {
    echo "Crawl-delay: " . $robots_crawl_delay . "\n";
}

// Custom content
if (!empty($robots_custom_content)) {
    echo "\n" . $robots_custom_content . "\n";
}

echo "\n";

// Sitemaps
echo "# Sitemaps\n";
echo "Sitemap: " . $robots_sitemap_url . "\n\n";

// Host preference
$host = str_replace(['https://', 'http://'], '', BASE_URL);
echo "Host: " . rtrim($host, '/') . "\n";
?>
