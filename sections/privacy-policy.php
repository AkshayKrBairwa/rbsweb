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
                <h1 class="fw-bold mb-3">Privacy Policy</h1>
                <p class="lead">Your privacy is important to us. This policy explains how we collect, use, and protect your information.</p>
            </div>
        </div>
    </div>
</section>

<!-- Privacy Policy Content -->
<section class="section-padding" style="background:#fff;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="privacy-content" style="line-height:1.8;">
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">1. Introduction</h2>
                    <p class="mb-4">Welcome to <?php echo getSetting('company_name'); ?>. We are committed to protecting your privacy and ensuring you have a positive experience using our website and services. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website or use our services.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">2. Information We Collect</h2>
                    <p class="mb-4">We may collect personal information that you voluntarily provide to us when you:</p>
                    <ul class="mb-4" style="padding-left:20px;">
                        <li>Register on the website</li>
                        <li>Fill out a contact form</li>
                        <li>Subscribe to our newsletter</li>
                        <li>Request a consultation or service</li>
                        <li>Participate in surveys or promotions</li>
                    </ul>
                    <p class="mb-4">The personal information that we collect may include:</p>
                    <ul class="mb-4" style="padding-left:20px;">
                        <li>Name and contact information (email, phone number, address)</li>
                        <li>Business information (company name, business type)</li>
                        <li>Account credentials (username, password)</li>
                        <li>Payment information (processed securely through third-party providers)</li>
                        <li>Communication preferences</li>
                    </ul>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">3. How We Use Your Information</h2>
                    <p class="mb-4">We may use the information we collect for the following purposes:</p>
                    <ul class="mb-4" style="padding-left:20px;">
                        <li>To provide and maintain our services</li>
                        <li>To process your transactions and send related information</li>
                        <li>To send you technical notices, updates, and support messages</li>
                        <li>To respond to your comments, questions, and provide customer service</li>
                        <li>To communicate with you about products, services, and events</li>
                        <li>To monitor and analyze trends, usage, and activities</li>
                        <li>To detect, investigate, and prevent fraudulent transactions and other illegal activities</li>
                        <li>To comply with legal obligations</li>
                    </ul>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">4. Information Sharing and Disclosure</h2>
                    <p class="mb-4">We may share your information in the following situations:</p>
                    <ul class="mb-4" style="padding-left:20px;">
                        <li><strong>Service Providers:</strong> We may share your information with third-party vendors who provide services on our behalf, such as payment processing, data analysis, and marketing assistance.</li>
                        <li><strong>Business Transfers:</strong> If we are involved in a merger, acquisition, or sale of all or a portion of our assets, your information may be transferred as part of that transaction.</li>
                        <li><strong>Legal Requirements:</strong> We may disclose your information if required to do so by law or in response to valid requests by public authorities.</li>
                    </ul>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">5. Data Security</h2>
                    <p class="mb-4">We implement appropriate technical and organizational security measures to protect your personal information. However, no method of transmission over the Internet or electronic storage is completely secure, and we cannot guarantee absolute security.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">6. Your Rights</h2>
                    <p class="mb-4">You have the following rights regarding your personal information:</p>
                    <ul class="mb-4" style="padding-left:20px;">
                        <li><strong>Access:</strong> You may request access to the personal information we hold about you.</li>
                        <li><strong>Correction:</strong> You may request correction of inaccurate personal information.</li>
                        <li><strong>Deletion:</strong> You may request deletion of your personal information, subject to certain exceptions.</li>
                        <li><strong>Opt-out:</strong> You may opt out of receiving marketing communications from us.</li>
                    </ul>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">7. Cookies and Tracking Technologies</h2>
                    <p class="mb-4">We use cookies and similar tracking technologies to track the activity on our website and hold certain information. You can instruct your browser to refuse all cookies or to indicate when a cookie is being sent.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">8. Third-Party Links</h2>
                    <p class="mb-4">Our website may contain links to third-party websites, services, or applications that are not operated by us. We are not responsible for the privacy practices of these third parties.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">9. Childrens Privacy</h2>
                    <p class="mb-4">Our services are not intended for individuals under the age of 18. We do not knowingly collect personal information from children.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">10. Changes to This Privacy Policy</h2>
                    <p class="mb-4">We may update our Privacy Policy from time to time. We will notify you of any changes by posting the new Privacy Policy on this page and updating the "Last updated" date.</p>
                    
                    <h2 class="mb-4" style="color:#1a1a2e;font-weight:700;">11. Contact Us</h2>
                    <p class="mb-4">If you have any questions about this Privacy Policy, please contact us:</p>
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
