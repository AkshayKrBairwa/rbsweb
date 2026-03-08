<?php
require_once __DIR__ . '/../app/helpers.php';
?>
<!-- Page Hero -->
<section class="home-hero position-relative overflow-hidden" style="background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%); padding: 80px 0 60px 0;">
    <svg width="400" height="400" viewBox="0 0 400 400" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;top:-80px;left:-80px;z-index:0;opacity:0.12;">
        <circle cx="200" cy="200" r="200" fill="#f71735"/>
    </svg>
    <svg width="300" height="300" viewBox="0 0 300 300" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;bottom:-100px;right:-100px;z-index:0;opacity:0.10;">
        <circle cx="150" cy="150" r="150" fill="#f71735"/>
    </svg>
    <div class="container position-relative mt-2" style="z-index:1;">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="d-flex align-items-center justify-content-center mb-3">
                    <span style="display:inline-block;width:36px;height:6px;background:linear-gradient(90deg,#f71735 0,#d6142f 100%);border-radius:3px;margin-right:12px;"></span>
                    <span class="text-uppercase fw-semibold" style="color:#f71735;letter-spacing:2px;opacity:0.9;font-size:0.85rem;">Legal</span>
                </div>
                <h1 class="fw-bold mb-3">Terms and Conditions</h1>
                <p class="lead">Please read our terms and conditions carefully before using our services.</p>
            </div>
        </div>
    </div>
</section>

<!-- Terms Content -->
<section class="section-padding" style="background:#fff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="terms-content" style="line-height:1.8;">
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">1. Acceptance of Terms</h2>
                    <p class="mb-4">By accessing and using the website of <?php echo getSetting('company_name'); ?>, you accept and agree to be bound by the terms and provision of this agreement. If you do not agree to abide by these terms, please do not use this service.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">2. Description of Service</h2>
                    <p class="mb-4"><?php echo getSetting('company_name'); ?> provides e-commerce account management services including but not limited to Amazon, Flipkart, Shopify, and other marketplace account management, product listing services, and related consulting services.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">3. User Responsibilities</h2>
                    <p class="mb-4">You agree to:</p>
                    <ul class="mb-4" style="padding-left:20px;">
                        <li>Provide accurate and complete information when registering or using our services</li>
                        <li>Maintain the security of your account credentials</li>
                        <li>Not use our services for any illegal or unauthorized purpose</li>
                        <li>Not attempt to gain unauthorized access to any part of our website or services</li>
                        <li>Comply with all applicable laws and regulations</li>
                    </ul>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">4. Service Terms</h2>
                    <p class="mb-4">Our services are provided on a professional basis. We strive to deliver high-quality account management and consulting services. Specific terms regarding service delivery, timelines, and deliverables will be outlined in individual service agreements.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">5. Payment Terms</h2>
                    <p class="mb-4">Payment terms for our services will be specified in the service agreement. Unless otherwise stated, payment is due within the timeframe specified in the invoice. Late payments may incur additional charges.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">6. Intellectual Property</h2>
                    <p class="mb-4">All content, materials, and intellectual property provided by <?php echo getSetting('company_name'); ?> remain our property. You may not reproduce, distribute, or modify any materials without our prior written consent.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">7. Limitation of Liability</h2>
                    <p class="mb-4"><?php echo getSetting('company_name'); ?> shall not be liable for any indirect, incidental, special, consequential, or punitive damages resulting from your use of or inability to use our services. Our liability is limited to the extent permitted by law.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">8. Disclaimer</h2>
                    <p class="mb-4">Our services are provided as is without warranty of any kind. We do not guarantee specific results or outcomes from the use of our services. Performance on e-commerce platforms depends on various factors beyond our control.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">9. Privacy Policy</h2>
                    <p class="mb-4">Your privacy is important to us. Please review our <a href="<?php echo BASE_URL; ?>/privacy-policy">Privacy Policy</a> which describes how we collect, use, and protect your personal information.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">10. Termination</h2>
                    <p class="mb-4">Either party may terminate the service agreement with proper notice as specified in the individual agreement. Upon termination, any outstanding payments shall become immediately due.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">11. Governing Law</h2>
                    <p class="mb-4">These terms and conditions shall be governed by and construed in accordance with the laws of India. Any disputes arising from these terms shall be subject to the jurisdiction of courts in India.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">12. Contact Information</h2>
                    <p class="mb-4">If you have any questions about these Terms and Conditions, please contact us at:</p>
                    <ul class="mb-4" style="padding-left:20px;">
                        <li><strong>Email:</strong> <?php echo getSetting('company_email'); ?></li>
                        <li><strong>Phone:</strong> <?php echo getSetting('company_phone'); ?></li>
                        <li><strong>Address:</strong> <?php echo getSetting('company_address'); ?></li>
                    </ul>
                    
                    <p class="mt-5 text-muted">Last updated: <?php echo date('F j, Y'); ?></p>
                </div>
            </div>
        </div>
    </div>
</section>
