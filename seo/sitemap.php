<?php
require_once '../app/config.php';
require_once '../app/helpers.php';
require_once '../modules/services.php';
require_once '../modules/blogs.php';
require_once '../modules/portfolio.php';

// Check if static sitemap should be used
$static_sitemap_path = dirname(__DIR__) . '/seo/sitemap-static.xml';
if (getSetting('sitemap_mode') === 'static' && file_exists($static_sitemap_path)) {
    // Serve static sitemap
    header('Content-Type: application/xml; charset=utf-8');
    echo file_get_contents($static_sitemap_path);
    exit;
}

// Serve dynamic sitemap with settings
header('Content-Type: application/xml; charset=utf-8');

// Get settings from database
$settings = [
    'home_changefreq' => getSetting('sitemap_home_changefreq') ?: 'daily',
    'home_priority' => getSetting('sitemap_home_priority') ?: '1.0',
    'service_changefreq' => getSetting('sitemap_service_changefreq') ?: 'weekly',
    'service_priority' => getSetting('sitemap_service_priority') ?: '0.9',
    'blog_changefreq' => getSetting('sitemap_blog_changefreq') ?: 'weekly',
    'blog_priority' => getSetting('sitemap_blog_priority') ?: '0.8',
    'portfolio_changefreq' => getSetting('sitemap_portfolio_changefreq') ?: 'weekly',
    'portfolio_priority' => getSetting('sitemap_portfolio_priority') ?: '0.8',
    'include_images' => getSetting('sitemap_include_images') ?: 0,
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    
    <!-- Homepage -->
    <url>
        <loc><?php echo BASE_URL; ?>/</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq><?php echo $settings['home_changefreq']; ?></changefreq>
        <priority><?php echo $settings['home_priority']; ?></priority>
    </url>
    
    <!-- About Page -->
    <url>
        <loc><?php echo BASE_URL; ?>/about</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>
    
    <!-- Services Page -->
    <url>
        <loc><?php echo BASE_URL; ?>/services</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq><?php echo $settings['service_changefreq']; ?></changefreq>
        <priority><?php echo $settings['service_priority']; ?></priority>
    </url>
    
    <!-- Portfolio Page -->
    <url>
        <loc><?php echo BASE_URL; ?>/portfolio</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq><?php echo $settings['portfolio_changefreq']; ?></changefreq>
        <priority><?php echo $settings['portfolio_priority']; ?></priority>
    </url>
    
    <!-- Blog Page -->
    <url>
        <loc><?php echo BASE_URL; ?>/blog</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq><?php echo $settings['blog_changefreq']; ?></changefreq>
        <priority><?php echo $settings['blog_priority']; ?></priority>
    </url>
    
    <!-- Contact Page -->
    <url>
        <loc><?php echo BASE_URL; ?>/contact</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    
    <!-- Careers Page -->
    <url>
        <loc><?php echo BASE_URL; ?>/careers</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>
    
    <?php
    // Services URLs with dynamic priority
    $services = getAllServices();
    foreach ($services as $index => $service):
        $is_featured = $service['is_featured'] ?? 0;
        $priority = $is_featured ? '0.85' : $settings['service_priority'];
        $changefreq = $is_featured ? 'weekly' : $settings['service_changefreq'];
        
        $lastmod = !empty($service['updated_at']) ? date('Y-m-d', strtotime($service['updated_at'])) : date('Y-m-d', strtotime($service['created_at']));
    ?>
    <url>
        <loc><?php echo BASE_URL; ?>/services/<?php echo htmlspecialchars($service['slug']); ?></loc>
        <lastmod><?php echo $lastmod; ?></lastmod>
        <changefreq><?php echo $changefreq; ?></changefreq>
        <priority><?php echo $priority; ?></priority>
        <?php if ($settings['include_images'] && !empty($service['image'])): ?>
        <image:image>
            <image:loc><?php echo BASE_URL . '/assets/uploads/services/' . htmlspecialchars($service['image']); ?></image:loc>
            <image:title><?php echo htmlspecialchars($service['title']); ?></image:title>
        </image:image>
        <?php endif; ?>
    </url>
    <?php endforeach; ?>
    
    <?php
    // Blog URLs
    $blogs = getAllBlogs(true);
    foreach ($blogs as $blog):
        $lastmod = !empty($blog['updated_at']) ? date('Y-m-d', strtotime($blog['updated_at'])) : date('Y-m-d', strtotime($blog['published_at']));
    ?>
    <url>
        <loc><?php echo BASE_URL; ?>/blog/<?php echo htmlspecialchars($blog['slug']); ?></loc>
        <lastmod><?php echo $lastmod; ?></lastmod>
        <changefreq><?php echo $settings['blog_changefreq']; ?></changefreq>
        <priority><?php echo $settings['blog_priority']; ?></priority>
        <?php if ($settings['include_images'] && !empty($blog['featured_image'])): ?>
        <image:image>
            <image:loc><?php echo BASE_URL . '/assets/uploads/blogs/' . htmlspecialchars($blog['featured_image']); ?></image:loc>
            <image:title><?php echo htmlspecialchars($blog['title']); ?></image:title>
        </image:image>
        <?php endif; ?>
    </url>
    <?php endforeach; ?>
    
    <?php
    // Portfolio URLs
    $portfolio_items = getAllPortfolio();
    foreach ($portfolio_items as $item):
        $lastmod = !empty($item['updated_at']) ? date('Y-m-d', strtotime($item['updated_at'])) : date('Y-m-d', strtotime($item['created_at']));
    ?>
    <url>
        <loc><?php echo BASE_URL; ?>/portfolio/<?php echo htmlspecialchars($item['slug']); ?></loc>
        <lastmod><?php echo $lastmod; ?></lastmod>
        <changefreq><?php echo $settings['portfolio_changefreq']; ?></changefreq>
        <priority><?php echo $settings['portfolio_priority']; ?></priority>
        <?php if ($settings['include_images'] && !empty($item['image'])): ?>
        <image:image>
            <image:loc><?php echo BASE_URL . '/assets/uploads/portfolio/' . htmlspecialchars($item['image']); ?></image:loc>
            <image:title><?php echo htmlspecialchars($item['title']); ?></image:title>
        </image:image>
        <?php endif; ?>
    </url>
    <?php endforeach; ?>
    
</urlset>
