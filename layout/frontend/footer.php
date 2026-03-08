
<?php
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../modules/logos.php';
require_once __DIR__ . '/../../modules/services.php';

// Cache menu items to avoid multiple database queries
static $footer_menu_all = null;

if ($footer_menu_all === null) {
    $footer_menu_all = getMenuItems('footer');
}

// Get active services for footer
static $footer_services = null;
if ($footer_services === null) {
    $footer_services = getAllServices(true);
}

// Cache site logo
static $site_logo = null;
if ($site_logo === null) {
    $site_logo = getWebsiteLogoUrl();
}
?>
<!-- Footer -->
<footer class="footer-section custom-footer pt-5 pb-3">
    <div class="container">
        <div class="row gy-5 gx-4 align-items-start">
            <div class="col-lg-4 col-md-6">
                <div class="footer-logo mb-3 text-center">
                    <a href="<?php echo BASE_URL; ?>/" class="d-inline-block" style="background: #ffffff; padding: 10px; border-radius: 8px;">
                        <img src="<?php echo htmlspecialchars($site_logo); ?> " alt="Logo" class="img-fluid" style="height:48px;max-width:180px;width:auto;object-fit:contain;" loading="lazy" width="180" height="48">
                    </a> 
                </div>
                <p class="footer-about mb-3" style="font-size: clamp(0.9rem, 1vw, 0.98rem);"><?php echo getSetting('site_description'); ?></p>
                <div class="social-links mt-3">
                    <a href="<?php echo getSetting('facebook_url'); ?>" class="me-2" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="<?php echo getSetting('twitter_url'); ?>" class="me-2" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="<?php echo getSetting('instagram_url'); ?>" class="me-2" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="<?php echo getSetting('linkedin_url'); ?>" class="me-2" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <a href="<?php echo getSetting('youtube_url'); ?>" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-6">
                <h6 class="footer-title">Services</h6>
                <ul class="footer-list">
                    <?php foreach ($footer_services as $service): ?>
                        <li><a href="<?php echo BASE_URL; ?>/services/<?php echo htmlspecialchars($service['slug']); ?>"><?php echo htmlspecialchars($service['title']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-lg-2 col-md-6">
                <h6 class="footer-title">Quick Links</h6>
                <ul class="footer-list">
                    <?php 
                    // Show only main pages, exclude services
                    $main_pages = ['about', 'portfolio', 'blog', 'careers', 'contact'];
                    
                    foreach ($footer_menu_all as $link) {
                        if (empty($link['children'])) {
                            $url = $link['url'];
                            // Check if it's a main page link
                            $is_main_page = false;
                            foreach ($main_pages as $page) {
                                if (strpos($url, '/' . $page) !== false || strpos($url, $page . '/') !== false) {
                                    $is_main_page = true;
                                    break;
                                }
                            }
                            // Also check for home
                            if (strpos($url, 'home') !== false || $url === '/' || $url === BASE_URL . '/') {
                                $is_main_page = true;
                            }
                            
                            if ($is_main_page) {
                                echo '<li><a href="' . $url . '">' . htmlspecialchars($link['title']) . '</a></li>' . "\n";
                            }
                        }
                    }
                    ?>
                </ul>
            </div>
            <div class="col-lg-4 col-md-6">
                <h6 class="footer-title">Contact Us</h6>
                <ul class="footer-contact" style=" font-size: clamp(0.9rem, 1vw, 0.98rem);">
                    <li>
                        <i class="fas fa-map-marker-alt"></i>
                        <span ><?php echo getSetting('company_address'); ?></span>
                    </li>
                    <li>
                        <i class="fas fa-phone"></i>
                        <a href="tel:<?php echo getSetting('company_phone'); ?>"><?php echo getSetting('company_phone'); ?></a>
                    </li>
                    <li>
                        <i class="fas fa-envelope"></i>
                        <a href="mailto:<?php echo getSetting('company_email'); ?>"><?php echo getSetting('company_email'); ?></a>
                    </li>
                    <li>
                        <i class="fas fa-clock"></i>
                        <span ><?php echo getSetting('company_working_hours'); ?></span>
                    </li>
                </ul>
            </div>
        </div>
        <hr class="footer-divider my-4">
        <div class="row">
            <div class="col-12 text-center">
                <p class="mb-1 small"> <?php echo getSetting('copyright_text'); ?></p>
                <div class="footer-links-inline">
                    <a href="<?php echo BASE_URL; ?>/disclaimer" class="me-3">Disclaimer</a>
                    <a href="<?php echo BASE_URL; ?>/terms" class="me-3">Terms and Conditions</a>
                    <a href="<?php echo BASE_URL; ?>/privacy-policy">Privacy Policy</a>
                </div>
            </div>
        </div>
    </div>
</footer>



<!-- JQuery -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" defer></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js" defer></script>
<!-- AOS Animation JS -->
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
<!-- Swiper JS -->
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js" defer></script>
<!-- Custom Script -->
<script src="<?php echo BASE_URL; ?>/assets/js/app.min.js" defer></script>
    <!-- Custom Footer Script -->
    <?php 
    $footer_script = getSetting('footer_script');
    if (!empty($footer_script)): 
    ?>
    <!-- Custom Footer Script -->
    <?php echo $footer_script; ?>
    <!-- End Custom Footer Script -->
    <?php endif; ?>
    
    <!-- AOS Initialization -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            AOS.init({
                duration: 900,
                once: true,
                mirror: false,
                offset: 200,
                easing: 'ease-out-quad'
            });
        });
    </script>
</body>

</html>