<?php
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../modules/services.php';

$services = getAllServices();
?>
<!-- Services Hero -->
<section class="home-hero position-relative overflow-hidden" id="services" style="background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%); padding: clamp(70px, 8vh, 100px) 0 clamp(40px, 6vh, 60px) 0;">
    <!-- Decorative SVG background shapes -->
    <svg width="400" height="400" viewBox="0 0 400 400" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;top:-80px;left:-80px;z-index:0;opacity:0.12;">
        <circle cx="200" cy="200" r="200" fill="#f71735"/>
    </svg>
    <svg width="300" height="300" viewBox="0 0 300 300" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;bottom:-100px;right:-100px;z-index:0;opacity:0.10;">
        <circle cx="150" cy="150" r="150" fill="#f71735"/>
    </svg>
    <div class="container position-relative  mt-2" style="z-index:1;">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="d-flex align-items-center justify-content-center mb-3">
                    <span style="display:inline-block;width:36px;height:6px;background:linear-gradient(90deg,#f71735 0,#d6142f 100%);border-radius:3px;margin-right:12px;"></span>
                    <span class="text-uppercase fw-semibold" style="color:#f71735;letter-spacing:2px;opacity:0.9;font-size:0.85rem;">Our Services</span>
                </div>
                <h2 class="fw-bold mb-3" >E-Commerce Services</h2>
                <p class="lead mb-4" >
                    Comprehensive e-commerce solutions tailored to your business needs across all major platforms.
                </p>
                <div class="d-flex flex-wrap gap-3 justify-content-center">
                    <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-primary btn-md px-4" style="background:#f71735;border-color:#f71735;font-weight:600;">
                        <i class="fas fa-rocket me-2"></i>Get Started
                    </a>
                    <a href="#services-grid" class="btn btn-outline-light btn-md px-4" style="font-weight:600;">
                        <i class="fas fa-list me-2"></i>View Services
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Services Grid -->
<?php if (!empty($services)): ?>
<section class="section-padding services-section">
    <div class="container">
        <div class="section-title">
            <h2>Platform-Specific Services</h2>
            <p class="lead">Expert management for every major e-commerce platform</p>
        </div>
        <div class="row g-4">
            <?php foreach ($services as $service): ?>
                <div class="col-md-6 col-lg-4 d-flex">
                    <div class="service-card flex-fill h-100">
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
                        <a href="<?php echo BASE_URL; ?>/services/<?php echo $service['slug']; ?>" class="btn btn-primary mt-3">
                            Learn More <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Additional Services -->
<section class="section-padding" style="background:#fff;">
    <div class="container">
        <div class="section-title">
            <h2>Additional Services</h2>
            <p class="lead">Complementary services to boost your e-commerce success</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-4 d-flex">
                <div class="feature-card flex-fill h-100">
                    <div class="feature-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h4>E-commerce SEO</h4>
                    <p>Improve your search rankings and organic visibility across all platforms.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4 d-flex">
                <div class="feature-card flex-fill h-100">
                    <div class="feature-icon">
                        <i class="fas fa-ad"></i>
                    </div>
                    <h4>PPC Campaign Management</h4>
                    <p>Maximize ROI with targeted advertising campaigns on Amazon, Google, and social media.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4 d-flex">
                <div class="feature-card flex-fill h-100">
                    <div class="feature-icon">
                        <i class="fas fa-images"></i>
                    </div>
                    <h4>Content Creation</h4>
                    <p>Professional product photography, video creation, and graphic design services.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4 d-flex">
                <div class="feature-card flex-fill h-100">
                    <div class="feature-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h4>Analytics & Reporting</h4>
                    <p>Detailed performance tracking and actionable insights for data-driven decisions.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4 d-flex">
                <div class="feature-card flex-fill h-100">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h4>Customer Support</h4>
                    <p>24/7 customer service management to handle queries and maintain satisfaction.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4 d-flex">
                <div class="feature-card flex-fill h-100">
                    <div class="feature-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <h4>Inventory Management</h4>
                    <p>Real-time inventory tracking and management across multiple platforms.</p>
                </div>
            </div>
        </div>
    </div>
</section>