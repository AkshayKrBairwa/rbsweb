<?php
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../modules/team.php';

$team_members = getAllTeamMembers();
?>
<!-- About Hero -->
<section class="home-hero position-relative overflow-hidden " id="about" style="background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%); padding: clamp(70px, 8vh, 100px) 0 clamp(40px, 6vh, 60px) 0;">
    <!-- Decorative SVG background shapes -->
    <svg width="400" height="400" viewBox="0 0 400 400" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;top:-80px;left:-80px;z-index:0;opacity:0.12;">
        <circle cx="200" cy="200" r="200" fill="#f71735"/>
    </svg>
    <svg width="300" height="300" viewBox="0 0 300 300" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;bottom:-100px;right:-100px;z-index:0;opacity:0.10;">
        <circle cx="150" cy="150" r="150" fill="#f71735"/>
    </svg>
    <div class="container position-relative " style="z-index:1;">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center p-4">
                <div class="d-flex align-items-center justify-content-center mb-3">
                    <span style="display:inline-block;width:40px;height:5px;background:linear-gradient(90deg,#f71735 0,#d6142f 100%);border-radius:3px;margin-right:12px;"></span>
                    <span class="text-uppercase fw-semibold" style="color:#f71735;letter-spacing:2px;opacity:0.9;font-size:0.85rem;">About Us</span>
                </div>
                <h2 class="fw-bold mb-3" >About Rajoriya Solutions</h2>
                <p class="lead mb-4" >Your trusted partner in e-commerce growth with 8+ years of experience and 500+ successful projects.</p>
                <div class="d-flex flex-wrap gap-3 justify-content-center">
                    <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-primary btn-md px-4" style="background:#f71735;border-color:#f71735;font-weight:600;">
                        <i class="fas fa-handshake me-2"></i>Work With Us
                    </a>
                    <a href="#team" class="btn btn-outline-danger btn-md px-4" style="font-weight:600;">
                        <i class="fas fa-users me-2"></i>Meet Our Team
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- Mission & Vision -->
<section class="section-padding" style="background-color: var(--gray-light);">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h4>Our Mission</h4>
                    <p>To empower businesses of all sizes to succeed in the digital marketplace by providing comprehensive, results-driven e-commerce solutions that drive growth and profitability.</p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h4>Our Vision</h4>
                    <p>To become India's most trusted e-commerce service provider, recognized for our expertise, innovation, and commitment to client success across all major platforms.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Team Section -->
<?php if (!empty($team_members)): ?>
<section class="section-padding" id="team">
    <div class="container">
        <div class="section-title">
            <h2>Meet Our Team</h2>
            <p class="lead">The dedicated professionals behind our success</p>
        </div>
        
        <div class="row">
            
            <?php foreach ($team_members as $member): ?>
                <div class="col-12 col-sm-6 col-lg-3 d-flex align-items-stretch">
                    <div class="team-card pro-card w-100 text-center p-0 rounded bg-white d-flex flex-column justify-content-between border-0 shadow-lg position-relative overflow-hidden" style="transition:box-shadow .2s;">
                        <div class="pro-card-header position-relative" style="background:linear-gradient(135deg,#f71735 0,#d6142f 100%);height:120px;">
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
                                            echo '<div class="rounded-circle d-flex align-items-center justify-content-center bg-white border border-3 border-white shadow" style="width:100px;height:100px;font-size:2.5rem;font-weight:600;color:#f71735;">' . htmlspecialchars($initials) . '</div>';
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
                            <p class="mb-2 text-muted small" style="min-height:48px;line-height:1.5;"><?php echo htmlspecialchars($member['bio']); ?></p>
                            
                            <?php if (!empty($member['social_links'])): ?>
                                <?php
                                $social_links = json_decode($member['social_links'], true);
                                if (!empty($social_links)):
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
