<?php
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../modules/portfolio.php';

$portfolio_items = getAllPortfolio();
$categories = getPortfolioCategories();
?>
<!-- Portfolio Hero -->
<section class="home-hero position-relative overflow-hidden" id="portfolio" style="background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%); padding: clamp(70px, 8vh, 100px) 0 clamp(40px, 6vh, 60px) 0;">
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
                    <span class="text-uppercase fw-semibold" style="color:#f71735;letter-spacing:2px;opacity:0.85;font-size:0.85rem;">Our Work</span>
                </div>
                <h2 class="fw-bold mb-3" >Our Portfolio</h2>
                <p class="lead mb-4" >Discover our successful e-commerce projects and digital transformations.</p>
                <div class="d-flex flex-wrap gap-3 justify-content-center">
                    <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-primary btn-md px-4 shadow-sm">Start Your Project</a>
                    <a href="#portfolio-grid" class="btn btn-outline-danger btn-md px-4">View Projects</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Portfolio Grid -->
<?php if (!empty($portfolio_items)): ?>
<section class="section-padding" id="portfolio-grid" style="background:#fff;">
    <div class="container">
        <div class="section-title">
            <h2>Our Latest Projects</h2>
            <p class="lead">Explore our portfolio of successful e-commerce implementations</p>
        </div>
        
        <!-- Portfolio Filter -->
        <div class="portfolio-filter">
            <button class="filter-btn active" data-filter="all">All</button>
            <?php foreach ($categories as $category): ?>
                <button class="filter-btn" data-filter="<?php echo htmlspecialchars($category); ?>">
                    <?php echo ucwords(str_replace('-', ' ', htmlspecialchars($category))); ?>
                </button>
            <?php endforeach; ?>
        </div>
        
        <!-- Portfolio Items -->
        <div class="portfolio-grid" id="portfolio-container">
            <?php foreach ($portfolio_items as $item): 
                $achievements = json_decode($item['achievements'] ?? '[]', true);
                $tags = json_decode($item['tags'] ?? '[]', true);
                $client = $item['client_name'] ?? 'Confidential Client';
                $location = $item['location'] ?? 'Global';
                $timeline = $item['timeline'] ?? 'Ongoing';
            ?>
                <div class="portfolio-card-wrapper" 
                     data-category="<?php echo htmlspecialchars($item['category']); ?>">
                    <div class="portfolio-card">
                        <div class="card-image">
                            <img src="<?php echo !empty($item['image']) ? UPLOAD_URL . 'portfolio/' . $item['image'] : 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80'; ?>" 
                                 alt="<?php echo htmlspecialchars($item['title']); ?>"
                                 class="card-img">
                            <div class="card-overlay">
                                <div class="overlay-content">
                                    <span class="overlay-category"><?php echo ucfirst(htmlspecialchars($item['category'])); ?></span>
                                    <h4 class="overlay-title"><?php echo htmlspecialchars($item['title']); ?></h4>
                                    <a href="<?php echo BASE_URL; ?>/portfolio/<?php echo $item['slug']; ?>" class="overlay-btn">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="card-header">
                                <div class="client-info">
                                    <div class="client-icon">
                                        <i class="fas fa-building"></i>
                                    </div>
                                    <div class="client-details">
                                        <span class="client-name"><?php echo htmlspecialchars($client); ?></span>
                                        <span class="client-location">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?php echo htmlspecialchars($location); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <h3 class="card-title">
                                <a href="<?php echo BASE_URL; ?>/portfolio/<?php echo $item['slug']; ?>">
                                    <?php echo htmlspecialchars($item['title']); ?>
                                </a>
                            </h3>
                            <p class="card-description"><?php echo htmlspecialchars($item['description']); ?></p>
                            
                            <?php if (!empty($achievements) && is_array($achievements)): ?>
                                <div class="achievements-section">
                                    <h6 class="achievements-title">
                                        <i class="fas fa-chart-line"></i>
                                        Key Results
                                    </h6>
                                    <ul class="achievements-list">
                                        <?php foreach (array_slice($achievements, 0, 2) as $achievement): ?>
                                            <li>
                                                <i class="fas fa-check-circle"></i>
                                                <span><?php echo htmlspecialchars($achievement); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($tags) && is_array($tags)): ?>
                                <div class="card-tags">
                                    <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                                        <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-footer">
                                <div class="timeline">
                                    <i class="far fa-clock"></i>
                                    <span><?php echo htmlspecialchars($timeline); ?></span>
                                </div>
                                <a href="<?php echo BASE_URL; ?>/portfolio/<?php echo $item['slug']; ?>" class="read-more">
                                    <span>Details</span>
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- Empty State -->
            <div class="empty-state <?php echo empty($portfolio_items) ? '' : 'd-none'; ?>" id="no-results">
                <div class="empty-icon">
                    <i class="fas fa-folder-open"></i>
                </div>
                <h3>No Projects Found</h3>
                <p>No portfolio items available at the moment.</p>
                <button class="btn btn-primary rounded-pill" onclick="resetFilters()">
                    <i class="fas fa-redo"></i>
                    Reset Filters
                </button>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
