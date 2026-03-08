<?php
require_once __DIR__ . '/../app/helpers.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!-- Contact Hero -->
<section class="home-hero position-relative overflow-hidden" id="contact" style="background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%); padding: 80px 0 60px 0;">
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
                    <span class="text-uppercase fw-semibold" style="color:#f71735;letter-spacing:2px;opacity:0.9;font-size:0.85rem;">Get in Touch</span>
                </div>
                <h2 class="fw-bold mb-3" >Contact Us</h2>
                <p class="lead" >Get in touch with our team for a free consultation and audit of your e-commerce business.</p>
            </div>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section class="section-padding" style="background:#fff;">
    <div class="container">
        <div class="section-title">
            <h2>Get in Touch for Support and Queries</h2>
            <p class="lead">We would love to hear from you! Contact us for any questions or assistance</p>
        </div>
        
        <div class="row g-5">
            <div class="col-lg-6">
                <div class="contact-info">
                    <h3 class="mb-4" style="color:#1a1a2e;font-weight:700;">Contact Information</h3>
                    
                    <div class="d-flex mb-4">
                        <div class="contact-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <h5 style="color:#1a1a2e;font-weight:600;">Find Our Main Office Here:</h5>
                            <p style="color:#555;"><?php echo getSetting('company_address'); ?></p>
                        </div>
                    </div>
                    
                    <div class="d-flex mb-4">
                        <div class="contact-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div>
                            <h5 style="color:#1a1a2e;font-weight:600;">Call for help:</h5>
                            <p style="color:#555;"><?php echo getSetting('company_phone'); ?></p>
                        </div>
                    </div>
                    
                    <div class="d-flex mb-4">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <h5 style="color:#1a1a2e;font-weight:600;">Mail us for information:</h5>
                            <p style="color:#555;"><?php echo getSetting('company_email'); ?></p>
                        </div>
                    </div>
                    
                    <div class="social-links mt-4">
                        <a href="<?php echo getSetting('facebook_url'); ?>"><i class="fab fa-facebook-f"></i></a>
                        <a href="<?php echo getSetting('twitter_url'); ?>"><i class="fab fa-twitter"></i></a>
                        <a href="<?php echo getSetting('instagram_url'); ?>"><i class="fab fa-instagram"></i></a>
                        <a href="<?php echo getSetting('linkedin_url'); ?>"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="contact-form">
                    <h3 class="mb-4" style="color:#1a1a2e;font-weight:700;">Send us a Message</h3>
                    <form id="contactPageForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <div class="row">
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="first_name" placeholder="First Name *" required>
                            </div>
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="last_name" placeholder="Last Name *" required>
                            </div>
                        </div>
                        <input type="email" class="form-control" name="email" placeholder="Your Email *" required>
                        <input type="tel" class="form-control" name="phone" placeholder="Phone Number *" required>
                        <input type="text" class="form-control" name="city" placeholder="Your City *" required>
                        <select class="form-control" name="service" required>
                            <option value="">Select Service</option>
                            <option value="amazon">Amazon Account Management</option>
                            <option value="flipkart">Flipkart Account Management</option>
                            <option value="myntra">Myntra Account Management</option>
                            <option value="shopify">Shopify Account Management</option>
                            <option value="blinkit">Blinkit Account Management</option>
                            <option value="meesho">Meesho Account Management</option>
                            <option value="listing">Product Listing Services</option>
                            <option value="consultation">Free Consultation</option>
                        </select>
                        <textarea class="form-control" name="message" rows="4" placeholder="Your Message..."></textarea>
                        <button type="submit" class="btn btn-primary w-100">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Map Section -->
<section class="section-padding" style="background:#f8fafc;">
    <div class="container">
        <div class="section-title">
            <h2>Find Us Here</h2>
            <p class="lead">Visit our office or connect with us online</p>
        </div>
        
        <div class="map-container rounded-3 overflow-hidden" style="height: 400px; background-color: #f5f5f5;">
            <?php 
            $maps_embed = getSetting('google_maps_embed');
            if (!empty($maps_embed)) {
                echo $maps_embed;
            } else {
                echo '
                <div class="w-100 h-100 d-flex align-items-center justify-content-center">
                    <div class="text-center">
                        <i class="fas fa-map-marked-alt fa-4x text-muted mb-3"></i>
                        <h4>Map Location</h4>
                        <p class="text-muted">' . getSetting('company_address') . '</p>
                    </div>
                </div>';
            }
            ?>
        </div>
    </div>
</section>


