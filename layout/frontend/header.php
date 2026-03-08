<?php
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../modules/settings.php';

// Cache menu items to avoid multiple database queries
static $header_menu = null;
if ($header_menu === null) {
    $header_menu = getMenuItems('header');
}

// Get website logo
$site_logo = getWebsiteLogoUrl();
?>
<!-- Header & Navigation -->
<header id="header" class="shadow-sm" aria-label="Main navigation">
    <nav class="navbar navbar-expand-lg py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?php echo BASE_URL; ?>/" style="min-width:0;" aria-label="Home">
                <img src="<?php echo htmlspecialchars($site_logo); ?>" alt="Logo" class="img-fluid" style="max-height:60px;max-width:180px;" loading="lazy" width="180" height="60">
            </a>
            
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="Toggle navigation" aria-expanded="false">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2" role="menubar">
                    <?php foreach ($header_menu as $menu_item): ?>
                        <?php if (empty($menu_item['children'])): ?>
                            <li class="nav-item" role="none">
                                <a class="nav-link px-3 <?php echo (getCurrentPageSlug() == trim($menu_item['url'], '/')) ? 'active' : ''; ?>" 
                                   href="<?php echo $menu_item['url']; ?>" role="menuitem"
                                   <?php echo (getCurrentPageSlug() == trim($menu_item['url'], '/')) ? 'aria-current="page"' : ''; ?>>
                                    <?php echo htmlspecialchars($menu_item['title']); ?>
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item dropdown" role="none">
                                <div class="d-flex align-items-center">
                                    <a class="nav-link px-3 flex-grow-1 d-none d-lg-block dropdown-toggle" 
                                       href="javascript:void(0)" role="menuitem" aria-haspopup="true" aria-expanded="false">
                                        <?php echo htmlspecialchars($menu_item['title']); ?>
                                    </a>
                                    <a class="nav-link px-3 flex-grow-1 d-lg-none" 
                                       href="<?php echo $menu_item['url'] ?: 'javascript:void(0)'; ?>" role="menuitem">
                                        <?php echo htmlspecialchars($menu_item['title']); ?>
                                    </a>
                                    <button class="mobile-submenu-toggle d-lg-none border-0 bg-transparent px-2" 
                                            type="button" aria-label="Toggle submenu for <?php echo htmlspecialchars($menu_item['title']); ?>">
                                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <ul class="dropdown-menu dropdown-menu-mobile shadow rounded-4 border-0" role="menu" aria-label="<?php echo htmlspecialchars($menu_item['title']); ?> submenu">
                                    <?php foreach ($menu_item['children'] as $child): ?>
                                        <li role="none">
                                            <a class="dropdown-item py-2 px-4" href="<?php echo $child['url']; ?>" role="menuitem">
                                                <?php echo htmlspecialchars($child['title']); ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <li class="nav-item ms-lg-3 mt-3 mt-lg-0" role="none">
                        <a class="btn btn-primary px-4 py-2 rounded-pill fw-semibold shadow-sm" 
                           href="<?php echo BASE_URL; ?>/contact" role="menuitem">Contact Us</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</header>
