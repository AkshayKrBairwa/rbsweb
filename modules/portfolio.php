<?php
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/seo_helper.php';

function getAllPortfolio($active_only = true) {
    $db = getDB();
    $sql = "SELECT * FROM portfolio";
    
    if ($active_only) {
        $sql .= " WHERE is_active = 1";
    }
    
    $sql .= " ORDER BY title";
    
    $result = $db->query($sql);
    $items = [];
    
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    
    return $items;
}

function getPortfolioBySlug($slug) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM portfolio WHERE slug = ?");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function getPortfolioById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM portfolio WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function createPortfolio($data) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO portfolio (title, slug, description, full_description, image, category, tags, client_name, project_date, is_featured, is_active) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssssi", 
        $data['title'],
        $data['slug'],
        $data['description'],
        $data['full_description'],
        $data['image'],
        $data['category'],
        $data['tags'],
        $data['client_name'],
        $data['project_date'],
        $data['is_featured'],
        $data['is_active']
    );
    
    return $stmt->execute();
}

function updatePortfolio($id, $data) {
    $db = getDB();
    
    // Get existing image for potential deletion
    $old_image = null;
    if (isset($data['image']) && !empty($data['image'])) {
        $stmt = $db->prepare("SELECT image FROM portfolio WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $old_image = $row['image'] ?? null;
    }
    
    $stmt = $db->prepare("UPDATE portfolio SET 
                         title = ?, 
                         slug = ?, 
                         description = ?, 
                         full_description = ?, 
                         image = ?, 
                         category = ?, 
                         tags = ?, 
                         client_name = ?, 
                         project_date = ?, 
                         is_featured = ?, 
                         is_active = ?
                         WHERE id = ?");
    $stmt->bind_param("sssssssssssi", 
        $data['title'],
        $data['slug'],
        $data['description'],
        $data['full_description'],
        $data['image'],
        $data['category'],
        $data['tags'],
        $data['client_name'],
        $data['project_date'],
        $data['is_featured'],
        $data['is_active'],
        $id
    );
    
    $success = $stmt->execute();
    
    // Delete old image if new image is uploaded and old image exists
    if ($success && !empty($data['image']) && !empty($old_image) && $old_image !== $data['image']) {
        deletePortfolioImage($old_image);
    }
    
    return $success;
}

function deletePortfolio($id) {
    $db = getDB();
    
    // Get image and slug BEFORE deleting
    $stmt = $db->prepare("SELECT image, slug FROM portfolio WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $image = '';
    $slug = '';
    if ($row = $result->fetch_assoc()) {
        $image = $row['image'];
        $slug = $row['slug'];
    }
    $stmt->close();
    
    // Delete portfolio from DB
    $stmt = $db->prepare("DELETE FROM portfolio WHERE id = ?");
    $stmt->bind_param("i", $id);
    $success = $stmt->execute();
    $stmt->close();
    
    // SEO data is managed independently; do not delete SEO entries when a portfolio item is removed.
    // This allows SEO data to remain for reference or be managed separately.
    
    // Delete image file if exists
    if ($success && !empty($image)) {
        deletePortfolioImage($image);
    }
    
    return $success;
}

/**
 * Delete portfolio image file from directory
 */
function deletePortfolioImage($image) {
    if (empty($image)) {
        return false;
    }
    
    $path = UPLOAD_PATH . 'portfolio/' . ltrim($image, '/');
    if (file_exists($path)) {
        @unlink($path);
        return true;
    }
    
    return false;
}

/**
 * Get portfolio image URL
 */
function getPortfolioImageUrl($image) {
    if (empty($image)) {
        return null;
    }
    
    if (filter_var($image, FILTER_VALIDATE_URL)) {
        return $image;
    }
    
    $portfolioPath = UPLOAD_PATH . 'portfolio/' . ltrim($image, '/');
    if (file_exists($portfolioPath)) {
        return UPLOAD_URL . 'portfolio/' . ltrim($image, '/');
    }
    
    return null;
}

function getPortfolioCategories() {
    $db = getDB();
    $result = $db->query("SELECT DISTINCT category FROM portfolio WHERE category IS NOT NULL AND category != '' ORDER BY category");
    $categories = [];
    
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row['category'];
    }
    
    return $categories;
}

/**
 * Get SEO data for a portfolio item from centralized seo_data table
 * Uses the new seo_helper functions
 */
function getPortfolioSEO($portfolio_id) {
    $portfolio = getPortfolioById($portfolio_id);
    if (!$portfolio) return null;
    return getSEOByEntity('portfolio', $portfolio_id, $portfolio['slug']);
}

/**
 * Get portfolio SEO data by slug from seo_data table
 */
function getPortfolioSEOBySlug($slug) {
    return getSEODataBySlug('portfolio/' . $slug);
}

?>
