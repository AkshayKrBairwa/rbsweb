<?php
// This file is included in index.php which already starts output
// It should only contain <head> content
require_once __DIR__ . '/../../app/seo.php';
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../seo/schema.php';

// Get current page slug - set by index.php or derived from URL
$current_slug = $_SERVER['CURRENT_PAGE'] ?? 'home';
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <?php 
    // Use centralized SEO rendering
    echo renderSEOTags($current_slug);
    ?>
    
    <!-- Favicon -->
    <?php 
    $site_favicon = getSetting('site_favicon');
    $favicon_path = !empty($site_favicon) ? 'favicon/' . $site_favicon : 'favicon/favicon.ico';
    ?>
    <link rel="icon" type="image/x-icon" href="<?php echo BASE_URL; ?>/assets/uploads/<?php echo $favicon_path; ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo BASE_URL; ?>/assets/uploads/favicon/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo BASE_URL; ?>/assets/uploads/favicon/favicon.png">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet"></noscript>
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" media="print" onload="this.media='all'">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    
    <!-- Google Fonts - Preconnect -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Roboto:wght@300;400;500;700&display=swap" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@100;300;400;500;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    
    <!-- AOS Animation CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Global Variables -->
    <script>
        var BASE_URL = '<?php echo BASE_URL; ?>';
    </script>
    
    <!-- Analytics & Tracking Codes -->
    <?php
    $google_analytics = getSetting('google_analytics');
    $facebook_pixel = getSetting('facebook_pixel');
    $google_tag_manager = getSetting('google_tag_manager');
    $header_script = getSetting('header_script');
    ?>
    
    <!-- Google Analytics -->
    <?php if (!empty($google_analytics)): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo htmlspecialchars($google_analytics); ?>"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '<?php echo htmlspecialchars($google_analytics); ?>');
    </script>
    <?php endif; ?>
    
    <!-- Facebook Pixel -->
    <?php if (!empty($facebook_pixel)): ?>
    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '<?php echo htmlspecialchars($facebook_pixel); ?>');
    fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=<?php echo htmlspecialchars($facebook_pixel); ?>&ev=PageView&noscript=1"/></noscript>
    <?php endif; ?>
    
    <!-- Google Tag Manager -->
    <?php if (!empty($google_tag_manager)): ?>
    <script>
    (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','<?php echo htmlspecialchars($google_tag_manager); ?>');
    </script>
    <?php endif; ?>
    
    <!-- Custom Header Script -->
    <?php if (!empty($header_script)): ?>
    <?php echo $header_script; ?>
    <?php endif; ?>
    
    <!-- Schema.org Markup -->
    <?php echo generateOrganizationSchema(); ?>
</head>
<body data-page="<?php echo htmlspecialchars($current_slug); ?>">
    <?php if (!empty($google_tag_manager)): ?>
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo htmlspecialchars($google_tag_manager); ?>"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <?php endif; ?>
