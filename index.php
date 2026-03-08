<?php
/**
 * Main Entry Point
 * Handles URL routing for the application
 * 
 * Supports both:
 * - Local development: http://localhost/resmgmt/
 * - Production: https://rajoriya.in/
 */

require_once 'app/config.php';
require_once 'app/helpers.php';

// Get current page from URL
$request_uri = $_SERVER['REQUEST_URI'];
$base_path = BASE_PATH;

// Remove base path from request URI
if ($base_path && strpos($request_uri, $base_path) === 0) {
    $request_uri = substr($request_uri, strlen($base_path));
}

// Remove query string
$request_uri = strtok($request_uri, '?');

// Remove trailing slash
$request_uri = trim($request_uri, '/');

// Handle dynamic routes
$page_slug = 'home'; // Default page

// Pre-load blog data for SEO if it's a blog detail page
$preload_blog = null;
if (!empty($request_uri) && preg_match('/^blog\/([a-zA-Z0-9_-]+)$/', $request_uri, $matches)) {
    require_once 'app/seo.php';
    require_once 'modules/blogs.php';
    $preload_blog = getBlogBySlug($matches[1]);
    if ($preload_blog) {
        // Set dynamic SEO for blog post
        $og_image = '';
        if (!empty($preload_blog['featured_image'])) {
            $og_image = UPLOAD_URL . 'blogs/' . $preload_blog['featured_image'];
        }
        $seo_description = !empty($preload_blog['excerpt']) ? $preload_blog['excerpt'] : 
                          (!empty($preload_blog['content']) ? substr(strip_tags($preload_blog['content']), 0, 160) : '');
        
        setDynamicSeo([
            'page_title' => $preload_blog['title'] . ' - ' . getSetting('site_title'),
            'meta_description' => $seo_description,
            'meta_keywords' => $preload_blog['tags'] ?? '',
            'canonical_url' => BASE_URL . '/blog/' . $preload_blog['slug'],
            'og_title' => $preload_blog['title'],
            'og_description' => $seo_description,
            'og_image' => $og_image
        ]);
    }
}

// Pre-load service data for SEO if it's a service detail page
$preload_service = null;
if (!empty($request_uri) && preg_match('/^(?:services|service)\/([a-zA-Z0-9_-]+)$/', $request_uri, $service_matches)) {
    require_once 'app/seo.php';
    require_once 'modules/services.php';
    $service_slug = $service_matches[1] ?? '';
    if (!empty($service_slug)) {
        $preload_service = getServiceBySlug($service_slug);
        if ($preload_service) {
            // First check for custom SEO in seo_data table
            $service_seo = getServiceSEOBySlug($service_slug);
            
            if ($service_seo && !empty($service_seo['page_title'])) {
                // Use SEO data from centralized seo_data table
                setDynamicSeo([
                    'page_title' => $service_seo['page_title'] . ' - ' . getSetting('site_title'),
                    'meta_description' => $service_seo['meta_description'] ?? $preload_service['description'] ?? '',
                    'meta_keywords' => $service_seo['meta_keywords'] ?? '',
                    'canonical_url' => BASE_URL . '/services/' . $preload_service['slug'],
                    'og_title' => $service_seo['og_title'] ?? $preload_service['title'],
                    'og_description' => $service_seo['og_description'] ?? $preload_service['description'] ?? '',
                    'og_image' => $service_seo['og_image'] ?? ''
                ]);
            } else {
                // Generate SEO from service data
                setDynamicSeo([
                    'page_title' => $preload_service['title'] . ' - ' . getSetting('site_title'),
                    'meta_description' => !empty($preload_service['description']) ? substr($preload_service['description'], 0, 160) : getSetting('site_description'),
                    'meta_keywords' => $preload_service['category'] ?? '',
                    'canonical_url' => BASE_URL . '/services/' . $preload_service['slug'],
                    'og_title' => $preload_service['title'],
                    'og_description' => !empty($preload_service['description']) ? substr($preload_service['description'], 0, 200) : getSetting('site_description'),
                    'og_image' => ''
                ]);
            }
        }
    }
}

// Pre-load portfolio data for SEO if it's a portfolio detail page
$preload_portfolio = null;
if (!empty($request_uri) && preg_match('/^portfolio\/([a-zA-Z0-9_-]+)$/', $request_uri, $portfolio_matches)) {
    require_once 'app/seo.php';
    require_once 'modules/portfolio.php';
    $portfolio_slug = $portfolio_matches[1] ?? '';
    if (!empty($portfolio_slug)) {
        $preload_portfolio = getPortfolioBySlug($portfolio_slug);
        if ($preload_portfolio) {
            // Check for custom SEO in seo_data table
            $portfolio_seo = getSEODataBySlug('portfolio/' . $portfolio_slug);
            
            if ($portfolio_seo && !empty($portfolio_seo['page_title'])) {
                setDynamicSeo([
                    'page_title' => $portfolio_seo['page_title'] . ' - ' . getSetting('site_title'),
                    'meta_description' => $portfolio_seo['meta_description'] ?? $preload_portfolio['description'] ?? '',
                    'meta_keywords' => $portfolio_seo['meta_keywords'] ?? '',
                    'canonical_url' => BASE_URL . '/portfolio/' . $preload_portfolio['slug'],
                    'og_title' => $portfolio_seo['og_title'] ?? $preload_portfolio['title'],
                    'og_description' => $portfolio_seo['og_description'] ?? $preload_portfolio['description'] ?? '',
                    'og_image' => $portfolio_seo['og_image'] ?? ''
                ]);
            } else {
                // Generate SEO from portfolio data
                $og_image = '';
                if (!empty($preload_portfolio['featured_image'])) {
                    $og_image = UPLOAD_URL . 'portfolio/' . $preload_portfolio['featured_image'];
                }
                setDynamicSeo([
                    'page_title' => $preload_portfolio['title'] . ' - ' . getSetting('site_title'),
                    'meta_description' => !empty($preload_portfolio['description']) ? substr($preload_portfolio['description'], 0, 160) : getSetting('site_description'),
                    'meta_keywords' => $preload_portfolio['category'] ?? '',
                    'canonical_url' => BASE_URL . '/portfolio/' . $preload_portfolio['slug'],
                    'og_title' => $preload_portfolio['title'],
                    'og_description' => !empty($preload_portfolio['description']) ? substr($preload_portfolio['description'], 0, 200) : getSetting('site_description'),
                    'og_image' => $og_image
                ]);
            }
        }
    }
}

// Pre-load careers data for SEO if it's a career detail page
$preload_career = null;
if (!empty($request_uri) && preg_match('/^careers\/([a-zA-Z0-9_-]+)$/', $request_uri, $career_matches)) {
    require_once 'app/seo.php';
    require_once 'modules/careers.php';
    $career_slug = $career_matches[1] ?? '';
    if (!empty($career_slug)) {
        $preload_career = getVacancyBySlug($career_slug);
        if ($preload_career) {
            // Check for custom SEO in seo_data table
            $career_seo = getSEODataBySlug('careers/' . $career_slug);
            
            if ($career_seo && !empty($career_seo['page_title'])) {
                setDynamicSeo([
                    'page_title' => $career_seo['page_title'] . ' - ' . getSetting('site_title'),
                    'meta_description' => $career_seo['meta_description'] ?? $preload_career['description'] ?? '',
                    'meta_keywords' => $career_seo['meta_keywords'] ?? '',
                    'canonical_url' => BASE_URL . '/careers/' . $preload_career['slug'],
                    'og_title' => $career_seo['og_title'] ?? $preload_career['title'],
                    'og_description' => $career_seo['og_description'] ?? $preload_career['description'] ?? '',
                    'og_image' => $career_seo['og_image'] ?? ''
                ]);
            } else {
                // Generate SEO from career data
                setDynamicSeo([
                    'page_title' => $preload_career['title'] . ' - ' . getSetting('site_title'),
                    'meta_description' => !empty($preload_career['description']) ? substr($preload_career['description'], 0, 160) : getSetting('site_description'),
                    'meta_keywords' => $preload_career['category'] ?? '',
                    'canonical_url' => BASE_URL . '/careers/' . $preload_career['slug'],
                    'og_title' => $preload_career['title'],
                    'og_description' => !empty($preload_career['description']) ? substr($preload_career['description'], 0, 200) : getSetting('site_description'),
                    'og_image' => ''
                ]);
            }
        }
    }
}

if (!empty($request_uri)) {
    // Check if it's a service detail page (e.g., /services/amazon or /service/amazon)
    if (preg_match('/^(?:services|service)\/([a-zA-Z0-9_-]+)$/', $request_uri, $matches)) {
        $page_slug = 'service-single';
        $_GET['slug'] = $matches[1];
    }
    // Check if it's a blog detail page (e.g., /blog/post-title)
    elseif (preg_match('/^blog\/([a-zA-Z0-9_-]+)$/', $request_uri, $matches)) {
        $page_slug = 'blog-single';
        $_GET['slug'] = $matches[1];
    }
    // Check if it's a portfolio detail page (e.g., /portfolio/project-name)
    elseif (preg_match('/^portfolio\/([a-zA-Z0-9_-]+)$/', $request_uri, $matches)) {
        $page_slug = 'portfolio-single';
        $_GET['slug'] = $matches[1];
    }
    // Check if it's a career detail page (e.g., /careers/senior-php-developer)
    elseif (preg_match('/^careers\/([a-zA-Z0-9_-]+)$/', $request_uri, $matches)) {
        $page_slug = 'careers';
        $_GET['slug'] = $matches[1];
    }
    // Check for standard pages
    else {
        $valid_pages = ['about', 'services', 'portfolio', 'blog', 'contact', 'careers', 'terms', 'privacy-policy', 'disclaimer'];
        if (in_array($request_uri, $valid_pages)) {
            $page_slug = $request_uri;
        }
    }
}

// Set the page slug for SEO and consistency with helpers
$_SERVER['CURRENT_PAGE'] = $page_slug;

// Set proper HTTP status for 404 pages
if ($page_slug === 'home' && !empty($request_uri)) {
    // Check if the requested page doesn't exist
    $valid_routes = [
        'about', 'services', 'portfolio', 'blog', 'contact', 'careers', 'terms', 'privacy-policy', 'disclaimer',
        'services/', 'portfolio/', 'blog/', 'careers/'
    ];
    
    $is_valid_route = false;
    foreach ($valid_routes as $route) {
        if (strpos($request_uri, $route) === 0) {
            $is_valid_route = true;
            break;
        }
    }
    
    // Check for detail pages
    if (preg_match('/^(services|service|blog|portfolio|careers)\/[a-zA-Z0-9_-]+$/', $request_uri)) {
        $is_valid_route = true;
    }
    
    if (!$is_valid_route) {
        http_response_code(404);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once 'layout/frontend/head.php'; ?>
<body>
    <!-- ============================================
         HEADER SECTION
     ============================================ -->
    <?php require_once 'layout/frontend/header.php'; ?>

    <!-- ============================================
         MAIN CONTENT CONTAINER
     ============================================ -->
    <main id="content-container">
        <?php
        // Load appropriate section based on page slug
        $section_file = 'sections/' . $page_slug . '.php';
        
        if (file_exists($section_file)) {
            require_once $section_file;
        } else {
            // Default to home page if section not found
            require_once 'sections/home.php';
        }
        ?>
    </main>

    <!-- ============================================
         FLOATING CONTACT BUTTONS
     ============================================ -->
    <div class="floating-contact">

    <a class="contact-btn whatsapp"
       href="https://wa.me/<?php echo str_replace(['+', '-', ' '], '', getSetting('whatsapp_number')); ?>"
       target="_blank"
       aria-label="Chat with us on WhatsApp">
        <i class="fab fa-whatsapp" aria-hidden="true"></i>
        <span class="contact-tooltip">Chat on WhatsApp</span>
    </a>

    <a class="contact-btn call"
       href="tel:<?php echo getSetting('company_phone'); ?>"
       aria-label="Call us now">
        <i class="fas fa-phone" aria-hidden="true"></i>
        <span class="contact-tooltip">Call Us Now</span>
    </a>

</div>


    <!-- ============================================
         FOOTER SECTION
     ============================================ -->
    <?php require_once 'layout/frontend/footer.php'; ?>
</body>
</html>
