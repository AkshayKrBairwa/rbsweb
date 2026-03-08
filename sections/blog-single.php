<?php
// This file is included in index.php which already has HTML structure
// So we only output the page content here

require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../modules/blogs.php';

$slug = $_GET['slug'] ?? '';
$blog = getBlogBySlug($slug);

if (!$blog) {
    http_response_code(404);
    echo '<div class="container py-5 text-center"><h1>Blog Post Not Found</h1><p>The requested blog post could not be found.</p><a href="' . BASE_URL . '/blog" class="btn btn-primary">Back to Blog</a></div>';
    exit;
}

// Increment view count
incrementBlogViews($blog['id']);

// Get related blogs
$related_blogs = getRelatedBlogs($blog['id'], $blog['category'], 3);

// Parse tags
$tags_array = json_decode($blog['tags'] ?? '[]', true);
if (!is_array($tags_array)) {
    $tags_array = array_map('trim', explode(',', $blog['tags'] ?? ''));
}

// Featured image URL for hero
$hero_bg = '';
if (!empty($blog['featured_image'])) {
    $hero_bg = UPLOAD_URL . 'blogs/' . $blog['featured_image'];
}

// SEO is handled by head.php - see layout/frontend/head.php
?>
<!-- Blog Single Page -->
<div class="blog-single-container">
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
                            <span class="category-badge"><?php echo htmlspecialchars($blog['category']); ?></span>
                            <?php if (!empty($blog['affiliate_link'])): ?>
                                <span class="affiliate-badge">Affiliate</span>
                            <?php endif; ?>
                        </div>
                        
                        <h1 class="hero-title"><?php echo htmlspecialchars($blog['title']); ?></h1>
                        
                        <p class="hero-excerpt">
                            <?php echo htmlspecialchars($blog['excerpt']); ?>
                        </p>
                        
                        <div class="hero-meta-items">
                            <div class="meta-item">
                                <i class="far fa-calendar-alt"></i>
                                <span><?php echo formatDate($blog['published_at'] ?: $blog['created_at']); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="far fa-clock"></i>
                                <span><?php echo htmlspecialchars($blog['read_time']); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="far fa-eye"></i>
                                <span><?php echo $blog['views']; ?> views</span>
                            </div>
                            <?php if (!empty($blog['author'])): ?>
                            <div class="meta-item">
                                <i class="fas fa-user"></i>
                                <span><?php echo htmlspecialchars($blog['author']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="share-section">
                            <span class="share-label">Share this article:</span>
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

    <!-- Blog Content Section -->
    <section class="blog-content-section">
        <div class="container">
            <div class="content-wrapper">
                <!-- Blog Content -->
                <div class="blog-content">
                    <?php echo htmlspecialchars_decode($blog['content']); ?>
                </div>
                
                <!-- Affiliate Link Section -->
                <?php if (!empty($blog['affiliate_link'])): ?>
                    <div class="affiliate-box">
                        <div class="affiliate-icon">
                            <i class="fas fa-gift"></i>
                        </div>
                        <div class="affiliate-content">
                            <h5>Special Offer</h5>
                            <p>Check out this product and get exclusive deals through our affiliate link.</p>
                        </div>
                        <div class="affiliate-action">
                            <a href="<?php echo htmlspecialchars($blog['affiliate_link']); ?>" 
                               target="_blank" rel="noopener noreferrer"
                               class="btn-affiliate">
                                <i class="fas fa-external-link-alt me-2"></i>
                                <?php echo htmlspecialchars($blog['affiliate_cta_text'] ?? 'Shop Now'); ?>
                            </a>
                            <small class="text-muted">Opens in new tab</small>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Navigation -->
                <div class="blog-navigation">
                    <a href="<?php echo BASE_URL; ?>/blog" class="nav-btn prev">
                        <i class="fas fa-arrow-left"></i>
                        <span>Back to Blog</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/contact" class="nav-btn next">
                        <span>Get Free Consultation</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Related Articles Section -->
    <section class="related-section">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">
                    <i class="fas fa-book-open me-2"></i>Related Articles
                </span>
                <h2 class="section-title">You Might Also Like</h2>
                <p class="section-subtitle">More articles in <?php echo htmlspecialchars($blog['category']); ?></p>
            </div>
            
            <div class="related-grid">
                <?php if (empty($related_blogs)): ?>
                    <div class="col-12 text-center py-4">
                        <div class="empty-state-small">
                            <i class="fas fa-book"></i>
                            <p>No related articles found.</p>
                            <a href="<?php echo BASE_URL; ?>/blog" class="btn-view-all">View All Articles</a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($related_blogs as $related): ?>
                        <article class="related-card">
                            <div class="card-image">
                                <img src="<?php echo !empty($related['featured_image']) ? UPLOAD_URL . 'blogs/' . $related['featured_image'] : 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80'; ?>" 
                                     alt="<?php echo htmlspecialchars($related['title']); ?>">
                                <div class="image-overlay">
                                    <?php if (!empty($related['affiliate_link'])): ?>
                                        <span class="affiliate-tag">Affiliate</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <span class="category"><?php echo htmlspecialchars($related['category']); ?></span>
                                <h4 class="card-title">
                                    <a href="<?php echo BASE_URL; ?>/blog/<?php echo $related['slug']; ?>">
                                        <?php echo htmlspecialchars($related['title']); ?>
                                    </a>
                                </h4>
                                <p class="card-excerpt"><?php echo htmlspecialchars(substr($related['excerpt'], 0, 80)) . '...'; ?></p>
                                <div class="card-meta">
                                    <span class="date"><?php echo formatDate($related['published_at'] ?: $related['created_at']); ?></span>
                                    <a href="<?php echo BASE_URL; ?>/blog/<?php echo $related['slug']; ?>" class="read-more">
                                        Read More <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Comments Section Placeholder -->
    <section class="comments-section">
        <div class="container">
            <div class="comments-wrapper">
                <div class="section-header">
                    <span class="section-badge">
                        <i class="fas fa-comments me-2"></i>Discussion
                    </span>
                    <h2 class="section-title">Comments</h2>
                </div>
                
                <div class="comments-placeholder">
                    <div class="comments-icon">
                        <i class="far fa-comment-dots"></i>
                    </div>
                    <h4>Join the Conversation</h4>
                    <p>Comments are welcome! Share your thoughts and questions below.</p>
                    <a href="<?php echo BASE_URL; ?>/contact" class="btn-comment">
                        <i class="fas fa-paper-plane me-2"></i>Leave a Comment
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Blog Single Styles -->
    <style>
        /* CSS Variables - Using Site Color Scheme */
        :root {
            --primary-color: #f71735;
            --primary-dark: #d6142f;
            --secondary-color: #000000;
            --secondary-light: #1a1a1a;
            --secondary-dark: #000000;
            --accent-color: #2d2d2d;
            --light-color: #ffffff;
            --gray-dark: #333333;
            --gray-medium: #666666;
            --gray-light: #f5f5f5;
            --gray-lighter: #f8f8f8;
            --text-dark: #1a1a2e;
            --text-light: #555;
            --text-muted: #888;
            --bg-light: #f8fafc;
            --white: #ffffff;
            --shadow-sm: 0 4px 15px rgba(0, 0, 0, 0.06);
            --shadow-md: 0 10px 30px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 20px 60px rgba(0, 0, 0, 0.15);
            --radius-sm: 8px;
            --radius-md: 16px;
            --radius-lg: 24px;
            --radius-pill: 50px;
        }
        
        
        /* Blog Hero Section - Same as blog listing page */
        .blog-hero-section {
            position: relative;
            min-height: 35vh;
            display: flex;
            align-items: center;
            padding: 40px 0 30px;
            overflow: hidden;
            margin-top: 30px;
        }
        
        .hero-bg-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            background-color: #1a1a2e;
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
        
        /* Back Button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            color: #fff;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: var(--radius-pill);
            margin-bottom: 30px;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .back-btn:hover {
            background: var(--primary-color);
            color: #fff;
            transform: translateX(-5px);
            border-color: var(--primary-color);
        }
        
        /* Hero Meta */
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
        
        .affiliate-badge {
            background: #28a745;
            color: #fff;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Hero Title */
        .hero-title {
            font-size: clamp(1.5rem, 4vw, 2.5rem);
            font-weight: 700;
            color: #fff;
            margin-bottom: 12px;
            line-height: 1.2;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }
        
        /* Hero Excerpt */
        .hero-excerpt {
            font-size: 0.95rem;
            color: rgba(255, 255, 255, 0.85);
            line-height: 1.5;
            max-width: 600px;
            margin: 0 auto 20px;
        }
        
        /* Hero Meta Items */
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
            gap: 6px;
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.85rem;
        }
        
        .meta-item i {
            color: #f71735;
        }
        
        /* Share Section */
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
        
        /* Scroll Indicator */
        .scroll-indicator {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 5;
            animation: bounce 2s infinite;
        }
        
        .scroll-indicator i {
            color: rgba(255, 255, 255, 0.6);
            font-size: 1.5rem;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateX(-50%) translateY(0); }
            40% { transform: translateX(-50%) translateY(-10px); }
            60% { transform: translateX(-50%) translateY(-5px); }
        }
        
        /* Blog Content Section */
        .blog-content-section {
            padding: 80px 0;
            background: var(--white);
        }
        
        .content-wrapper {
            max-width: 800px;
            margin: 0 auto;
        }
        
        /* Tags */
        .blog-tags {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 2px solid #eee;
        }
        
        .blog-tags i {
            color: var(--primary-color);
            font-size: 1rem;
            margin-right: 5px;
        }
        
        .blog-tag {
            background: var(--bg-light);
            color: var(--text-light);
            padding: 8px 16px;
            border-radius: var(--radius-pill);
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid #eee;
        }
        
        .blog-tag:hover {
            background: var(--primary-color);
            color: #fff;
            border-color: var(--primary-color);
        }
        
        /* Blog Content */
        .blog-content {
            font-size: 1.15rem;
            line-height: 1.95;
            color: #444;
        }
        
        .blog-content h1,
        .blog-content h2,
        .blog-content h3,
        .blog-content h4,
        .blog-content h5,
        .blog-content h6 {
            color: var(--text-dark);
            font-weight: 700;
            margin-top: 45px;
            margin-bottom: 20px;
            line-height: 1.3;
        }
        
        .blog-content h2 { font-size: 2rem; }
        .blog-content h3 { font-size: 1.6rem; }
        .blog-content h4 { font-size: 1.3rem; }
        
        .blog-content p {
            margin-bottom: 25px;
        }
        
        .blog-content a {
            color: var(--primary-color);
            text-decoration: underline;
            font-weight: 500;
        }
        
        .blog-content a:hover {
            color: var(--primary-dark);
        }
        
        .blog-content ul,
        .blog-content ol {
            margin-bottom: 25px;
            padding-left: 30px;
        }
        
        .blog-content li {
            margin-bottom: 12px;
        }
        
        .blog-content blockquote {
            background: linear-gradient(135deg, #fff5f5 0%, #ffeaea 100%);
            border-left: 5px solid var(--primary-color);
            padding: 25px 30px;
            margin: 35px 0;
            border-radius: 0 var(--radius-md) var(--radius-md) 0;
            font-style: italic;
            color: #555;
            font-size: 1.1rem;
        }
        
        .blog-content blockquote::before {
            content: '"';
            font-size: 4rem;
            color: var(--primary-color);
            opacity: 0.3;
            line-height: 0;
            vertical-align: -20px;
            margin-right: 10px;
        }
        
        .blog-content img {
            border-radius: var(--radius-md);
            max-width: 100%;
            height: auto;
            margin: 30px 0;
            box-shadow: var(--shadow-md);
        }
        
        .blog-content code {
            background: #f0f0f0;
            padding: 2px 8px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            color: var(--primary-color);
        }
        
        .blog-content pre {
            background: #1a1a2e;
            color: #fff;
            padding: 25px;
            border-radius: var(--radius-md);
            overflow-x: auto;
            margin: 30px 0;
        }
        
        .blog-content pre code {
            background: none;
            color: inherit;
            padding: 0;
        }
        
        /* Affiliate Box */
        .affiliate-box {
            display: flex;
            align-items: center;
            gap: 25px;
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border: 2px solid #4caf50;
            border-radius: var(--radius-lg);
            padding: 30px;
            margin-top: 50px;
        }
        
        .affiliate-icon {
            width: 70px;
            height: 70px;
            background: #4caf50;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.8rem;
            flex-shrink: 0;
        }
        
        .affiliate-content {
            flex: 1;
        }
        
        .affiliate-content h5 {
            color: #2e7d32;
            font-weight: 700;
            margin-bottom: 5px;
            font-size: 1.3rem;
        }
        
        .affiliate-content p {
            color: #555;
            margin: 0;
        }
        
        .affiliate-action {
            text-align: center;
            flex-shrink: 0;
        }
        
        .btn-affiliate {
            background: #4caf50;
            color: #fff;
            padding: 14px 28px;
            border-radius: var(--radius-pill);
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .btn-affiliate:hover {
            background: #43a047;
            color: #fff;
            transform: translateY(-2px);
        }
        
        .affiliate-action small {
            display: block;
            margin-top: 8px;
            color: #666;
        }
        
        /* Enhanced Author Box */
        .author-box-enhanced {
            background: linear-gradient(135deg, #fff 0%, #f8fafc 100%);
            border-radius: var(--radius-lg);
            padding: 40px;
            margin-top: 60px;
            border: 1px solid #eee;
            box-shadow: var(--shadow-md);
        }
        
        .author-box-header {
            display: flex;
            gap: 30px;
            margin-bottom: 25px;
        }
        
        .author-img-large {
            border-radius: 50%;
            flex-shrink: 0;
            border: 4px solid var(--primary-red);
            box-shadow: var(--shadow-sm);
        }
        
        .author-info {
            flex: 1;
        }
        
        .author-label {
            display: inline-block;
            background: rgba(247, 23, 53, 0.1);
            color: var(--primary-color);
            padding: 4px 12px;
            border-radius: var(--radius-pill);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        
        .author-info h5 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 10px;
        }
        
        .author-info p {
            color: #666;
            font-size: 1rem;
            line-height: 1.7;
            margin-bottom: 15px;
        }
        
        .author-social {
            display: flex;
            gap: 12px;
        }
        
        .author-social a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--bg-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .author-social a:hover {
            background: var(--primary-color);
            color: #fff;
            transform: translateY(-3px);
        }
        
        .author-box-footer {
            text-align: center;
            padding-top: 25px;
            border-top: 1px solid #e0e0e0;
        }
        
        .btn-contact-author {
            display: inline-flex;
            align-items: center;
            background: var(--primary-color);
            color: #fff;
            padding: 12px 28px;
            border-radius: var(--radius-pill);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-contact-author:hover {
            background: var(--primary-dark);
            color: #fff;
            transform: translateY(-2px);
        }
        
        /* Navigation */
        .blog-navigation {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-top: 50px;
            padding-top: 35px;
            border-top: 2px solid #eee;
        }
        
        .nav-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 28px;
            background: var(--bg-light);
            border-radius: var(--radius-md);
            text-decoration: none;
            color: var(--text-light);
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .nav-btn:hover {
            background: var(--primary-color);
            color: #fff;
        }
        
        .nav-btn.next {
            margin-left: auto;
        }
        
        .nav-btn i {
            transition: transform 0.3s ease;
        }
        
        .nav-btn:hover i {
            transform: translateX(5px);
        }
        
        .nav-btn.prev:hover i {
            transform: translateX(-5px);
        }
        
        /* Related Section */
        .related-section {
            padding: 80px 0;
            background: var(--bg-light);
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-badge {
            display: inline-block;
            background: rgba(247, 23, 53, 0.1);
            color: var(--primary-color);
            padding: 10px 22px;
            border-radius: var(--radius-pill);
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .section-title {
            font-size: clamp(1.8rem, 3vw, 2.5rem);
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 10px;
        }
        
        .section-subtitle {
            color: #666;
            font-size: 1.1rem;
        }
        
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
        }
        
        .related-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: all 0.4s ease;
        }
        
        .related-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }
        
        .related-card .card-image {
            position: relative;
            height: 210px;
            overflow: hidden;
        }
        
        .related-card .card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .related-card:hover .card-image img {
            transform: scale(1.1);
        }
        
        .related-card .image-overlay {
            position: absolute;
            top: 15px;
            right: 15px;
        }
        
        .affiliate-tag {
            background: #28a745;
            color: #fff;
            padding: 5px 14px;
            border-radius: var(--radius-pill);
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .related-card .card-body {
            padding: 28px;
        }
        
        .related-card .category {
            display: inline-block;
            background: var(--primary-color);
            color: #fff;
            padding: 5px 14px;
            border-radius: var(--radius-pill);
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .related-card .card-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 12px;
            line-height: 1.4;
        }
        
        .related-card .card-title a {
            color: var(--text-dark);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .related-card .card-title a:hover {
            color: var(--primary-color);
        }
        
        .related-card .card-excerpt {
            color: #666;
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 18px;
        }
        
.related-card .card-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
        }
        
        .related-card .date {
            font-size: 0.85rem;
            color: #000000; /* Black text for visibility */
            font-weight: 600;
        }
        
        .related-card .read-more {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-color);
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            transition: gap 0.3s ease;
        }
        
        .related-card .read-more:hover {
            gap: 12px;
        }
        
        .empty-state-small {
            text-center: center;
            padding: 50px 20px;
        }
        
        .empty-state-small i {
            font-size: 3.5rem;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .empty-state-small p {
            color: #666;
            margin-bottom: 25px;
            font-size: 1.1rem;
        }
        
        .btn-view-all {
            display: inline-block;
            background: var(--primary-color);
            color: #fff;
            padding: 12px 28px;
            border-radius: var(--radius-pill);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-view-all:hover {
            background: var(--primary-dark);
            color: #fff;
        }
        
        /* Comments Section */
        .comments-section {
            padding: 80px 0;
            background: var(--white);
        }
        
        .comments-wrapper {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .comments-placeholder {
            text-align: center;
            padding: 60px 40px;
            background: var(--bg-light);
            border-radius: var(--radius-lg);
            border: 2px dashed #ddd;
        }
        
        .comments-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
        }
        
        .comments-icon i {
            font-size: 2rem;
            color: #fff;
        }
        
        .comments-placeholder h4 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 10px;
        }
        
        .comments-placeholder p {
            color: #666;
            font-size: 1.05rem;
            margin-bottom: 25px;
        }
        
        .btn-comment {
            display: inline-flex;
            align-items: center;
            background: var(--primary-color);
            color: #fff;
            padding: 14px 32px;
            border-radius: var(--radius-pill);
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-comment:hover {
            background: var(--primary-dark);
            color: #fff;
            transform: translateY(-2px);
        }
        
        /* Responsive Styles */
        @media (max-width: 992px) {
            .blog-hero-section {
                min-height: 60vh;
                padding: 100px 0 60px;
            }
            
            .hero-meta-items {
                gap: 20px;
            }
            
            .author-box-header {
                flex-direction: column;
                text-align: center;
            }
            
            .author-details {
                text-align: center;
            }
        }
        
        @media (max-width: 768px) {
            .blog-hero-section {
                min-height: auto;
                padding: 60px 0 30px;
            }
            
            .hero-title {
                font-size: 1.6rem;
            }
            
            .hero-excerpt {
                font-size: 0.95rem;
            }
            
            .hero-author {
                flex-direction: column;
            }
            
            .author-details {
                text-align: center;
            }
            
            .hero-meta-items {
                flex-direction: column;
                gap: 15px;
            }
            
            .share-section {
                flex-direction: column;
                gap: 15px;
            }
            
            .affiliate-box {
                flex-direction: column;
                text-align: center;
            }
            
            .author-box-enhanced {
                padding: 25px;
            }
            
            .author-box-header {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            
            .blog-navigation {
                flex-direction: column;
            }
            
            .nav-btn {
                width: 100%;
                justify-content: center;
            }
            
            .nav-btn.next {
                margin-left: 0;
            }
            
            .related-grid {
                grid-template-columns: 1fr;
            }
            
            .blog-content {
                font-size: 1.05rem;
            }
            
            .comments-placeholder {
                padding: 40px 20px;
            }
        }
        
        @media (max-width: 480px) {
            .hero-meta {
                flex-direction: column;
                gap: 10px;
            }
            
            .hero-meta-items {
                gap: 12px;
            }
            
            .share-buttons {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
        }
    </style>


