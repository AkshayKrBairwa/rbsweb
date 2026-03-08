<?php
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../modules/services.php';
require_once __DIR__ . '/../modules/testimonials.php';
require_once __DIR__ . '/../modules/team.php';
require_once __DIR__ . '/../modules/logos.php';
require_once __DIR__ . '/../modules/faqs.php';

$services = getAllServices();
$testimonials = getAllTestimonials();
$team = getAllTeamMembers();
$client_logos = getLogosForFrontend();
$faqs = getAllFAQs();
?>
<!-- Hero Section -->
<section class="home-hero position-relative overflow-hidden " id="home" style="background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%); padding: 80px 0 60px 0;">
    <!-- Decorative SVG background shapes -->
    <svg width="400" height="400" viewBox="0 0 400 400" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;top:-80px;left:-80px;z-index:0;opacity:0.12;">
        <circle cx="200" cy="200" r="200" fill="#007bff"/>
    </svg>
    <svg width="300" height="300" viewBox="0 0 300 300" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;bottom:-100px;right:-100px;z-index:0;opacity:0.10;">
        <circle cx="150" cy="150" r="150" fill="#00c6ff"/>
    </svg>
    <div class="container position-relative  mt-2" style="z-index:1;">
        <div class="row align-items-center justify-content-center gx-4 gy-5">
            <div class="col-12 col-lg-6 mb-5 mb-lg-0 d-flex flex-column justify-content-center px-4 px-lg-5">
                <div class="d-flex align-items-center mb-3">
                    <span style="display:inline-block;width:36px;height:6px;background:linear-gradient(90deg,#007bff 0,#00c6ff 100%);border-radius:3px;margin-right:12px;"></span>
                    <span class="text-uppercase fw-semibold text-primary small" style="letter-spacing:2px;opacity:0.85;">E-commerce Experts</span>
                </div>
                <h1 class="fw-bold mb-4" style="font-size:2rem;">Professional Ecommerce Management Services in Jaipur for Your Business</h1>
                <p class="lead mb-4">Looking for <strong>reliable e-commerce management services in Jaipur</strong> to grow your online business? <strong>Rajoriya Business Solutions</strong> helps sellers manage and scale their Amazon, Flipkart, and other marketplace accounts with professional strategies and data-driven execution.</p>
                <p class="lead mb-4">Grow faster with Rajoriya Business Solutions. We offer complete seller account management for Myntra, Amazon, Flipkart, Shopify, and Blinkit—turning clicks into customers and scaling your e-commerce success.</p>
                <p>We provide complete ecommerce account management including product listing optimization, inventory management, order processing, PPC advertising, and performance monitoring</p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-primary btn-md px-4 shadow-sm">Book Now <span><i class="fas fa-arrow"></i></span></a>
                    <a href="<?php echo BASE_URL; ?>/services" class="btn btn-outline-primary btn-md px-4">Our Services</a>
                </div>
            </div>
            <div class="col-12 col-lg-6 d-flex justify-content-center align-items-center px-4 px-lg-5">
                <!-- Hero Swiper -->
                <?php
                require_once __DIR__ . '/../modules/slider-images.php';
                $sliderImages = getAllSliderImages();
                ?>
                <div class="hero-swiper swiper w-100 crazy-float" style="max-width:440px;max-height:340px;">
                    <div class="swiper-wrapper">
                        <?php if (!empty($sliderImages)): ?>
                            <?php $first = true; ?>
                            <?php foreach ($sliderImages as $img): ?>
                                <div class="swiper-slide">
                                    <img class="crazy-img" src="<?php echo htmlspecialchars($img['url']); ?>" alt="Slider Image" <?php echo $first ? 'fetchpriority="high" loading="eager"' : ''; ?> style="max-height:320px;width:100%;object-fit:cover;border-radius:20px;box-shadow:0 4px 24px rgba(0,0,0,0.10);margin-bottom:8px;">
                                </div>
                            <?php $first = false; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="swiper-slide">
                                <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="E-commerce Management" style="max-height:320px;width:100%;object-fit:cover;border-radius:20px;box-shadow:0 4px 24px rgba(0,0,0,0.10);margin-bottom:8px;">
                            </div>
                            <div class="swiper-slide">
                                <img src="https://images.unsplash.com/photo-1563013544-824ae1b704d3?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="E-commerce Analytics" style="max-height:320px;width:100%;object-fit:cover;border-radius:20px;box-shadow:0 4px 24px rgba(0,0,0,0.10);margin-bottom:8px;">
                            </div>
                            <div class="swiper-slide">
                                <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Online Shopping" style="max-height:320px;width:100%;object-fit:cover;border-radius:20px;box-shadow:0 4px 24px rgba(0,0,0,0.10);margin-bottom:8px;">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="section-padding section-about-pro py-5" id="about">
    <div class="container">
        <div class="row align-items-center justify-content-center g-5">
            <!-- Image Column -->
            <div class="col-lg-5 col-md-6 d-flex justify-content-center align-items-center order-1 order-lg-1 mb-4 mb-lg-0">
                <div class="about-img-wrapper-pro-pro d-flex flex-column align-items-center p-4">
                    <div class="about-img-border  mb-2">
                        <img src="https://images.unsplash.com/photo-1460925895917-afdab827c52f?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80"
                             alt="E-commerce Growth"
                             class="img-fluid about-img-pro-pro"
                             style="width:340px;height:340px;object-fit:cover;">
                    </div>
                    <span class="about-badge-pro-pro shadow mt-2">
                        <i class="fas fa-award me-1"></i> 10+ Years of Excellence
                    </span>
                </div>
            </div>
            <!-- Text Column -->
            <div class="col-lg-7 col-md-6 order-2 order-lg-2">
                <div class="px-4">
                <h1 class="fw-bold mb-4" style="font-size:2rem;">
                   <span style="color: red;"> Empowering </span> Your E-Commerce Growth 
                </h1>
                <p class="lead mb-4">
                    <strong>Rajoriya Business Solution Pvt. Ltd.</strong> accelerates your digital growth with strategic, data-driven e-commerce solutions. Our team delivers measurable results and sustainable success for brands of every size.
                </p>
                <ul class="list-unstyled mb-4 ps-1">
                    <li class="mb-1 d-flex align-items-start">
                        <span class="me-3 text-primary fs-4"><i class="fas fa-user-tie"></i></span>
                        <span class="lead">Industry-certified account managers</span>
                    </li>
                    <li class="mb-1 d-flex align-items-start">
                        <span class="me-3 text-primary fs-4"><i class="fas fa-layer-group"></i></span>
                        <span class="lead">Multi-platform expertise (Amazon, Flipkart, Meesho, etc.)</span>
                    </li>
                    <li class="mb-1 d-flex align-items-start">
                        <span class="me-3 text-primary fs-4"><i class="fas fa-bullhorn"></i></span>
                        <span class="lead">End-to-end: listing, ads, inventory, analytics</span>
                    </li>
                    <li class="mb-1 d-flex align-items-start">
                        <span class="me-3 text-primary fs-4"><i class="fas fa-chart-line"></i></span>
                        <span class="lead">Proven sales growth & brand building</span>
                    </li>
                    <li class="mb-1 d-flex align-items-start">
                        <span class="me-3 text-primary fs-4"><i class="fas fa-handshake"></i></span>
                        <span class="lead">Transparent, reliable partnership</span>
                    </li>
                </ul>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-primary px-4 py-2 rounded-pill shadow-sm">Get Started</a>
                    <a href="<?php echo BASE_URL; ?>/about" class="btn btn-outline-primary px-4 py-2 rounded-pill">Learn More</a>
                </div>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- ...existing code... -->
<!-- Services Section -->
<?php if (!empty($services)): ?>
<section class="section-padding services-section" id="services">
    <div class="container px-4">
        <div class="section-title ">
            <h2>Scalable E-Commerce Solutions Across All Platforms</h2>
            <p class="lead">Maximize your reach and revenue with our comprehensive solutions for every platform</p>
        </div>
        
        <div class="row g-4">
            <?php foreach ($services as $service): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <?php if ($service['icon_type'] === 'image' && !empty($service['icon_image'])): ?>
                                <img src="<?php echo UPLOAD_URL . 'services/' . $service['icon_image']; ?>" 
                                     alt="<?php echo htmlspecialchars($service['title']); ?>"
                                     style="width:50px;height:50px;object-fit:contain;">
                            <?php else: ?>
                                <i class="<?php echo htmlspecialchars($service['icon'] ?? 'fas fa-star'); ?>"></i>
                            <?php endif; ?>
                        </div>
                        <h4><?php echo htmlspecialchars($service['title']); ?></h4>
                        <p><?php echo htmlspecialchars($service['description']); ?></p>
                        <a href="<?php echo BASE_URL; ?>/services/<?php echo $service['slug']; ?>" class="service-link">
                            Learn More <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Product Listing Services -->
<section class="section-padding product-listing-section">
    <div class="container px-4">
        <div class="section-title">
            <h2  >Increase Sales with Professionally Crafted Product Listings</h2>
            <p class="lead">Boost your store visibility and sales with Rajoriya's professional e-commerce product listing services</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-heading"></i>
                    </div>
                    <h4>SEO-Optimized Product Titles</h4>
                    <p>Craft titles that rank higher and attract more clicks from potential customers.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-key"></i>
                    </div>
                    <h4>Keyword-rich Descriptions</h4>
                    <p>Create compelling descriptions with the right keywords to improve search visibility.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-images"></i>
                    </div>
                    <h4>Image Enhancement & Infographics</h4>
                    <p>High-quality images and infographics that showcase your products effectively.</p>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- Why Choose Us -->
<section class="section-padding">
    <div class="container px-4">
        <div class="section-title" >
            <h2 >Why Choose Rajoriya?</h2>
            <p class="lead">We deliver results-driven e-commerce solutions that help your business grow</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="feature-card" style="border:1px dashed red">
                    <div class="feature-icon">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h4>Specialization in E-commerce</h4>
                    <p>Deep expertise across all major e-commerce platforms.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card" style="border:1px dashed red">
                    <div class="feature-icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <h4>Custom Solutions</h4>
                    <p>Tailored strategies to meet your specific business needs.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card hover:border-blue-500" style="border:1px dashed red">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h4>Proven Track Record</h4>
                    <p>Consistent results in increasing sales for our clients.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card" style="border:1px dashed red">
                    <div class="feature-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h4>Affordable & Reliable</h4>
                    <p>High-quality services at competitive prices with reliable support.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<?php if (!empty($testimonials)): ?>
<section class="section-padding testimonials-section">
    <div class="container px-4">
        <div class="section-title">
            <h2>What Our Clients Say</h2>
            <p class="lead">Don't just take our word for it - hear from our satisfied clients</p>
        </div>
        
        <div class="testimonial-swiper swiper">
            <div class="swiper-wrapper">
                <?php foreach ($testimonials as $testimonial): ?>
                    <div class="swiper-slide">
                        <div class="testimonial-card w-100 p-0 rounded bg-white d-flex flex-column justify-content-between border-0 shadow-sm position-relative overflow-hidden" style="transition:box-shadow .2s;">
                            <div class="d-flex flex-column align-items-center pt-4 pb-2 px-4">
                                <div class="client-avatar mb-2 shadow-sm" 
                                     style="background-color: <?php echo $testimonial['avatar_type'] === 'image' && !empty($testimonial['avatar_image']) ? 'transparent' : ($testimonial['avatar_color'] ?? '#f71735'); ?>; 
                                            width:64px;height:64px;border-radius:50%;
                                            display:flex;align-items:center;justify-content:center;
                                            overflow:hidden;">
                                    <?php if ($testimonial['avatar_type'] === 'image' && !empty($testimonial['avatar_image'])): ?>
                                        <?php
                                        $avatar_filename = $testimonial['avatar_image'];
                                        $testimonials_path = UPLOAD_PATH . 'testimonials/' . $avatar_filename;
                                        if (file_exists($testimonials_path)) {
                                            echo '<img src="' . UPLOAD_URL . 'testimonials/' . htmlspecialchars($avatar_filename) . '" alt="' . htmlspecialchars($testimonial['client_name']) . '" style="width:100%;height:100%;object-fit:cover;">';
                                        } else {
                                            $root_path = UPLOAD_PATH . $avatar_filename;
                                            if (file_exists($root_path)) {
                                                echo '<img src="' . UPLOAD_URL . htmlspecialchars($avatar_filename) . '" alt="' . htmlspecialchars($testimonial['client_name']) . '" style="width:100%;height:100%;object-fit:cover;">';
                                            }
                                        }
                                        ?>
                                    <?php else: ?>
                                        <span style="font-size:1.5rem;font-weight:700;color:#fff;"><?php echo htmlspecialchars($testimonial['client_initials']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <h5 class="mb-1 fw-bold text-center" style="font-size:1.1rem;"><?php echo htmlspecialchars($testimonial['client_name']); ?></h5>
                                <div class="rating mb-2 text-center">
                                    <?php for ($i = 0; $i < 5; $i++): ?>
                                        <i class="fas fa-star <?php echo ($i < $testimonial['rating']) ? 'filled' : ''; ?>" style="color:#ffa500;"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div class="testimonial-body px-4 pb-3 pt-2 flex-grow-1 d-flex align-items-center justify-content-center">
                                <p class="mb-0 text-muted small" style="line-height:1.7;font-size:1rem;">"<?php echo htmlspecialchars($testimonial['content']); ?>"</p>
                            </div>
                            <div class="bg-light px-4 py-2 w-100 border-top d-flex justify-content-center align-items-center" style="font-size:0.95rem;">
                                <span class="text-secondary"><i class="fas fa-quote-left me-1"></i> Verified Client</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="swiper-pagination"></div>
            <div class="testimonial-swiper-button-next swiper-button-next">
                <i class="fas fa-chevron-right"></i>
            </div>
            <div class="testimonial-swiper-button-prev swiper-button-prev">
                <i class="fas fa-chevron-left"></i>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- Team Section -->
<?php if (!empty($team)): ?>
<section class="section-padding" id="team">
    <div class="container px-4">
        <div class="section-title">
            <h2 >Meet Our Team</h2>
            <p class="lead">The dedicated professionals behind your success</p>
        </div>
        
        <div class="row g-4">
            <?php foreach ($team as $member): ?>
                <div class="col-12 col-sm-6 col-lg-3 d-flex align-items-stretch">
                    <div class="team-card pro-card w-100 text-center p-0 rounded bg-white d-flex flex-column justify-content-between border-0 shadow-lg position-relative overflow-hidden" style="transition:box-shadow .2s;">
                        <div class="pro-card-header position-relative" style="background:linear-gradient(
171deg, #000000 0, #ce0000 100%);height:120px;"> 
                            <div class="avatar-wrapper position-absolute top-100 start-50 translate-middle" style="width:100px;height:100px;">
                                <?php
                                if (!empty($member['image'])) {
                                    if (filter_var($member['image'], FILTER_VALIDATE_URL)) {
                                        echo '<img src="' . htmlspecialchars($member['image']) . '" alt="' . htmlspecialchars($member['name']) . '" class="rounded-circle img-fluid border border-3 border-white shadow" style="width:100px;height:100px;object-fit:cover;">';
                                    } else {
                                        $teamPath = UPLOAD_PATH . 'team/' . ltrim($member['image'], '/');
                                        $mainPath = UPLOAD_PATH . ltrim($member['image'], '/');
                                        if (file_exists($teamPath)) {
                                            echo '<img src="' . UPLOAD_URL . 'team/' . htmlspecialchars(ltrim($member['image'], '/')) . '" alt="' . htmlspecialchars($member['name']) . '" class="rounded-circle img-fluid border border-3 border-white shadow" style="width:100px;height:100px;object-fit:cover;">';
                                        } elseif (file_exists($mainPath)) {
                                            echo '<img src="' . UPLOAD_URL . htmlspecialchars(ltrim($member['image'], '/')) . '" alt="' . htmlspecialchars($member['name']) . '" class="rounded-circle img-fluid border border-3 border-white shadow" style="width:100px;height:100px;object-fit:cover;">';
                                        } else {
                                            $initials = '';
                                            $nameParts = explode(' ', $member['name']);
                                            foreach ($nameParts as $part) {
                                                $initials .= strtoupper(mb_substr($part, 0, 1));
                                            }
                                            echo '<div class="rounded-circle d-flex align-items-center justify-content-center bg-white border border-3 border-white shadow" style="width:100px;height:100px;font-size:2.5rem;font-weight:600;color:#007bff;">' . htmlspecialchars($initials) . '</div>';
                                        }
                                    }
                                } else {
                                    $initials = '';
                                    $nameParts = explode(' ', $member['name']);
                                    foreach ($nameParts as $part) {
                                        $initials .= strtoupper(mb_substr($part, 0, 1));
                                    }
                                    echo '<div class="rounded-circle d-flex align-items-center justify-content-center bg-white border border-3 border-white shadow" style="width:100px;height:100px;font-size:2.5rem;font-weight:600;color:#007bff;">' . htmlspecialchars($initials) . '</div>';
                                }
                                ?>
                            </div>
                        </div>
                        <div class="pro-card-body pt-5 pb-4 px-3 d-flex flex-column flex-grow-1 justify-content-end align-items-center">
                            <h5 class="mb-1 mt-2 fw-bold text-dark" style="margin-top:40px;"><?php echo htmlspecialchars($member['name']); ?></h5>
                            <p class="text-primary mb-1 small fw-semibold" style="letter-spacing:0.5px;"><?php echo htmlspecialchars($member['position']); ?></p>
                            <p class="mb-2 text-muted small" style="min-height:48px;line-height:1.5;"><?php echo htmlspecialchars(substr($member['bio'], 0, 100)) . '...'; ?></p>
                            
                            <?php if (!empty($member['social_links'])): ?>
                                <?php
                                // Decode HTML entities first (from database storage)
                                $decoded_links = html_entity_decode($member['social_links'], ENT_QUOTES, 'UTF-8');
                                $social_links = json_decode($decoded_links, true);
                                if (!empty($social_links) && is_array($social_links)):
                                ?>
                                    <div class="team-social-links mb-2">
                                        <?php if (!empty($social_links['facebook'])): ?>
                                            <a href="<?php echo htmlspecialchars($social_links['facebook']); ?>" target="_blank" class="team-social-link"><i class="fab fa-facebook-f"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($social_links['twitter'])): ?>
                                            <a href="<?php echo htmlspecialchars($social_links['twitter']); ?>" target="_blank" class="team-social-link"><i class="fab fa-twitter"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($social_links['instagram'])): ?>
                                            <a href="<?php echo htmlspecialchars($social_links['instagram']); ?>" target="_blank" class="team-social-link"><i class="fab fa-instagram"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($social_links['linkedin'])): ?>
                                            <a href="<?php echo htmlspecialchars($social_links['linkedin']); ?>" target="_blank" class="team-social-link"><i class="fab fa-linkedin-in"></i></a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php if (!empty($member['email'])): ?>
                                <a href="mailto:<?php echo htmlspecialchars($member['email']); ?>" class="btn btn-sm btn-primary mt-auto px-3">Contact</a>
                            <?php endif; ?>
                        </div>
                        <div class="pro-card-footer bg-light px-3 py-2 w-100 border-top d-flex justify-content-center align-items-center" style="font-size:0.95rem;">
                            <span class="text-secondary"><i class="fas fa-briefcase me-1"></i> <?php echo htmlspecialchars($member['position']); ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>




<?php if (!empty($client_logos)): ?>
<!-- Client Logos Section -->
<section class="section-padding py-4" style="background:#f8fafc;">
    <div class="container px-4">
        <div class="text-center mb-4">
            <h5 class="text-muted text-uppercase" style="letter-spacing:2px;font-size:0.9rem;">Trusted By</h5>
        </div>
        
        <!-- Logo Swiper -->
        <div class="logo-swiper swiper">
            <div class="swiper-wrapper align-items-center">
                <?php foreach ($client_logos as $logo): ?>
                    <div class="swiper-slide text-center">
                        <?php if (!empty($logo['website_url'])): ?>
                            <a href="<?php echo htmlspecialchars($logo['website_url']); ?>" target="_blank" rel="noopener noreferrer">
                                <img src="<?php echo UPLOAD_URL; ?>clientLogos/<?php echo htmlspecialchars($logo['filename']); ?>" 
                                     alt="<?php echo htmlspecialchars($logo['alt_text'] ?? 'Client Logo'); ?>"
                                     class="img-fluid" 
                                     style="max-height:60px;max-width:140px;opacity:0.7;transition:opacity 0.3s;filter:grayscale(100%);"
                                     onmouseover="this.style.opacity='1';this.style.filter='grayscale(0%)'"
                                     onmouseout="this.style.opacity='0.7';this.style.filter='grayscale(100%)'">
                            </a>
                        <?php else: ?>
                            <img src="<?php echo UPLOAD_URL; ?>clientLogos/<?php echo htmlspecialchars($logo['filename']); ?>" 
                                 alt="<?php echo htmlspecialchars($logo['alt_text'] ?? 'Client Logo'); ?>"
                                 class="img-fluid" 
                                 style="max-height:60px;max-width:140px;opacity:0.7;filter:grayscale(100%);transition:all 0.3s;"
                                 onmouseover="this.style.opacity='1';this.style.filter='grayscale(0%)'"
                                 onmouseout="this.style.opacity='0.7';this.style.filter='grayscale(100%)'">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- FAQ Section -->
<?php if (!empty($faqs)): ?>
<section class="section-padding faq-section">
    <div class="container px-4">
        <div class="section-title">
            <h2 >Frequently Asked Questions</h2>
            <p class="lead">Find answers to common questions about our services</p>
        </div>
        
        <div class="accordion" id="faqAccordion">
    <?php foreach ($faqs as $index => $faq): ?>
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" 
                        data-bs-toggle="collapse" data-bs-target="#faq<?php echo $faq['id']; ?>"
                        style="font-size:1rem;">
                    <?php echo htmlspecialchars($faq['question']); ?>
                </button>
            </h2>
            <div id="faq<?php echo $faq['id']; ?>" class="accordion-collapse collapse" 
                 data-bs-parent="#faqAccordion">
                <div class="accordion-body" style="font-size:0.8rem;">
                    <?php echo nl2br(htmlspecialchars($faq['answer'])); ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
    </div>
</section>
<?php endif; ?>






