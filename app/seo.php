<?php
require_once 'config.php';
require_once 'helpers.php';

// Global variable to store dynamic SEO data (set by individual pages)
$dynamic_seo_data = null;

/**
 * Set dynamic SEO data for individual pages (like blog posts)
 * Call this before head.php is included
 */
function setDynamicSeo($data) {
    global $dynamic_seo_data;
    $dynamic_seo_data = $data;
}

/**
 * Render SEO tags from dynamic data
 */
function renderDynamicSEOTags($seo) {
    $site_title = getSetting('site_title');
    $page_title = !empty($seo['page_title']) ? $seo['page_title'] : $site_title;
    
    $tags = '<title>' . htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') . '</title>' . PHP_EOL;
    
    // Meta description
    if (!empty($seo['meta_description'])) {
        $tags .= '<meta name="description" content="' . htmlspecialchars($seo['meta_description'], ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    }
    
    // Meta keywords
    if (!empty($seo['meta_keywords'])) {
        $tags .= '<meta name="keywords" content="' . htmlspecialchars($seo['meta_keywords'], ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    }
    
    // Robots
    $robots = !empty($seo['robots']) ? $seo['robots'] : 'index, follow';
    $tags .= '<meta name="robots" content="' . $robots . '">' . PHP_EOL;
    
    // Canonical
    if (!empty($seo['canonical_url'])) {
        $tags .= '<link rel="canonical" href="' . $seo['canonical_url'] . '">' . PHP_EOL;
    }
    
    // Open Graph
    $og_title = !empty($seo['og_title']) ? $seo['og_title'] : $page_title;
    $og_desc = !empty($seo['og_description']) ? $seo['og_description'] : $seo['meta_description'];
    $og_image = !empty($seo['og_image']) ? $seo['og_image'] : '';
    $og_url = !empty($seo['canonical_url']) ? $seo['canonical_url'] : '';
    
    $tags .= '<meta property="og:title" content="' . htmlspecialchars($og_title, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    $tags .= '<meta property="og:description" content="' . htmlspecialchars($og_desc, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    if ($og_url) {
        $tags .= '<meta property="og:url" content="' . $og_url . '">' . PHP_EOL;
    }
    if ($og_image) {
        $tags .= '<meta property="og:image" content="' . $og_image . '">' . PHP_EOL;
    }
    $tags .= '<meta property="og:type" content="article">' . PHP_EOL;
    $tags .= '<meta property="og:site_name" content="' . htmlspecialchars($site_title, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    
    // Twitter Card
    $tags .= '<meta name="twitter:card" content="summary_large_image">' . PHP_EOL;
    $tags .= '<meta name="twitter:title" content="' . htmlspecialchars($og_title, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    $tags .= '<meta name="twitter:description" content="' . htmlspecialchars($og_desc, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    if ($og_image) {
        $tags .= '<meta name="twitter:image" content="' . $og_image . '">' . PHP_EOL;
    }
    
    // Additional SEO meta tags
    $tags .= '<meta name="author" content="' . htmlspecialchars(getSetting('company_name'), ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    
    // Site verification meta tags
    $google_verification = getSetting('google_site_verification');
    $bing_verification = getSetting('bing_site_verification');
    
    if (!empty($google_verification)) {
        $tags .= '<meta name="google-site-verification" content="' . htmlspecialchars($google_verification, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    }
    
    if (!empty($bing_verification)) {
        $tags .= '<meta name="msvalidate.01" content="' . htmlspecialchars($bing_verification, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    }
    
    return $tags;
}

function getSEOData($page_slug = null) {
    if ($page_slug === null) {
        $page_slug = getCurrentPageSlug();
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM seo_data WHERE page_slug = ?");
    $stmt->bind_param("s", $page_slug);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row;
    }
    
    // Return default SEO data if not found
    return [
        'page_title' => getSetting('site_title'),
        'meta_description' => getSetting('site_description'),
        'meta_keywords' => '',
        'canonical_url' => getPageURL($page_slug),
        'robots_index' => 'index',
        'robots_follow' => 'follow',
        'og_title' => getSetting('site_title'),
        'og_description' => getSetting('site_description'),
        'og_image' => BASE_URL . '/assets/uploads/og-default.jpg'
    ];
}

function renderSEOTags($page_slug = null) {
    // Check for dynamic SEO data first (set by individual pages like blog posts)
    global $dynamic_seo_data;
    if (!empty($dynamic_seo_data)) {
        return renderDynamicSEOTags($dynamic_seo_data);
    }
    
    $seo = getSEOData($page_slug);
    $site_title = getSetting('site_title');
    $page_title = !empty($seo['page_title']) ? $seo['page_title'] : $site_title;
    
    $tags = '<title>' . htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') . '</title>' . PHP_EOL;
    
    // Meta description
    if (!empty($seo['meta_description'])) {
        $tags .= '<meta name="description" content="' . htmlspecialchars($seo['meta_description'], ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    }
    
    // Meta keywords
    if (!empty($seo['meta_keywords'])) {
        $tags .= '<meta name="keywords" content="' . htmlspecialchars($seo['meta_keywords'], ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    }
    
    // Robots
    $tags .= '<meta name="robots" content="' . $seo['robots_index'] . ', ' . $seo['robots_follow'] . '">' . PHP_EOL;
    
    // Canonical
    $tags .= '<link rel="canonical" href="' . $seo['canonical_url'] . '">' . PHP_EOL;
    
    // Open Graph
    $tags .= '<meta property="og:title" content="' . htmlspecialchars($seo['og_title'] ?? $page_title, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    $tags .= '<meta property="og:description" content="' . htmlspecialchars($seo['og_description'] ?? $seo['meta_description'], ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    $tags .= '<meta property="og:url" content="' . $seo['canonical_url'] . '">' . PHP_EOL;
    if (!empty($seo['og_image'])) {
        $tags .= '<meta property="og:image" content="' . $seo['og_image'] . '">' . PHP_EOL;
    }
    $tags .= '<meta property="og:type" content="website">' . PHP_EOL;
    $tags .= '<meta property="og:site_name" content="' . htmlspecialchars($site_title, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    
    // Twitter Card
    $tags .= '<meta name="twitter:card" content="summary_large_image">' . PHP_EOL;
    $tags .= '<meta name="twitter:title" content="' . htmlspecialchars($seo['og_title'] ?? $page_title, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    $tags .= '<meta name="twitter:description" content="' . htmlspecialchars($seo['og_description'] ?? $seo['meta_description'], ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    if (!empty($seo['og_image'])) {
        $tags .= '<meta name="twitter:image" content="' . $seo['og_image'] . '">' . PHP_EOL;
    }
    
    // Additional SEO meta tags
    $tags .= '<meta name="author" content="' . htmlspecialchars(getSetting('company_name'), ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    
    // Site verification meta tags
    $google_verification = getSetting('google_site_verification');
    $bing_verification = getSetting('bing_site_verification');
    
    if (!empty($google_verification)) {
        $tags .= '<meta name="google-site-verification" content="' . htmlspecialchars($google_verification, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    }
    
    if (!empty($bing_verification)) {
        $tags .= '<meta name="msvalidate.01" content="' . htmlspecialchars($bing_verification, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
    }
    
    return $tags;
}
