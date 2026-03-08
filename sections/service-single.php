<?php
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../modules/services.php';
require_once __DIR__ . '/../modules/pricing.php';
require_once __DIR__ . '/../modules/testimonials.php';
require_once __DIR__ . '/../modules/team.php';
require_once __DIR__ . '/../modules/tools.php';
require_once __DIR__ . '/../modules/grid-items.php';
require_once __DIR__ . '/../modules/service-features.php';
require_once __DIR__ . '/../modules/section-visibility.php';
require_once __DIR__ . '/../seo/schema.php';

$slug = $_GET['slug'] ?? '';
$service = getServiceBySlug($slug);

// Check if service exists before accessing its properties
if (!$service) {
    http_response_code(404);
    echo '<div class="container py-5 text-center"><h1>Service Not Found</h1><p>The requested service could not be found.</p><a href="' . BASE_URL . '/services" class="btn btn-primary">Back to Services</a></div>';
    exit;
}

$service_faqs = getServiceFAQs($service['id']);
$pricing_plans = getPricingPlansByServiceId($service['id']);
$all_testimonials = getAllTestimonials();
$service_testimonials = array_filter($all_testimonials, function($testimonial) use ($service) {
    return strpos(strtolower($testimonial['content']), strtolower($service['category'])) !== false;
});
$all_team_members = getAllTeamMembers();
$service_tools = getToolsByServiceId($service['id']);

// Get grid items for this service
$service_grid_items = getGridItemsByServiceId($service['id']);
$default_grid_items = getDefaultGridItems(true);

// Merge default and service-specific grid items
$combined_grid_items = array_merge($default_grid_items, $service_grid_items);

// Get service features for this service
$service_features = getServiceFeaturesByServiceId($service['id'], true);
$default_features = getDefaultServiceFeatures(true);

// Merge default and service-specific features
$combined_features = array_merge($default_features, $service_features);
$grid_items = getGridItemsByServiceId($service['id']);

// Get H1 and H2 tags from SEO settings
$h1_tag = $service['h1_tag'] ?? $service['title'];
$h2_tag = $service['h2_tag'] ?? 'Professional ' . $service['title'] . ' Services';

// Dynamic Hero Section - use custom hero values if set, otherwise fall back to defaults
$hero_title = !empty($service['hero_title']) ? $service['hero_title'] : 'Your Partner for <span class="brand-red">E-Commerce Success</span>';
$hero_subtitle = !empty($service['hero_subtitle']) ? $service['hero_subtitle'] : $service['title']  . getSetting('site_name');
$hero_image = !empty($service['hero_image']) ? UPLOAD_URL . 'services/' . $service['hero_image'] : '../assets/uploads/bg/Designer (21).jpeg';

// Make Amazon style the default for all services
$is_amazon_service = true;

// Check if this is Flipkart service
$is_flipkart_service = (strtolower($service['slug']) === 'flipkart-account-management' || 
                       strtolower($service['slug']) === 'flipkart' ||
                       stripos($service['title'], 'flipkart') !== false);
?>
<!-- Service Single Page Content -->
<?php if ($is_amazon_service): ?>
    <style>
        .rounded-5 {
        border-radius: 5% 30%;
    }
    .brand-red { color: #f71735; }
        .bg-soft-red { background-color: #ffeef0; }
        .service-card {
            background: white;
            border-radius: 32px;
            padding: 1.8rem 1.8rem 2rem 1.8rem;
            box-shadow: 0 15px 30px -10px rgba(247, 23, 53, 0.08);
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid rgba(247, 23, 53, 0.1);
            height: 100%;
            text-align: left;
        }
        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 40px -12px rgba(247, 23, 53, 0.2);
        }
        /* More Services Cards - Match Feature Card Styling */
        .service-card .service-title-row {
            display: flex;
            align-items: flex-start;
           
        }
        .service-card .service-icon {
            font-size: 1rem;
            color: #f71735;
            margin-right: 0.75rem;
            width: 50px;
            height: 50px;
            min-width: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffeef0;
            border-radius: 50%;
            margin-top: 2px;
        }
        .service-card .title-content {
            flex: 1;
        }
        .service-card h2.service-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            line-height: 1.3;
        }
        .service-card h2.service-title a {
            color: #1e2b3a;
            text-decoration: none;
        }
        .service-card h2.service-title a:hover {
            color: #f71735;
        }
        .service-card .excerpt {
            font-size: 0.9rem;
            line-height: 1.4;
            margin-bottom: 1rem;
            text-align: left;
            color: #3f4a5c;
        }
        /* Modal Styling - Match Service Card Fonts */
        .modal-content {
            border-radius: 20px;
            border: none;
        }
        .modal-header {
            border-bottom: 1px solid rgba(247,23,53,0.1);
            padding: 1.25rem 1.5rem;
        }
        .modal-header .modal-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e2b3a;
        }
        .modal-body {
            padding: 1.5rem;
        }
        .modal-body h4 {
            font-size: 1rem;
            font-weight: 700;
            color: #1e2b3a;
            margin-bottom: 0.75rem;
        }
        .modal-body h5 {
            font-size: 0.85rem;
            font-weight: 700;
            color: #1e2b3a;
            margin-bottom: 0.5rem;
        }
        .modal-body p, .modal-body li {
            font-size: 0.8rem;
            line-height: 1.5;
            color: #5f6c80;
        }
        .modal-body ul li {
            margin-bottom: 0.4rem;
        }
        .modal-body .bg-light {
            background-color: #ffeef0 !important;
        }
        .meta-author {
            font-size: 0.95rem;
            color: #f71735;
            font-weight: 600;
            background: #ffeef0;
            display: inline-block;
            padding: 0.3rem 1.2rem;
            border-radius: 40px;
            margin-bottom: 1rem;
        }
        .meta-date {
            color: #5f6c80;
            font-size: 0.9rem;
            margin-left: 0.75rem;
        }
        .service-title {
            font-weight: 700;
            font-size: 1.7rem;
            line-height: 1.3;
            margin: 0.75rem 0 1rem 0;
        }
        .service-title a {
            color: #1e2b3a;
            text-decoration: none;
        }
        .service-title a:hover {
            color: #f71735;
        }
        .excerpt {
            color: #3f4a5c;
            font-size: 1rem;
            line-height: 1.5;
            margin-bottom: 1.6rem;
        }
        .consult-badge {
            background: #f71735;
            color: white;
            border-radius: 60px;
            padding: 0.45rem 1.5rem;
            font-weight: 600;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: background 0.2s;
        }
        .consult-badge:hover {
            background: #d6142f;
            color: white;
        }
        .section-header {
            margin-bottom: 3rem;
        }
        .section-header h1, .section-header h2 {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: -0.02em;
        }
        .divider-cute {
            height: 4px;
            width: 90px;
            background: linear-gradient(90deg, #f71735, #ff8fa3);
            border-radius: 4px;
            margin: 1rem 0 2rem 0;
        }
        .btn-consult {
            background-color: #f71735;
            color: white;
            border-radius: 40px;
            padding: 0.6rem 2rem;
            font-weight: 600;
            border: none;
            transition: all 0.2s;
        }
        .btn-consult:hover {
            background-color: #d6142f;
            color: white;
        }
        .btn-outline-purple {
            border: 2px solid #f71735;
            color: #f71735;
            border-radius: 40px;
            font-weight: 500;
            padding: 0.4rem 1.8rem;
            background: transparent;
        }
        .btn-outline-purple:hover {
            background-color: #f71735;
            color: white;
        }
        .section-title {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: -0.02em;
        }
        .feature-box {
            background: white;
            border-radius: 28px;
            height: 100%;
            box-shadow: 0 15px 30px -12px rgba(0,0,0,0.1);
            border: 1px solid rgba(247, 23, 53, 0.1);
            perspective: 1000px;
        }
        .feature-box-inner {
            position: relative;
            width: 100%;
            height: 100%;
            min-height: 320px;
            transition: transform 0.6s;
            transform-style: preserve-3d;
        }
        .feature-box:hover .feature-box-inner {
            transform: rotateY(180deg);
        }
        .feature-front, .feature-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            border-radius: 28px;
            padding: 2rem 1.8rem;
        }
        .feature-front {
            background: white;
            padding: 1.2rem;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .feature-front ul {
            text-align: left;
        }
        .feature-front ul li {
            font-size: 0.9rem;
        }
        .feature-back {
            background: linear-gradient(135deg, #f71735, #d6142f);
            color: white;
            transform: rotateY(180deg);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 1.2rem;
        }
        .feature-back h4 {
            font-size: 1.2rem;
            color: white;
            margin-bottom: 1rem;
        }
        .feature-back p {
            color: rgba(255,255,255,0.9);
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        .feature-back .btn {
            background: white;
            color: #f71735;
            font-weight: 600;
            padding: 0.75rem 2rem;
            border-radius: 50px;
        }
        .feature-back .btn:hover {
            background: #f8f9fa;
            color: #d6142f;
        }
        .feature-number {
            background-color: #f71735;
            color: white;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.2rem;
            margin-bottom: 1.2rem;
        }
        .feature-icon {
            font-size: 1rem;
            color: #f71735;
            margin-bottom: 1rem;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffeef0;
            border-radius: 50%;
            margin-left: auto;
            margin-right: auto;
        }
        .process-card:hover .rounded-circle {
            background: #f71735 !important;
        }
        .process-card:hover .rounded-circle i {
            color: white !important;
        }
        .process-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .feature-front h5 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.2;
            text-align: center;
        }
        .feature-front ul {
            margin-bottom: 1rem;
        }
        .service-tag {
            background: #ffeef0;
            color: #d6142f;
            padding: 0.3rem 1.2rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.9rem;
            display: inline-block;
            margin-bottom: 1rem;
        }
        .hero-badge {
            background: rgba(247, 23, 53, 0.08);
            padding: 0.5rem 1.25rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            color: #f71735;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
            border: 1px solid rgba(247, 23, 53, 0.15);
        }
        .hero-title {
            font-size: 2.2rem;
            font-weight: 800;
            line-height: 1.15;
            margin-bottom: 1.25rem;
            letter-spacing: -0.02em;
            color: #1e2b3a;
        }
        .hero-title .brand-red {
            color: #f71735;
            position: relative;
        }
        .hero-subtitle {
            font-size: 1.25rem;
            color: #5f6c80;
            line-height: 1.6;
            margin-bottom:0.5rem;
            font-weight: 500;
        }
        .hero-cta .btn-consult {
            background: #f71735;
            color: white;
            border: none;
            border-radius: 50px;
            padding: 0.875rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(247, 23, 53, 0.3);
        }
        
        /* Hero Image Rotation Animation */
        @keyframes heroImageRotate {
            0% {
                transform: rotate(0deg) scale(1);
            }
            25% {
                transform: rotate(5deg) scale(1.02);
            }
            50% {
                transform: rotate(0deg) scale(1);
            }
            75% {
                transform: rotate(-5deg) scale(1.02);
            }
            100% {
                transform: rotate(0deg) scale(1);
            }
        }
        
        @keyframes heroImageFloat {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-15px);
            }
        }
        
        .hero-cta .btn-consult:hover {
            background: #d6142f;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(247, 23, 53, 0.4);
        }
        .hero-card {
            background: linear-gradient(145deg, #fff5f6 0%, #ffeef0 100%);
            border-radius: 24px;
            padding: 0.5rem .5rem;
            text-align: center;
            border: 1px solid rgba(247, 23, 53, 0.1);
            box-shadow: 0 20px 40px rgba(247, 23, 53, 0.1);
            position: relative;
            overflow: hidden;
        }
       
        .hero-card-image {
            width: 100%;
            /* height: 180px; */
            object-fit: cover;
            border-radius: 16px;
            margin-bottom: .5rem;
            box-shadow: 0 10px 25px rgba(247, 23, 53, 0.15);
            /* border: 2px solid rgba(247, 23, 53, 0.1); */
            animation: heroImageRotate 3s ease-in-out infinite, heroImageFloat 2s ease-in-out infinite !important;
        }
        
        /* Service Description Image */
        .service-description-image {
            width: 100%;
            max-width: 500px;
            height: auto;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(247, 23, 53, 0.15);
            margin-top: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .service-description-image:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(247, 23, 53, 0.2);
        }
        
        @media (max-width: 991px) {
            .service-description-image {
                max-width: 400px;
                margin-top: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .service-description-image {
                max-width: 100%;
                margin-top: 0.75rem;
            }
        }
        hr.divider {
            height: 3px;
            background: linear-gradient(90deg, #f71735, #ff8fa3, #ffeef0);
            opacity: 0.5;
            width: 120px;
            margin: 1.8rem auto;
        }
        
        /* Benefits Section */
        .benefits-section {
            background: linear-gradient(135deg, #fff5f6 0%, #ffeef0 100%);
            padding: 5rem 0;
        }
        .benefits-card {
            background: white;
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: 0 15px 35px rgba(247, 23, 53, 0.1);
            border: 1px solid rgba(247, 23, 53, 0.08);
            height: 100%;
        }
        .benefits-card-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #ffeef0 0%, #fff5f6 100%);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
        }
        .benefits-card-icon i {
            font-size: 1.75rem;
            color: #f71735;
        }
        .benefits-card h4 {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1e2b3a;
            margin-bottom: 1.25rem;
        }
        .benefits-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .benefits-list li {
            padding: 0.75rem 0;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            border-bottom: 1px solid rgba(247, 23, 53, 0.08);
            font-size: 0.9rem;
        }
        .benefits-list li:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .benefits-list li:first-child {
            padding-top: 0;
        }
        .benefits-list li i {
            color: #f71735;
            font-size: 1rem;
            margin-top: 3px;
        }
        .benefits-list li strong {
            color: #1e2b3a;
            font-weight: 600;
            display: block;
            margin-bottom: 2px;
            font-size: 0.95rem;
        }
        .benefits-cta-section h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #1e2b3a;
            margin-bottom: 1rem;
        }
        .benefits-cta-section p {
            font-size: 1.1rem;
            color: #5f6c80;
            line-height: 1.7;
            margin-bottom: 1.5rem;
        }
        .benefits-feature-item {
            margin-bottom: 1.5rem;
        }
        .benefits-feature-item h5 {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1e2b3a;
            margin-bottom: 0.25rem;
        }
        .benefits-feature-item h5 i {
            color: #f71735;
            margin-right: 0.5rem;
        }
        .benefits-feature-item p {
            color: #5f6c80;
            font-size: 0.9rem;
            margin-bottom: 0;
            padding-left: 1.5rem;
        }
        .benefits-cta-btn {
            background: #f71735;
            color: white;
            border: none;
            border-radius: 50px;
            padding: 0.875rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(247, 23, 53, 0.3);
        }
        .benefits-cta-btn:hover {
            background: #d6142f;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(247, 23, 53, 0.4);
        }
    </style>

    <!-- Scroll Animation CSS -->
    <style>
        /* Initial hidden state for animations */
        .animate-on-scroll {
            opacity: 0;
            transform: translateX(0);
            transition: opacity 0.8s ease-out, transform 0.8s ease-out;
            will-change: opacity, transform;
        }
        
        /* Slide in from left animation */
        .slide-in-left {
            transform: translateX(-80px);
        }
        
        /* Slide in from right animation */
        .slide-in-right {
            transform: translateX(80px);
        }
        
        /* Animated state - brings element to final position */
        .animate-on-scroll.is-visible {
            opacity: 1;
            transform: translateX(0);
        }
        
        /* Red theme accent for animations */
        .animate-on-scroll.is-visible .brand-red {
            color: #f71735 !important;
        }
    </style>

    <!-- Main Hero -->
    <section class="container my-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-7 animate-on-scroll slide-in-left">
                <div class="hero-badge">
                    <i class="fas fa-rocket"></i> <?php echo htmlspecialchars($service['title']); ?>
                </div>
                <h1 class="hero-title"><?php echo $hero_title; ?></h1>
                <p class="hero-subtitle"><?php echo htmlspecialchars($hero_subtitle); ?></p>
                <p class="lead"> <?php echo htmlspecialchars_decode($service['full_description']); ?> </p>
                <div class="hero-cta">
                    <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-consult"><i class="fas fa-calendar-alt me-2"></i>Free Consultation</a>
                </div>
            </div>
            <div class="col-lg-5 animate-on-scroll slide-in-right">
                <div class="hero-card">
                    <img src="<?php echo $hero_image; ?>" alt="<?php echo htmlspecialchars($service['title']); ?>" class="hero-card-image">
                    
                </div>
            </div>
        </div>
       
    </section>
 <div class="divider mx-auto"></div>
    
    <?php
    // Reuse grid container for Amazon service as well
    $display_items = $grid_items;
    if (empty($display_items)) {
        $default_items = getDefaultGridItems(true);
        if (!empty($default_items)) {
            $display_items = array_map(function($item) {
                $item['image_source'] = 'grid-items';
                return $item;
            }, $default_items);
        }
    } else {
        // Use a new array to avoid reference issues
        $display_items = array_map(function($item) {
            $item['image_source'] = 'grid-items';
            return $item;
        }, $display_items);
    }
    ?>
    <section class="py-5" style="background: linear-gradient(145deg, #f9fafc 0%, #f1f4f9 100%);">
        <div class="container">
            <div class="row scroll-grid">
                <?php foreach ($display_items as $index => $item): ?>
                    <?php $is_left = ($index % 2 === 0); ?>
                    <?php $img_folder = $item['image_source'] ?? 'grid-items'; ?>
                    <div class="col-12">
                        <div class="grid-card" style="border: none; background: #e3f0ff; backdrop-filter: blur(4px); height: 100%; border-radius: 0; overflow: hidden;">
                            <div class="row g-0 align-items-center <?= !$is_left ? 'flex-row-reverse' : ''; ?>">
                                <div class="col-12 col-sm-5 mb-3 mb-sm-0" data-aos="fade-left" data-aos-duration="900" data-aos-offset="200">
                                    <div class="card-img-wrapper" style="width: 100%; aspect-ratio: 16/9; overflow: hidden;">
                                        <?php if (!empty($item['image'])): ?>
                                            <img src="../assets/uploads/<?= $img_folder; ?>/<?= esc($item['image']); ?>" alt="<?= esc($item['title']); ?>" class="img-fluid" style="width: 100%; height: 100%; object-fit: cover; border-radius: 0;">
                                        <?php else: ?>
                                            <div class="d-flex align-items-center justify-content-center bg-secondary" style="width: 100%; aspect-ratio: 16/9;">
                                                <i class="fas fa-image fa-3x text-white"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-7 p-3 <?= $is_left ? 'ps-sm-4' : ''; ?>" data-aos="fade-right" data-aos-duration="900" data-aos-offset="200" data-aos-delay="80">
                                    <h3 class="h5 fw-bold mb-2" style="color: #f71735;  "><?= esc($item['title']); ?></h3>
                                    <p class="small" style="color: #000000; text-align:justify;"><?= allowHtml($item['description']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>


    <!-- Key Features -->
    <?php if (getSectionVisibility('features')): ?>
    <section class="container my-5 pt-4" id="features">
        <div class="text-center mb-5 animate-on-scroll slide-in-left">
            <h2 class="section-title">Key Features That Drive Results</h2>
            <div class="divider mx-auto"></div>
        </div>
        <div class="row g-4">
            <?php if (!empty($combined_features)): ?>
                <?php foreach ($combined_features as $index => $feature): ?>
                    <div class="col-md-6 col-lg-4 animate-on-scroll <?php echo $index % 2 == 0 ? 'slide-in-left' : 'slide-in-right'; ?>">
                        <div class="feature-box">
                            <div class="feature-box-inner">
                                <div class="feature-front">
                                    <div class="feature-icon">
                                        <?php if ($feature['icon_type'] === 'image' && !empty($feature['icon_image'])): ?>
                                            <img src="<?php echo UPLOAD_URL . 'services/' . $feature['icon_image']; ?>" alt="<?php echo esc($feature['title']); ?>" style="width:50px;height:50px;object-fit:contain;">
                                        <?php else: ?>
                                            <i class="<?php echo htmlspecialchars($feature['icon'] ?? 'fas fa-star'); ?>"></i>
                                        <?php endif; ?>
                                    </div>
                                    <h5 class="fw-bold mb-2"><?php echo esc($feature['title']); ?></h5>
                                    <ul class="list-unstyled text-secondary">
                                        <?php if (!empty($feature['feature_points'])): ?>
                                            <?php foreach ($feature['feature_points'] as $point): ?>
                                                <?php if (!empty($point)): ?>
                                                    <li class="mb-2"><i class="fas fa-circle-check brand-red me-2"></i><?php echo esc($point); ?></li>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                                <div class="feature-back">
                                    <h4 class="fw-bold">Ready to Get Started?</h4>
                                    <p><?php echo !empty($feature['description']) ? esc($feature['description']) : 'Let our experts help you succeed.'; ?></p>
                                    <a href="<?php echo BASE_URL; ?>/contact" class="btn">Call Now</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Fallback default features if none in database -->
                <div class="col-md-6 col-lg-4 animate-on-scroll slide-in-left">
                    <div class="feature-box">
                        <div class="feature-box-inner">
                            <div class="feature-front">
                                <div class="feature-icon"><i class="fas fa-user-plus"></i></div>
                                <h5 class="fw-bold mb-2">Account Setup and Optimization</h5>
                                <ul class="list-unstyled text-secondary">
                                    <li class="mb-2"><i class="fas fa-circle-check brand-red me-2"></i>Professional seller account tailored to goals</li>
                                    <li class="mb-2"><i class="fas fa-circle-check brand-red me-2"></i>Optimizing details for visibility & credibility</li>
                                    <li class="mb-2"><i class="fas fa-circle-check brand-red me-2"></i>Ensuring compliance with policies</li>
                                </ul>
                            </div>
                            <div class="feature-back">
                                <h4 class="fw-bold">Ready to Get Started?</h4>
                                <p>Let our experts set up your account for success.</p>
                                <a href="<?php echo BASE_URL; ?>/contact" class="btn">Call Now</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 animate-on-scroll slide-in-right">
                    <div class="feature-box">
                        <div class="feature-box-inner">
                            <div class="feature-front">
                                <div class="feature-icon"><i class="fas fa-award"></i></div>
                                <h5 class="fw-bold mb-2">Best Branding Solutions</h5>
                                <ul class="list-unstyled text-secondary">
                                    <li class="mb-2"><i class="fas fa-circle-check brand-red me-2"></i>Leveraging brand assets to enhance image</li>
                                    <li class="mb-2"><i class="fas fa-circle-check brand-red me-2"></i>Creating effective branding strategies</li>
                                    <li class="mb-2"><i class="fas fa-circle-check brand-red me-2"></i>Maximizing brand awareness via social media</li>
                                </ul>
                            </div>
                            <div class="feature-back">
                                <h4 class="fw-bold">Build Your Brand</h4>
                                <p>Stand out from the competition with professional branding.</p>
                                <a href="<?php echo BASE_URL; ?>/contact" class="btn">Call Now</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 animate-on-scroll slide-in-left">
                    <div class="feature-box">
                        <div class="feature-box-inner">
                            <div class="feature-front">
                                <div class="feature-icon"><i class="fas fa-boxes"></i></div>
                                <h5 class="fw-bold mb-2">Inventory and Order Management</h5>
                                <ul class="list-unstyled text-secondary">
                                    <li class="mb-2"><i class="fas fa-circle-check brand-red me-2"></i>Monitoring levels: no stockouts/overstocking</li>
                                    <li class="mb-2"><i class="fas fa-circle-check brand-red me-2"></i>Efficient orders & returns management</li>
                                    <li class="mb-2"><i class="fas fa-circle-check brand-red me-2"></i>Multi‑channel syncing & inventory updates</li>
                                </ul>
                            </div>
                            <div class="feature-back">
                                <h4 class="fw-bold">Manage Inventory</h4>
                                <p>Never run out of stock with our expert inventory management.</p>
                                <a href="<?php echo BASE_URL; ?>/contact" class="btn">Call Now</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; // features visibility ?>

    <!-- Benefits Section -->
    <?php if (getSectionVisibility('benefits')): ?>
    <section class="benefits-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-5 mb-4 mb-lg-0 animate-on-scroll slide-in-left">
                    <div class="benefits-card">
                        <div class="benefits-card-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <h4>Benefits of Working with Us</h4>
                        <ul class="benefits-list">
                            <li>
                                <i class="fas fa-check-circle"></i>
                                <div>
                                    <strong>Maximum Growth</strong>
                                    Simplify your e-commerce experience with our expert solutions.
                                </div>
                            </li>
                            <li>
                                <i class="fas fa-check-circle"></i>
                                <div>
                                    <strong>Profitability & Drive</strong>
                                    Data-driven decisions that boost your bottom line.
                                </div>
                            </li>
                            <li>
                                <i class="fas fa-check-circle"></i>
                                <div>
                                    <strong>Tailored Strategies</strong>
                                    Custom solutions designed specifically for your brand.
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-7 benefits-cta-section animate-on-scroll slide-in-right">
                    <h2>Let <?php echo getSetting('site_name'); ?> Handle Your Success</h2>
                    <p>We specialize in managing and optimizing accounts to help you achieve unparalleled success in the competitive e-commerce landscape.</p>
                    <div class="mt-4">
                        <div class="row">
                            <div class="col-6 animate-on-scroll slide-in-left">
                                <div class="benefits-feature-item">
                                    <h5><i class="fas fa-bolt"></i>Efficient Strategies</h5>
                                    <p>Partnering with us gives you a competitive edge.</p>
                                </div>
                            </div>
                            <div class="col-6 animate-on-scroll slide-in-right">
                                <div class="benefits-feature-item">
                                    <h5><i class="fas fa-chart-line"></i>Proven Results</h5>
                                    <p>Track record of delivering measurable outcomes.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a href="<?php echo BASE_URL; ?>/contact" class="benefits-cta-btn"><i class="fas fa-envelope"></i>Contact Us Today</a>
                </div>
                
            </div>
        </div>
    </section>
    <?php endif; ?>

   

    <!-- Process Section -->
    <?php if (getSectionVisibility('process')): ?>
    <section class="bg-light py-5 my-5">
        <div class="container">
            <div class="text-center mb-5 animate-on-scroll slide-in-left">
                <h2 class="section-title">Our Process</h2>
                <p class="lead text-secondary">A systematic approach to your Amazon success</p>
            </div>
            <div class="d-flex flex-wrap justify-content-center align-items-center gap-3">
                <div class="text-center p-3 position-relative process-card animate-on-scroll slide-in-left" style="background:white;border-radius:15px;box-shadow:0 4px 15px rgba(0,0,0,0.1);cursor:pointer;min-width:200px;flex:1;max-width:250px;">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:50px;height:50px;background:#ffeef0;transition:0.3s;">
                        <i class="fas fa-search brand-red"></i>
                    </div>
                    <h5 style="font-size:1.2rem;">Analysis</h5>
                    <p class="text-secondary" style="font-size:0.9rem;">We analyze your current account status and identify opportunities.</p>
                    <div style="position:absolute;bottom:-10px;left:50%;transform:translateX(-50%);width:30px;height:30px;background:#f71735;color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:0.8rem;z-index:1;">1</div>
                </div>
                <i class="fas fa-chevron-right d-none d-md-inline" style="color:#f71735;font-size:1.5rem;"></i>
                <div class="text-center p-3 position-relative process-card animate-on-scroll slide-in-right" style="background:white;border-radius:15px;box-shadow:0 4px 15px rgba(0,0,0,0.1);cursor:pointer;min-width:200px;flex:1;max-width:250px;">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:50px;height:50px;background:#ffeef0;transition:0.3s;">
                        <i class="fas fa-pencil-alt brand-red"></i>
                    </div>
                    <h5 style="font-size:1.2rem;">Strategy</h5>
                    <p class="text-secondary" style="font-size:0.9rem;">We create a customized plan tailored to your business goals.</p>
                    <div style="position:absolute;bottom:-10px;left:50%;transform:translateX(-50%);width:30px;height:30px;background:#f71735;color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:0.8rem;z-index:1;">2</div>
                </div>
                <i class="fas fa-chevron-right d-none d-md-inline" style="color:#f71735;font-size:1.5rem;"></i>
                <div class="text-center p-3 position-relative process-card animate-on-scroll slide-in-left" style="background:white;border-radius:15px;box-shadow:0 4px 15px rgba(0,0,0,0.1);cursor:pointer;min-width:200px;flex:1;max-width:250px;">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:50px;height:50px;background:#ffeef0;transition:0.3s;">
                        <i class="fas fa-cogs brand-red"></i>
                    </div>
                    <h5 style="font-size:1.2rem;">Implementation</h5>
                    <p class="text-secondary" style="font-size:0.9rem;">Our team executes the strategy with precision and expertise.</p>
                    <div style="position:absolute;bottom:-10px;left:50%;transform:translateX(-50%);width:30px;height:30px;background:#f71735;color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:0.8rem;z-index:1;">3</div>
                </div>
                <i class="fas fa-chevron-right d-none d-md-inline" style="color:#f71735;font-size:1.5rem;"></i>
                <div class="text-center p-3 position-relative process-card animate-on-scroll slide-in-right" style="background:white;border-radius:15px;box-shadow:0 4px 15px rgba(0,0,0,0.1);cursor:pointer;min-width:200px;flex:1;max-width:250px;">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:50px;height:50px;background:#ffeef0;transition:0.3s;">
                        <i class="fas fa-chart-line brand-red"></i>
                    </div>
                    <h5 style="font-size:1.2rem;">Optimization</h5>
                    <p class="text-secondary" style="font-size:0.9rem;">Continuous monitoring and improvement for sustained growth.</p>
                    <div style="position:absolute;bottom:-10px;left:50%;transform:translateX(-50%);width:30px;height:30px;background:#f71735;color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:0.8rem;z-index:1;">4</div>
                </div>
            </div>
        </div>
    </section>

   
 
  
    <!-- More Services Section -->
    <section class="container my-5 py-4">
        <div class="section-header animate-on-scroll slide-in-left" style="text-align: left;">
            <h2>More Services <span>📋</span></h2>
            <div class="divider-cute" style="margin-left: 0;"></div>
            <p class="lead text-secondary">Expert e‑commerce solutions for every marketplace — from Flipkart to Myntra, Ajio & Amazon.</p>
        </div>

        <div class="row g-4" style="text-align: left;">
            <!-- Flipkart Listing card -->
            <div class="col-lg-6 animate-on-scroll slide-in-left">
                <div class="service-card">
                    <div class="service-title-row">
                        <div class="service-icon"><i class="fas fa-shopping-bag fa-lg"></i></div>
                        <div class="title-content">
                            <h2 class="service-title">Flipkart Listing Services</h2>
                        </div>
                    </div>
                    <p class="excerpt"><span class="fw-semibold">Flipkart Listing Services provided by <?php echo getSetting('site_name'); ?>:</span> A Complete Guide. Increased Visibility, better conversion rates, and enhanced brand presence. Call now for free consultation ...</p>
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <a href="<?php echo BASE_URL; ?>/contact" class="consult-badge"><i class="fas fa-phone-alt"></i> Free consultation</a>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#flipkartModal" class="text-decoration-none small fw-semibold" style="color:#f71735;">Read more <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
            </div>

            <!-- Myntra Listing card -->
            <div class="col-lg-6 animate-on-scroll slide-in-right">
                <div class="service-card">
                    <div class="service-title-row">
                        <div class="service-icon"><i class="fas fa-tshirt fa-lg"></i></div>
                        <div class="title-content">
                            <h2 class="service-title">Myntra Listing Services</h2>
                        </div>
                    </div>
                    <p class="excerpt"><span class="fw-semibold">Myntra Listing Services by <?php echo getSetting('site_name'); ?>:</span> Empowering Your E‑commerce Business. Free consultation call now. Why Myntra? Myntra is a leading destination for online fashion & lifestyle.</p>
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <a href="<?php echo BASE_URL; ?>/contact" class="consult-badge"><i class="fas fa-phone-alt"></i> Free consultation</a>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#myntraModal" class="text-decoration-none small fw-semibold" style="color:#f71735;">Read more <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
            </div>

            <!-- Ajio Listing card -->
            <div class="col-lg-6 animate-on-scroll slide-in-left">
                <div class="service-card">
                    <div class="service-title-row">
                        <div class="service-icon"><i class="fas fa-shoe-prints fa-lg"></i></div>
                        <div class="title-content">
                            <h2 class="service-title">Ajio Listing Services</h2>
                        </div>
                    </div>
                    <p class="excerpt"><span class="fw-semibold">Ajio Listing Services by <?php echo getSetting('site_name'); ?>:</span> Elevate Your Online Business. Free consultation call now. In the competitive world of eCommerce, standing out on Ajio is key.</p>
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <a href="<?php echo BASE_URL; ?>/contact" class="consult-badge"><i class="fas fa-phone-alt"></i> Free consultation</a>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#ajioModal" class="text-decoration-none small fw-semibold" style="color:#f71735;">Read more <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
            </div>

            <!-- Amazon Listing card -->
            <div class="col-lg-6 animate-on-scroll slide-in-right">
                <div class="service-card">
                    <div class="service-title-row">
                        <div class="service-icon"><i class="fab fa-amazon fa-lg"></i></div>
                        <div class="title-content">
                            <h2 class="service-title">Amazon Listing Services</h2>
                        </div>
                    </div>
                    <p class="excerpt"><span class="fw-semibold">Maximize Your Amazon Potential with Expert Amazon Listing Services.</span> Free consultation call now. In the ever‑evolving world of e‑commerce, having a strong presence on Amazon is essential.</p>
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <a href="<?php echo BASE_URL; ?>/contact" class="consult-badge"><i class="fas fa-phone-alt"></i> Free consultation</a>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#amazonModal" class="text-decoration-none small fw-semibold" style="color:#f71735;">Read more <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
            </div>
        </div>

        
        
    </section>

    <!-- Modals for More Services -->
    <!-- Flipkart Modal -->
    <div class="modal fade" id="flipkartModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <div class="d-flex align-items-center">
                        <div class="service-icon me-3"><i class="fas fa-shopping-bag"></i></div>
                        <h3 class="modal-title fw-bold">Flipkart Listing Services</h3>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <img src="https://cdn-icons-png.flaticon.com/512/5968/5968523.png" alt="Flipkart" style="width:80px;height:80px;object-fit:contain;">
                    </div>
                    <h4 class="fw-bold mb-3">Boost Your Flipkart Business with Expert Listing Services</h4>
                    <p class="text-secondary mb-4">At <?php echo getSetting('site_name'); ?>, we specialize in helping sellers succeed on Flipkart, India's leading e-commerce platform. Our comprehensive Flipkart listing services ensure your products get the visibility they deserve.</p>
                    
                    <h5 class="fw-bold mb-2">Our Flipkart Services Include:</h5>
                    <ul class="list-unstyled mb-4">
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Product listing optimization</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Keyword research and SEO</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Product image enhancement</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Catalog management</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>PPC advertising campaigns</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Performance analytics</li>
                    </ul>
                    
                    <h5 class="fw-bold mb-2">Why Choose Flipkart?</h5>
                    <p class="text-secondary mb-4">Flipkart is one of India's largest e-commerce platforms with millions of active buyers. Having a well-optimized Flipkart presence is crucial for reaching the massive Indian market.</p>
                    
                    <div class="bg-light p-4 rounded-4 mb-4">
                        <h5 class="fw-bold mb-3">Get Started Today</h5>
                        <p class="mb-3">Ready to boost your Flipkart sales? Our experts are here to help!</p>
                        <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-consult">Free Consultation</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Myntra Modal -->
    <div class="modal fade" id="myntraModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <div class="d-flex align-items-center">
                        <div class="service-icon me-3"><i class="fas fa-tshirt"></i></div>
                        <h3 class="modal-title fw-bold">Myntra Listing Services</h3>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <img src="https://cdn-icons-png.flaticon.com/512/732/732221.png" alt="Myntra" style="width:80px;height:80px;object-fit:contain;">
                    </div>
                    <h4 class="fw-bold mb-3">Elevate Your Fashion Business on Myntra</h4>
                    <p class="text-secondary mb-4"><?php echo getSetting('site_name'); ?> offers expert Myntra listing services to help fashion and lifestyle brands thrive on India's leading fashion e-commerce platform.</p>
                    
                    <h5 class="fw-bold mb-2">Our Myntra Services Include:</h5>
                    <ul class="list-unstyled mb-4">
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Fashion catalog management</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Product photography guidance</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Size and variant optimization</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Brand store setup</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Trend analysis</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Inventory management</li>
                    </ul>
                    
                    <h5 class="fw-bold mb-2">Why Choose Myntra?</h5>
                    <p class="text-secondary mb-4">Myntra is India's largest fashion destination, attracting millions of fashion-conscious shoppers. Stand out with professional listing services!</p>
                    
                    <div class="bg-light p-4 rounded-4 mb-4">
                        <h5 class="fw-bold mb-3">Get Started Today</h5>
                        <p class="mb-3">Ready to conquer the fashion market on Myntra?</p>
                        <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-consult">Free Consultation</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ajio Modal -->
    <div class="modal fade" id="ajioModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <div class="d-flex align-items-center">
                        <div class="service-icon me-3"><i class="fas fa-shoe-prints"></i></div>
                        <h3 class="modal-title fw-bold">Ajio Listing Services</h3>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <img src="https://cdn-icons-png.flaticon.com/512/5968/5968523.png" alt="Ajio" style="width:80px;height:80px;object-fit:contain;">
                    </div>
                    <h4 class="fw-bold mb-3">Grow Your Business on AJIO</h4>
                    <p class="text-secondary mb-4"><?php echo getSetting('site_name'); ?> provides comprehensive AJIO listing services to help brands reach the growing customer base on this premium Indian e-commerce platform.</p>
                    
                    <h5 class="fw-bold mb-2">Our AJIO Services Include:</h5>
                    <ul class="list-unstyled mb-4">
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Product listing optimization</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Premium catalog setup</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Brand storytelling</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Pricing strategy</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Promotional management</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Sales reporting</li>
                    </ul>
                    
                    <h5 class="fw-bold mb-2">Why Choose AJIO?</h5>
                    <p class="text-secondary mb-4">AJIO combines fashion and lifestyle products with a curated shopping experience. It's perfect for brands targeting quality-conscious Indian shoppers.</p>
                    
                    <div class="bg-light p-4 rounded-4 mb-4">
                        <h5 class="fw-bold mb-3">Get Started Today</h5>
                        <p class="mb-3">Let us help you succeed on AJIO!</p>
                        <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-consult">Free Consultation</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Amazon Modal -->
    <div class="modal fade" id="amazonModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <div class="d-flex align-items-center">
                        <div class="service-icon me-3"><i class="fab fa-amazon"></i></div>
                        <h3 class="modal-title fw-bold">Amazon Listing Services</h3>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <img src="https://cdn-icons-png.flaticon.com/512/732/732221.png" alt="Amazon" style="width:80px;height:80px;object-fit:contain;">
                    </div>
                    <h4 class="fw-bold mb-3">Maximize Your Amazon Presence</h4>
                    <p class="text-secondary mb-4">Our expert Amazon listing services help you reach millions of customers on the world's largest online marketplace. From product optimization to advertising, we handle it all.</p>
                    
                    <h5 class="fw-bold mb-2">Our Amazon Services Include:</h5>
                    <ul class="list-unstyled mb-4">
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Product listing creation & optimization</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Enhanced brand content</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Amazon PPC management</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Inventory management</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Review management</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2" style="color:#f71735;"></i>Account health monitoring</li>
                    </ul>
                    
                    <h5 class="fw-bold mb-2">Why Choose Amazon?</h5>
                    <p class="text-secondary mb-4">Amazon is the go-to marketplace for millions of shoppers worldwide. Having a professional presence can dramatically increase your sales and brand visibility.</p>
                    
                    <div class="bg-light p-4 rounded-4 mb-4">
                        <h5 class="fw-bold mb-3">Get Started Today</h5>
                        <p class="mb-3">Take your Amazon business to the next level!</p>
                        <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-consult">Free Consultation</a>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!-- Service Single Hero -->
    <!-- <section class="home-hero position-relative overflow-hidden" id="service-<?php echo $service['slug']; ?>" style="background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%); padding: clamp(70px, 8vh, 100px) 0 clamp(40px, 6vh, 60px) 0;">
       
        
        <div class="container position-relative " style="z-index:1;">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <div class="d-flex align-items-center justify-content-center mb-4">
                        <span style="display:inline-block;width:36px;height:6px;background:linear-gradient(90deg,#f71735 0,#d6142f 100%);border-radius:3px;margin-right:12px;"></span>
                        <span class="text-uppercase fw-semibold" style="color:#f71735;letter-spacing:2px;opacity:0.85;font-size:0.85rem;"><?php echo htmlspecialchars($service['category']); ?></span>
                    </div>
                    <h2 class="fw-bold mb-3" ><?php echo !empty($service['hero_title']) ? htmlspecialchars($service['hero_title']) : htmlspecialchars($h1_tag); ?></h2>
                    <p class="lead mb-4" ><?php echo !empty($service['hero_subtitle']) ? htmlspecialchars($service['hero_subtitle']) : htmlspecialchars($h2_tag); ?></p>
                    <div class="d-flex flex-wrap gap-3 justify-content-center">
                        <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-primary btn-md px-4" style="background:#f71735;border-color:#f71735;font-weight:600;">
                            <i class="fas fa-rocket me-2"></i>Get Started Now
                        </a>
                        <a href="<?php echo BASE_URL; ?>/services" class="btn btn-outline-danger btn-md px-4" style="font-weight:600;">
                            <i class="fas fa-arrow-left me-2"></i>View All Services
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section> -->

    <!-- Grid Container -->
    <?php 
    // First try to get service-specific items
    $display_items = $grid_items;
    
    // If no service-specific items, use default items from database
    if (empty($display_items)) {
        $default_items = getDefaultGridItems(true); // Get active default items
        if (!empty($default_items)) {
            $display_items = array_map(function($item) {
                $item['image_source'] = 'grid-items';
                return $item;
            }, $default_items);
        }
    } else {
        // Mark database items as grid-items source
        $display_items = array_map(function($item) {
            $item['image_source'] = 'grid-items';
            return $item;
        }, $display_items);
    }
    ?>

    <!-- Service Details -->
    <section class="section-padding" style="background:#fff;">
        <div class="container px-4">
            <div class="row">
                <div class="col-lg-10">
                    <div class="service-content">
                        <?php if (!empty($service['full_description'])): ?>
                            <?php echo htmlspecialchars_decode($service['full_description']); ?>
                        <?php else: ?>
                            <h3 style="font-size:1.5rem;font-weight:700;color:#1a1a2e;margin-bottom:15px;position:relative;padding-bottom:15px;">About Our <?php echo htmlspecialchars($service['title']); ?> Service</h3>
                            <p style="color:#666;line-height:1.7;font-size:1rem;"><?php echo htmlspecialchars($service['description']); ?></p>
                            
                            <h4 style="font-size:1.25rem;font-weight:700;color:#1a1a2e;margin:30px 0 20px;position:relative;padding-bottom:10px;">What We Offer</h4>
                            <ul class="service-features" style="list-style:none;padding:0;margin:0;">
                                <li style="padding:12px 0;border-bottom:1px solid #eee;display:flex;align-items:center;gap:12px;"><i class="fas fa-check-circle" style="color:#f71735;font-size:1.1rem;"></i>Complete account setup and optimization</li>
                                <li style="padding:12px 0;border-bottom:1px solid #eee;display:flex;align-items:center;gap:12px;"><i class="fas fa-check-circle" style="color:#f71735;font-size:1.1rem;"></i>Regular performance monitoring and reporting</li>
                                <li style="padding:12px 0;border-bottom:1px solid #eee;display:flex;align-items:center;gap:12px;"><i class="fas fa-check-circle" style="color:#f71735;font-size:1.1rem;"></i>Strategic growth planning</li>
                                <li style="padding:12px 0;border-bottom:1px solid #eee;display:flex;align-items:center;gap:12px;"><i class="fas fa-check-circle" style="color:#f71735;font-size:1.1rem;"></i>24/7 account management</li>
                                <li style="padding:12px 0;border-bottom:1px solid #eee;display:flex;align-items:center;gap:12px;"><i class="fas fa-check-circle" style="color:#f71735;font-size:1.1rem;"></i>Competitor analysis and market research</li>
                                <li style="padding:12px 0;border-bottom:1px solid #eee;display:flex;align-items:center;gap:12px;"><i class="fas fa-check-circle" style="color:#f71735;font-size:1.1rem;"></i>Advertising campaign management</li>
                            </ul>
                            
                            <h4 style="font-size:1.25rem;font-weight:700;color:#1a1a2e;margin:30px 0 20px;position:relative;padding-bottom:10px;">Why Choose Us</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="feature-card-sm" style="padding:15px;background:#f8f9fa;border-radius:10px;margin-bottom:15px;display:flex;align-items:center;gap:12px;">
                                        <i class="fas fa-check-circle" style="color:#f71735;font-size:1.2rem;"></i>
                                        <span style="font-weight:500;">Expert <?php echo htmlspecialchars($service['category']); ?> specialists</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="feature-card-sm" style="padding:15px;background:#f8f9fa;border-radius:10px;margin-bottom:15px;display:flex;align-items:center;gap:12px;">
                                        <i class="fas fa-check-circle" style="color:#f71735;font-size:1.2rem;"></i>
                                        <span style="font-weight:500;">Proven track record</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="feature-card-sm" style="padding:15px;background:#f8f9fa;border-radius:10px;margin-bottom:15px;display:flex;align-items:center;gap:12px;">
                                        <i class="fas fa-check-circle" style="color:#f71735;font-size:1.2rem;"></i>
                                        <span style="font-weight:500;">Transparent reporting</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="feature-card-sm" style="padding:15px;background:#f8f9fa;border-radius:10px;margin-bottom:15px;display:flex;align-items:center;gap:12px;">
                                        <i class="fas fa-check-circle" style="color:#f71735;font-size:1.2rem;"></i>
                                        <span style="font-weight:500;">Dedicated account manager</span>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    


                    <?php if (!empty($service_faqs)): ?>
                    <!-- Service-Specific FAQs -->
                    <section class="mt-5 animate-on-scroll slide-in-left">
                        <h3 style="font-size:1.5rem;font-weight:700;color:#1a1a2e;margin-bottom:20px;">Frequently Asked Questions</h3>
                        <div class="accordion" id="serviceFaq">
                            <?php foreach ($service_faqs as $index => $faq): ?>
                            <div class="accordion-item" style="border:none;margin-bottom:10px;border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.06);">
                                <h2 class="accordion-header">
                                    <button class="accordion-button <?php echo $index > 0 ? 'collapsed' : ''; ?>" style="background:#fff;border:none;padding:18px 20px;font-weight:600;color:#1a1a2e;font-size:1.2rem;" 
                                            type="button" data-bs-toggle="collapse" 
                                            data-bs-target="#faq<?php echo $index; ?>">
                                        <?php echo htmlspecialchars($faq['question']); ?>
                                    </button>
                                </h2>
                                <div id="faq<?php echo $index; ?>" 
                                     class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" 
                                     data-bs-parent="#serviceFaq">
                                    <div class="accordion-body" style="padding:20px;color:#666;line-height:1.7;font-size:0.9rem;">
                                        <?php echo htmlspecialchars_decode($faq['answer']); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <?php endif; ?>

                    <?php if (!empty($service_testimonials)): ?>
                    <!-- Case Studies/Testimonials -->
                    <section class="section-padding">
                        <div class="text-center mb-5 animate-on-scroll slide-in-left">
                            <h2>Case Studies & Testimonials</h2>
                            <p>See how our clients have succeeded with this service.</p>
                        </div>
                        <div class="row">
                            <?php foreach (array_slice($service_testimonials, 0, 2) as $index => $testimonial): ?>
                            <div class="col-lg-6 <?php echo $index % 2 == 0 ? 'animate-on-scroll slide-in-left' : 'animate-on-scroll slide-in-right'; ?>">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <p class="card-text" style="font-size:0.9rem;">"<?php echo htmlspecialchars($testimonial['content']); ?>"</p>
                                    </div>
                                    <div class="card-footer">
                                        <small class="text-muted">- <?php echo htmlspecialchars($testimonial['client_name'] ?? ''); ?>, <?php echo htmlspecialchars($testimonial['company'] ?? ''); ?></small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <?php endif; ?>

                   
                </div>
                 
                
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="section-padding" style="background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%); color: white; padding: 70px 0;">
        <div class="container px-4">
            <div class="row align-items-center">
                <div class="col-lg-8 animate-on-scroll slide-in-left">
                    <div class="d-flex align-items-center mb-3">
                        <span style="display:inline-block;width:40px;height:4px;background:#f71735;border-radius:2px;margin-right:15px;"></span>
                        <span class="text-uppercase fw-semibold" style="color:#f71735;letter-spacing:1.5px;font-size:0.85rem;">Transform Your Business</span>
                    </div>
                    <h2 class="mb-3" >Ready to Transform Your E-commerce Business?</h2>
                    <p class="mb-0" >Get started with our professional <?php echo htmlspecialchars($service['title']); ?> services today.</p>
                </div>
                <div class="col-lg-4 text-lg-end mt-4 mt-lg-0 animate-on-scroll slide-in-right">
                    <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-light btn-lg px-4" style="font-weight:600;border-radius:50px;">
                        <i class="fas fa-rocket me-2"></i> Start Now
                    </a>
                </div>
            </div>
        </div>
    </section>



  </div>

 
</section>




    <!-- Scroll Animation JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Create Intersection Observer for scroll animations
            const observerOptions = {
                root: null,
                rootMargin: '0px',
                threshold: 0.15 // Trigger when 15% of element is visible
            };

            const observer = new IntersectionObserver(function(entries, observer) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        // Add is-visible class to trigger animation
                        entry.target.classList.add('is-visible');
                        // Stop observing once animation is triggered
                        observer.unobserve(entry.target);
                    }
                });
            }, observerOptions);

            // Select all elements with animate-on-scroll class
            const animatedElements = document.querySelectorAll('.animate-on-scroll');
            animatedElements.forEach(function(el) {
                observer.observe(el);
            });
        });
    </script>
<?php endif; endif; ?>
