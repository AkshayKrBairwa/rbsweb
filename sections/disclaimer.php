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
                <h1 class="fw-bold mb-3">Disclaimer</h1>
                <p class="lead">Important information about the use of our website and services.</p>
            </div>
        </div>
    </div>
</section>

<!-- Disclaimer Content -->
<section class="section-padding" style="background:#fff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="disclaimer-content" style="line-height:1.8;">
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">1. General Information</h2>
                    <p class="mb-4">The information provided on this website is for general informational purposes only. <?php echo getSetting('company_name'); ?> makes no representations or warranties of any kind, express or implied, about the completeness, accuracy, reliability, suitability, or availability of the information contained on this website.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">2. No Professional Advice</h2>
                    <p class="mb-4">The content on this website is not intended to constitute professional advice. Any reliance you place on such information is strictly at your own risk. You should consult with a qualified professional before making any business decisions.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">3. Service Results</h2>
                    <p class="mb-4">We strive to provide the best possible e-commerce account management services. However, we do not guarantee any specific results, sales, rankings, or performance metrics. E-commerce success depends on numerous factors including market conditions, product quality, competition, and platform policies, many of which are beyond our control.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">4. Third-Party Services</h2>
                    <p class="mb-4">Our services may involve working with third-party platforms such as Amazon, Flipkart, Shopify, and other marketplaces. We are not responsible for any changes in policies, algorithms, or terms of service by these platforms that may affect your account performance.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">5. External Links</h2>
                    <p class="mb-4">This website may contain links to external websites that are not provided or maintained by <?php echo getSetting('company_name'); ?>. We do not guarantee the accuracy, relevance, timeliness, or completeness of any information on these external websites.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">6. Limitation of Liability</h2>
                    <p class="mb-4">In no event shall <?php echo getSetting('company_name'); ?> be liable for any loss or damage including without limitation, indirect or consequential loss or damage, arising out of or in connection with the use of this website or our services.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">7. Testimonials and Case Studies</h2>
                    <p class="mb-4">Any testimonials, case studies, or success stories presented on this website are actual results but may not be typical. Individual results will vary. Past performance does not guarantee future results.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">8. Information Accuracy</h2>
                    <p class="mb-4">While we endeavor to keep the information on this website up to date and accurate, there may be typographical errors, omissions, or inaccuracies. We reserve the right to correct any errors, inaccuracies, or omissions and to change or update information at any time without prior notice.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">9. Affiliate Disclosure</h2>
                    <p class="mb-4">This website may contain affiliate links to third-party products or services. We may receive a commission for purchases made through these links, at no additional cost to you.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">10. Intellectual Property</h2>
                    <p class="mb-4">All content, logos, and materials on this website are the intellectual property of <?php echo getSetting('company_name'); ?> and are protected by copyright and other intellectual property laws. Unauthorized reproduction or distribution is prohibited.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">11. Changes to Disclaimer</h2>
                    <p class="mb-4">We reserve the right to modify this disclaimer at any time. Any changes will be posted on this page and will take effect immediately upon posting.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">12. Contact Information</h2>
                    <p class="mb-4">If you have any questions about this Disclaimer, please contact us at:</p>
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
