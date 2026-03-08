<?php
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../modules/portfolio.php';

$slug = $_GET['slug'] ?? '';
$portfolio = getPortfolioBySlug($slug);

if (!$portfolio) {
    http_response_code(404);
    echo '<div class="container py-5 text-center"><h1>Portfolio Item Not Found</h1><p>The requested portfolio item could not be found.</p><a href="' . BASE_URL . '/portfolio" class="btn btn-primary">Back to Portfolio</a></div>';
    exit;
}

$achievements = json_decode($portfolio['achievements'] ?? '[]', true);
$tags = json_decode($portfolio['tags'] ?? '[]', true);
?>
<!-- Portfolio Single Wrapper -->
<div class="portfolio-single">
    <section class="home-hero position-relative overflow-hidden" id="portfolio-single" style="background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%); padding: 40px 0 30px; margin-top: 30px;">
        <!-- Decorative SVG background shapes -->
        <svg width="400" height="400" viewBox="0 0 400 400" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;top:-80px;left:-80px;z-index:0;opacity:0.12;">
            <circle cx="200" cy="200" r="200" fill="#f71735" />
        </svg>
        <svg width="300" height="300" viewBox="0 0 300 300" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;bottom:-100px;right:-100px;z-index:0;opacity:0.10;">
            <circle cx="150" cy="150" r="150" fill="#f71735" />
        </svg>
        <div class="container position-relative" style="z-index:1;">
            <a href="<?php echo BASE_URL; ?>/portfolio" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Portfolio</span>
            </a>

            <div class="hero-content text-center">
                <div class="hero-badges justify-content-center">
                    <span class="category-badge">
                        <i class="fas fa-briefcase me-2"></i><?php echo ucfirst(htmlspecialchars($portfolio['category'])); ?>
                    </span>
                    <?php if (!empty($portfolio['is_featured'])): ?>
                        <span class="featured-badge">
                            <i class="fas fa-star me-2"></i>Featured Project
                        </span>
                    <?php endif; ?>
                </div>

                <h1 class="hero-title"><?php echo htmlspecialchars($portfolio['title']); ?></h1>
                <p class="hero-description"><?php echo htmlspecialchars($portfolio['description']); ?></p>

                <div class="hero-meta">
                    <div class="meta-item">
                        <div class="meta-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="meta-content">
                            <span class="meta-label">Client</span>
                            <span class="meta-value"><?php echo htmlspecialchars($portfolio['client_name'] ?? 'Confidential'); ?></span>
                        </div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-icon">
                            <i class="fas fa-calendar"></i>
                        </div>
                        <div class="meta-content">
                            <span class="meta-label">Project Date</span>
                            <span class="meta-value"><?php echo formatDate($portfolio['project_date']); ?></span>
                        </div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-icon">
                            <i class="fas fa-tag"></i>
                        </div>
                        <div class="meta-content">
                            <span class="meta-label">Category</span>
                            <span class="meta-value"><?php echo ucfirst(htmlspecialchars($portfolio['category'])); ?></span>
                        </div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-icon">
                            <i class="fas fa-link"></i>
                        </div>
                        <div class="meta-content">
                            <span class="meta-label">Status</span>
                            <span class="meta-value"><?php echo !empty($portfolio['project_url']) ? '<a href="' . htmlspecialchars($portfolio['project_url']) . '" target="_blank">Live Project <i class="fas fa-external-link-alt ms-1"></i></a>' : 'Completed'; ?></span>
                        </div>
                    </div>
                </div>

                <div class="hero-actions justify-content-center">
                    <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-primary btn-lg">
                        <i class="fas fa-rocket me-2"></i>Start Your Project
                    </a>
                    <a href="<?php echo BASE_URL; ?>/portfolio" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-eye me-2"></i>View All Projects
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Portfolio Featured Image -->
    <?php if (!empty($portfolio['image'])): ?>
        <section class="featured-image-section">
            <div class="container">
                <img src="<?php echo UPLOAD_URL . 'portfolio/' . $portfolio['image']; ?>"
                    alt="<?php echo htmlspecialchars($portfolio['title']); ?>"
                    class="featured-image">
            </div>
        </section>
    <?php endif; ?>

    <!-- Portfolio Content -->
    <section class="portfolio-content-section">
        <div class="container">
            <div class="content-grid">
                <div class="main-content">
                    <!-- Project Overview -->
                    <div class="content-block">
                        <h2 class="block-title">
                            <i class="fas fa-chart-line"></i>
                            Project Overview
                        </h2>
                        <div class="block-content">
                            <?php if (!empty($portfolio['full_description'])): ?>
                                <?php echo htmlspecialchars_decode($portfolio['full_description']); ?>
                            <?php else: ?>
                                <p><?php echo htmlspecialchars($portfolio['description']); ?></p>

                                <?php if (!empty($achievements) && is_array($achievements)): ?>
                                    <h4>Key Achievements</h4>
                                    <ul class="achievements-list">
                                        <?php foreach ($achievements as $achievement): ?>
                                            <li>
                                                <i class="fas fa-check-circle"></i>
                                                <span><?php echo htmlspecialchars($achievement); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Project Gallery -->
                    <?php if (!empty($portfolio['gallery'])): ?>
                        <?php $gallery = json_decode($portfolio['gallery'], true); ?>
                        <?php if (!empty($gallery) && is_array($gallery)): ?>
                            <div class="content-block">
                                <h2 class="block-title">
                                    <i class="fas fa-images"></i>
                                    Project Gallery
                                </h2>
                                <div class="gallery-grid">
                                    <?php foreach ($gallery as $image): ?>
                                        <div class="gallery-item">
                                            <img src="<?php echo UPLOAD_URL . 'portfolio/' . $image; ?>" alt="Project Image">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- Technologies Used -->
                    <?php if (!empty($tags) && is_array($tags)): ?>
                        <div class="content-block">
                            <h2 class="block-title">
                                <i class="fas fa-cogs"></i>
                                Technologies & Tools
                            </h2>
                            <div class="tech-stack">
                                <?php foreach ($tags as $tag): ?>
                                    <span class="tech-tag">
                                        <i class="fas fa-check"></i>
                                        <?php echo htmlspecialchars($tag); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Sidebar -->
                <aside class="sidebar">
                    <!-- Project Info Card -->
                    <div class="sidebar-card">
                        <h4 class="card-title">
                            <i class="fas fa-info-circle"></i>
                            Project Details
                        </h4>
                        <ul class="project-details">
                            <li>
                                <span class="detail-label">Client</span>
                                <span class="detail-value"><?php echo htmlspecialchars($portfolio['client_name'] ?? 'Confidential'); ?></span>
                            </li>
                            <li>
                                <span class="detail-label">Category</span>
                                <span class="detail-value"><?php echo ucfirst(htmlspecialchars($portfolio['category'])); ?></span>
                            </li>
                            <li>
                                <span class="detail-label">Date</span>
                                <span class="detail-value"><?php echo formatDate($portfolio['project_date']); ?></span>
                            </li>
                            <?php if (!empty($portfolio['location'])): ?>
                                <li>
                                    <span class="detail-label">Location</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($portfolio['location']); ?></span>
                                </li>
                            <?php endif; ?>
                            <?php if (!empty($portfolio['timeline'])): ?>
                                <li>
                                    <span class="detail-label">Timeline</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($portfolio['timeline']); ?></span>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <!-- Key Results Card -->
                    <?php if (!empty($achievements) && is_array($achievements)): ?>
                        <div class="sidebar-card results-card">
                            <h4 class="card-title">
                                <i class="fas fa-trophy"></i>
                                Key Results
                            </h4>
                            <ul class="results-list">
                                <?php foreach ($achievements as $achievement): ?>
                                    <li>
                                        <i class="fas fa-check-circle"></i>
                                        <span><?php echo htmlspecialchars($achievement); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- CTA Card -->
                    <div class="sidebar-card cta-card">
                        <h4>Interested in Similar Project?</h4>
                        <p>Let's discuss how we can help your business grow.</p>
                        <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-primary">
                            <i class="fas fa-calendar-check me-2"></i>
                            Get Free Consultation
                        </a>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <!-- Navigation -->
    <section class="portfolio-navigation">
        <div class="container">
            <div class="nav-links">
                <a href="<?php echo BASE_URL; ?>/portfolio" class="nav-link">
                    <i class="fas fa-th-large"></i>
                    <span>View All Projects</span>
                </a>
                <a href="<?php echo BASE_URL; ?>/contact" class="nav-link">
                    <span>Start Your Project</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>


    