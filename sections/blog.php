<?php
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../modules/blogs.php';

// Get search query and filters
$search_query = $_GET['q'] ?? '';
$category_filter = $_GET['category'] ?? '';

// Get all blogs with search
$blogs = getAllBlogs(true, null, $search_query);

// Filter by category if selected
if ($category_filter) {
    $blogs = array_filter($blogs, function($blog) use ($category_filter) {
        return strtolower($blog['category']) === strtolower($category_filter);
    });
    $blogs = array_values($blogs);
}

$categories = getBlogCategories();

// Default hero background for blog listing page
$hero_bg = 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-4.0.3&auto=format&fit=crop&w=1950&q=80';

?>
<div class="blog-page-container">
    <!-- Blog Hero Section -->
    <section class="blog-hero-section">
        <div class="hero-bg-image" style="background-image: url('<?php echo !empty($hero_bg) ? $hero_bg : 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-4.0.3&auto=format&fit=crop&w=1950&q=80'; ?>');"></div>
        <div class="hero-overlay"></div>
        <div class="hero-content-wrapper">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <a href="<?php echo BASE_URL; ?>/blog" class="back-btn">
                            <i class="fas fa-arrow-left"></i> Back to Blog
                        </a>
                        
                        <div class="hero-meta">
                            <span class="category-badge">Latest Articles</span>
                            <?php if ($search_query): ?>
                                <span class="category-badge">Search: <?php echo htmlspecialchars($search_query); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <h1 class="hero-title">Discover Insights & Inspiration</h1>
                        
                        <p class="hero-excerpt">
                            Explore our latest articles, tutorials, and industry insights to help you stay ahead in the world of technology and business.
                        </p>
                        
                        <div class="hero-meta-items">
                            <div class="meta-item">
                                <i class="fas fa-book-open"></i>
                                <span><?php echo count($blogs); ?> Articles</span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-clock"></i>
                                <span>Expert Insights</span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-lightbulb"></i>
                                <span>Latest Trends</span>
                            </div>
                        </div>
                        
                        <div class="share-section">
                            <span class="share-label">Share this page:</span>
                            <div class="share-buttons">
                                <a href="#" class="share-btn facebook" onclick="shareOnFacebook()">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="#" class="share-btn twitter" onclick="shareOnTwitter()">
                                    <i class="fab fa-twitter"></i>
                                </a>
                                <a href="#" class="share-btn linkedin" onclick="shareOnLinkedIn()">
                                    <i class="fab fa-linkedin-in"></i>
                                </a>
                                <a href="#" class="share-btn whatsapp" onclick="shareOnWhatsApp()">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                                <a href="#" class="share-btn email" onclick="shareByEmail()">
                                    <i class="fas fa-envelope"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Container -->
    <div class="container mb-4" style="margin-top: 80px; ">
        <!-- Latest Blog heading + separator line -->
        <div class="blog-section-header d-flex align-items-center justify-content-between">
            <div>
                <h2>Latest Blog</h2>
                <div class="blog-header-line"></div>
            </div>
        </div>

        <!-- BLOG GRID -->
        <?php if (empty($blogs)): ?>
            <div class="text-center py-5">
                <div class="mb-4">
                    <i class="fas fa-blog" style="font-size: 4rem; color: #dee7ef;"></i>
                </div>
                <h3 style="color: #1a1a2e;">No Articles Found</h3>
                <p class="text-muted">Try adjusting your search or filter criteria</p>
                <a href="<?php echo BASE_URL; ?>/blog" class="blog-read-more-btn">View All Articles</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($blogs as $index => $blog): ?>
                    <div class="col-lg-4 col-md-6">
                        <article class="blog-card">
                            <div class="card-image">
                                <?php if (!empty($blog['featured_image'])): ?>
                                    <img src="<?php echo UPLOAD_URL; ?>blogs/<?php echo htmlspecialchars($blog['featured_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($blog['title']); ?>" 
                                         class="card-img-top">
                                <?php else: ?>
                                    <div class="image-placeholder">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="image-overlay">
                                    <span class="category-tag"><?php echo htmlspecialchars($blog['category']); ?></span>
                                    <?php if (!empty($blog['affiliate_link'])): ?>
                                        <span class="affiliate-tag">Affiliate</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-content">
                                <div class="card-meta">
                                    <span class="meta-item">
                                        <i class="far fa-calendar-alt"></i>
                                        <?php echo formatDate($blog['published_at'] ?: $blog['created_at']); ?>
                                    </span>
                                    
                                   
                                   
                                    <span class="meta-item">
                                        <i class="far fa-eye"></i>
                                        <?php echo $blog['views']; ?>
                                    </span>
                                     <div class="card-stats">
                                        <span class="stat-item">
                                            <i class="fas fa-heart"></i>
                                            <span class="stat-value"><?php echo rand(10, 99); ?></span>
                                        </span>
                                        <span class="stat-item">
                                            <i class="fas fa-comment"></i>
                                            <span class="stat-value"><?php echo rand(0, 20); ?></span>
                                        </span>
                                    </div>
                                </div>
                                <h3 class="card-title">
                                    <a href="<?php echo BASE_URL; ?>/blog/<?php echo $blog['slug']; ?>">
                                        <?php echo htmlspecialchars($blog['title']); ?>
                                    </a>
                                </h3>
                                <p class="card-excerpt">
                                    <?php echo htmlspecialchars($blog['excerpt']); ?>
                                </p>
                                <div class="card-actions">
                                    <a href="<?php echo BASE_URL; ?>/blog/<?php echo $blog['slug']; ?>" class="btn-read-more">
                                        Read Article <i class="fas fa-arrow-right"></i>
                                    </a>
                                    <?php if (!empty($blog['author'])): ?>
                                    <span class="meta-item">
                                        <i class="fas fa-user"></i>
                                        <?php echo htmlspecialchars($blog['author']); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        
    </div>
</div>

<style>
/* Blog Page Specific Styles - Using Site Color Scheme */
.blog-page-container {
    background-color: var(--gray-lighter);
    min-height: 100vh;
}

.blog-header {
    background: var(--light-color);
    padding: 1rem 0;
    border-bottom: 1px solid var(--gray-light);
    margin-bottom: 2rem;
}

.blog-header .navbar-brand {
    font-weight: 700;
    letter-spacing: -0.02em;
    color: var(--primary-color) !important;
    font-size: 1.5rem;
}

.blog-header .nav-link {
    color: var(--secondary-color) !important;
    font-weight: 500;
    padding: 0.5rem 1rem !important;
    font-size: 0.95rem;
}

.blog-header .nav-link:hover {
    color: var(--primary-color) !important;
}

/* Amazon Partner Badge */
.partner-strip {
    background: var(--light-color);
    border-radius: 60px;
    padding: 0.4rem 0.4rem 0.4rem 1.5rem;
    border: 1px solid var(--gray-light);
    display: inline-flex;
    align-items: center;
    gap: 0.8rem;
    flex-wrap: wrap;
}

.amazon-badge {
    background: #232f3e;
    color: var(--light-color);
    border-radius: 40px;
    padding: 0.45rem 1.2rem;
    font-weight: 600;
    font-size: 0.9rem;
    letter-spacing: 0.03em;
}

/* Section Header - Latest Blog */
.blog-section-header {
    margin-bottom: 2.5rem;
}

.blog-section-header h2 {
    font-weight: 700;
    color: var(--primary-color);
    font-size: 2.2rem;
    letter-spacing: -0.02em;
    margin-bottom: 0;
}

.blog-header-line {
    height: 4px;
    width: 70px;
    background: var(--primary-color);
    border-radius: 4px;
    margin-top: 8px;
}

/* Blog Card */
.blog-card {
    background: #ffffff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 12px 28px -8px rgba(0, 32, 64, 0.08);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    height: 100%;
    display: flex;
    flex-direction: column;
}

.blog-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 25px 45px -10px rgba(247, 23, 53, 0.18);
}

.blog-card .card-image {
    position: relative;
    height: 220px;
    overflow: hidden;
    background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%);
}

.blog-card .card-img-top {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.blog-card:hover .card-img-top {
    transform: scale(1.08);
}

.blog-card .image-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
    color: #cbd5e1;
    font-size: 3rem;
}

.blog-card .image-overlay {
    position: absolute;
    top: 15px;
    left: 15px;
    display: flex;
    gap: 8px;
}

.category-tag {
    background: linear-gradient(135deg, #f71735 0%, #d6142f 100%);
    color: #fff;
    padding: 6px 14px;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 4px 15px rgba(247, 23, 53, 0.3);
}

.affiliate-tag {
    background: #28a745;
    color: #fff;
    padding: 6px 12px;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
}

.blog-card .card-content {
    padding: 25px;
    flex: 1;
    display: flex;
    flex-direction: column;
}

/* Card Meta - Professional Design */
.card-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 15px;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #000000; /* Black text for visibility */
    font-size: 0.85rem;
    font-weight: 600;
    background: #ffffff; /* White background */
    padding: 6px 10px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
}

.meta-item:hover {
    background: #e2e8f0;
    transform: translateY(-1px);
}

.meta-item i {
    color: #f71735;
    font-size: 0.9rem;
    width: 16px;
    text-align: center;
    transition: transform 0.3s ease;
}

.meta-item:hover i {
    transform: scale(1.1);
}

/* Card Title */
.card-title {
    font-weight: 700;
    font-size: 1.35rem;
    line-height: 1.4;
    margin-bottom: 12px;
    color: #1a1a2e;
}

.card-title a {
    color: #1a1a2e;
    text-decoration: none;
    transition: all 0.3s ease;
    position: relative;
}

.card-title a:hover {
    color: #f71735;
    text-decoration: none;
}

.card-title a::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 0;
    height: 2px;
    background: #f71735;
    transition: width 0.3s ease;
}

.card-title a:hover::after {
    width: 100%;
}

/* Card Excerpt */
.card-excerpt {
    color: #334155;
    font-size: 0.98rem;
    line-height: 1.7;
    margin-bottom: 20px;
    flex: 1;
}

/* Card Actions */
.card-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: auto;
}

.btn-read-more {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #ffffff;
    background: linear-gradient(135deg, #f71735 0%, #d6142f 100%);
    padding: 10px 22px;
    border-radius: 40px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(247, 23, 53, 0.3);
}

.btn-read-more:hover {
    background: linear-gradient(135deg, #d6142f 0%, #b81128 100%);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(247, 23, 53, 0.4);
}

.card-stats {
    display: flex;
    gap: 15px;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 6px;
    color: #64748b;
    font-size: 0.85rem;
    font-weight: 500;
}

.stat-item i {
    color: #f71735;
    font-size: 0.8rem;
}

.stat-value {
    font-weight: 600;
    color: #334155;
}

/* Blog Modal Styles */
.blog-modal .modal-dialog {
    max-width: 900px;
    margin: 1.75rem auto;
}

.blog-modal .modal-content {
    border: none;
    border-radius: 20px;
    background-color: #f8fafc;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
}

.blog-modal .modal-header {
    border-bottom: 2px solid #e2e8f0;
    padding: 1.5rem 2rem;
}

.blog-modal .modal-title {
    font-weight: 700;
    color: #f71735;
    font-size: 1.75rem;
}

.blog-modal .modal-body {
    padding: 2rem;
    font-size: 1.1rem;
    line-height: 1.7;
    color: #2d3c53;
}

.blog-modal .modal-body p {
    margin-bottom: 1.5rem;
}

.blog-modal .btn-close {
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
}

.blog-modal .modal-backdrop.show {
    opacity: 0.7;
    background-color: #1a1a2e;
}

/* Modal Meta Info */
.blog-modal-meta {
    background-color: #fff;
    padding: 1rem 1.5rem;
    border-radius: 60px;
    display: inline-flex;
    flex-wrap: wrap;
    gap: 2rem;
    margin-bottom: 2rem;
    font-weight: 500;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.blog-modal-meta i {
    color: #f71735;
    margin-right: 0.4rem;
}

/* Blog Footer */
.blog-page-footer {
    border-top: 1px solid #dee7ef;
    color: #5c6f87;
    font-size: 0.9rem;
    padding: 2rem 0;
    margin-top: 4rem;
}

/* Blog Hero Section Responsive */
.blog-hero-section {
    position: relative;
    min-height: 35vh;
    display: flex;
    align-items: center;
    padding: 40px 0 30px;
    overflow: hidden;
    margin-top: 30px;
}

/* Fix hero section overlap with header for blog listing */
body[data-page="blog"] .blog-hero-section {
    margin-top: 30px;
}

@media (max-width: 768px) {
    body[data-page="blog"] .blog-hero-section {
        margin-top: 25px;
        min-height: 30vh;
        padding: 30px 0 20px;
    }
}

@media (max-width: 480px) {
    body[data-page="blog"] .blog-hero-section {
        margin-top: 20px;
        min-height: 25vh;
        padding: 20px 0 15px;
    }
}

.hero-bg-image {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: center;
    background-color: #1a1a2e; /* Fallback color */
    z-index: 0;
}

.hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(26, 26, 46, 0.92) 0%, rgba(247, 23, 53, 0.85) 100%);
    z-index: 1;
}

.hero-content-wrapper {
    position: relative;
    z-index: 3;
    max-width: 800px;
    margin: 0 auto;
    text-align: center;
}

/* Hero Elements */
.back-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    color: #fff;
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 600;
    padding: 8px 16px;
    border-radius: 50px;
    margin-bottom: 20px;
    transition: all 0.3s ease;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.back-btn:hover {
    background: #f71735;
    color: #fff;
    transform: translateX(-5px);
    border-color: #f71735;
}

.hero-meta {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-bottom: 15px;
}

.category-badge {
    background: #fff;
    color: #f71735;
    padding: 6px 14px;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.hero-title {
    font-size: clamp(1.5rem, 4vw, 2.5rem);
    font-weight: 700;
    color: #fff;
    margin-bottom: 12px;
    line-height: 1.2;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
}

.hero-excerpt {
    font-size: 0.95rem;
    color: rgba(255, 255, 255, 0.85);
    line-height: 1.5;
    max-width: 600px;
    margin: 0 auto 20px;
}

.hero-meta-items {
    display: flex;
    justify-content: center;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #f71735;
    font-size: 0.95rem;
}

.meta-item i {
    color: #f71735;
}

.share-section {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
}

.share-label {
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.8rem;
}

.share-buttons {
    display: flex;
    gap: 8px;
}

.share-btn {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    text-decoration: none;
    transition: all 0.3s ease;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    font-size: 0.75rem;
}

.share-btn:hover {
    transform: translateY(-2px);
    background: #f71735;
    border-color: #f71735;
}

.share-btn.facebook:hover { background: #1877f2; border-color: #1877f2; }
.share-btn.twitter:hover { background: #1da1f2; border-color: #1da1f2; }
.share-btn.linkedin:hover { background: #0077b5; border-color: #0077b5; }
.share-btn.whatsapp:hover { background: #25d366; border-color: #25d366; }
.share-btn.email:hover { background: #666; border-color: #666; }

/* Blog Card Responsive */
.blog-card {
    height: 100%;
}

.blog-card .card-image {
    height: 200px;
}

.blog-card .card-content {
    padding: 20px;
}

.card-title {
    font-size: 1.25rem;
}

.card-excerpt {
    font-size: 0.95rem;
}

/* Responsive Adjustments */
@media (max-width: 992px) {
    .blog-hero-section {
        min-height: 60vh;
        padding: 100px 0 60px;
    }
    
    .hero-meta-items {
        gap: 20px;
    }
    
    .blog-card .card-image {
        height: 190px;
    }
}

@media (max-width: 768px) {
    .blog-hero-section {
        min-height: 50vh;
        padding: 80px 0 50px;
    }
    
    .hero-title {
        font-size: 2rem;
    }
    
    .hero-excerpt {
        font-size: 1rem;
    }
    
    .hero-meta {
        flex-direction: column;
        gap: 10px;
    }
    
    .hero-meta-items {
        gap: 15px;
    }
    
    .share-section {
        flex-direction: column;
        gap: 15px;
    }
    
    .blog-card .card-image {
        height: 180px;
    }
    
    .blog-card .card-content {
        padding: 18px;
    }
    
    .card-title {
        font-size: 1.15rem;
    }
    
    .card-excerpt {
        font-size: 0.9rem;
    }
    
    .card-meta {
        gap: 8px;
    }
    
    .card-actions {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
}

@media (max-width: 576px) {
    .blog-hero-section {
        min-height: 40vh;
        padding: 60px 0 40px;
    }
    
    .hero-title {
        font-size: 1.5rem;
    }
    
    .hero-excerpt {
        font-size: 0.9rem;
    }
    
    .hero-meta-items {
        gap: 12px;
        flex-direction: column;
    }
    
    .share-buttons {
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .blog-card .card-image {
        height: 160px;
    }
    
    .blog-card .card-content {
        padding: 15px;
    }
    
    .card-title {
        font-size: 1.1rem;
    }
    
    .card-excerpt {
        font-size: 0.85rem;
    }
    
    .card-meta {
        gap: 6px;
    }
    
    .card-stats {
        gap: 10px;
    }
}

@media (max-width: 425px) {
    .hero-title {
        font-size: 1.25rem;
    }
    
    .blog-card .card-image {
        height: 140px;
    }
    
    .card-title {
        font-size: 1rem;
    }
    
    .card-excerpt {
        font-size: 0.8rem;
    }
}
</style>

<?php
