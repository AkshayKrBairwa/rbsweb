<?php
/**
 * SEO Helper Functions
 * Reusable functions for managing SEO data in the centralized seo_data table
 */

require_once 'config.php';

/**
 * Save SEO data to the centralized seo_data table
 * 
 * @param string $page_slug The page slug (e.g., 'services/web-design', 'blog/my-post')
 * @param array $seo_data Array containing SEO fields
 * @param string $page_type Optional page type: 'home', 'service', 'portfolio', 'blog', 'page', 'category', 'static'
 * @return bool Success status
 */
function saveSEOData($page_slug, $seo_data, $page_type = 'page') {
    $db = getDB();
    
    // Clean the page_slug
    $page_slug = trim($page_slug, '/');
    
    // Check if SEO record already exists
    $stmt = $db->prepare("SELECT id FROM seo_data WHERE page_slug = ?");
    $stmt->bind_param("s", $page_slug);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result->fetch_assoc();
    $stmt->close();
    
    // Build SEO data array with defaults
    $data = [
        'page_slug' => $page_slug,
        'page_type' => $page_type,
        'page_title' => $seo_data['page_title'] ?? $seo_data['meta_title'] ?? '',
        'meta_description' => $seo_data['meta_description'] ?? '',
        'meta_keywords' => $seo_data['meta_keywords'] ?? $seo_data['focus_keywords'] ?? '',
        'canonical_url' => $seo_data['canonical_url'] ?? '',
        'robots_index' => $seo_data['robots_index'] ?? 'index',
        'robots_follow' => $seo_data['robots_follow'] ?? 'follow',
        'og_title' => $seo_data['og_title'] ?? $seo_data['page_title'] ?? $seo_data['meta_title'] ?? '',
        'og_description' => $seo_data['og_description'] ?? $seo_data['meta_description'] ?? '',
        'og_image' => $seo_data['og_image'] ?? '',
        'h1_tag' => $seo_data['h1_tag'] ?? '',
        'breadcrumb_title' => $seo_data['breadcrumb_title'] ?? ''
    ];
    
    if ($existing) {
        // Update existing record
        $sql = "UPDATE seo_data SET 
            page_type = ?,
            page_title = ?, 
            meta_description = ?, 
            meta_keywords = ?, 
            canonical_url = ?, 
            robots_index = ?, 
            robots_follow = ?, 
            og_title = ?, 
            og_description = ?, 
            og_image = ?,
            h1_tag = ?, 
            breadcrumb_title = ?
            WHERE page_slug = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param("sssssssssssss",
            $data['page_type'],
            $data['page_title'],
            $data['meta_description'],
            $data['meta_keywords'],
            $data['canonical_url'],
            $data['robots_index'],
            $data['robots_follow'],
            $data['og_title'],
            $data['og_description'],
            $data['og_image'],
            $data['h1_tag'],
            $data['breadcrumb_title'],
            $data['page_slug']
        );
    } else {
        // Insert new record
        $sql = "INSERT INTO seo_data 
            (page_slug, page_type, page_title, meta_description, meta_keywords, canonical_url, 
             robots_index, robots_follow, og_title, og_description, og_image, h1_tag, breadcrumb_title) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param("sssssssssssss",
            $data['page_slug'],
            $data['page_type'],
            $data['page_title'],
            $data['meta_description'],
            $data['meta_keywords'],
            $data['canonical_url'],
            $data['robots_index'],
            $data['robots_follow'],
            $data['og_title'],
            $data['og_description'],
            $data['og_image'],
            $data['h1_tag'],
            $data['breadcrumb_title']
        );
    }
    
    return $stmt->execute();
}

/**
 * Get SEO data from seo_data table by page_slug
 * 
 * @param string $page_slug The page slug
 * @return array|null SEO data array or null if not found
 */
function getSEODataBySlug($page_slug) {
    $db = getDB();
    $page_slug = trim($page_slug, '/');
    
    $stmt = $db->prepare("SELECT * FROM seo_data WHERE page_slug = ? AND is_active = 1");
    $stmt->bind_param("s", $page_slug);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

/**
 * Get SEO data by entity type and ID
 * 
 * @param string $entity_type Type: 'service', 'portfolio', 'blog'
 * @param int $entity_id The entity ID
 * @param string $entity_slug The entity slug
 * @return array|null SEO data or null
 */
function getSEOByEntity($entity_type, $entity_id, $entity_slug) {
    $db = getDB();
    
    // Map entity types to page slugs
    $prefixes = [
        'service' => 'services/',
        'portfolio' => 'portfolio/',
        'blog' => 'blog/',
        'page' => ''
    ];
    
    $prefix = $prefixes[$entity_type] ?? '';
    $page_slug = $prefix . $entity_slug;
    
    return getSEODataBySlug($page_slug);
}

/**
 * Delete SEO data from seo_data table
 * 
 * @param string $page_slug The page slug to delete
 * @return bool Success status
 */
function deleteSEOData($page_slug) {
    $db = getDB();
    $page_slug = trim($page_slug, '/');
    
    $stmt = $db->prepare("DELETE FROM seo_data WHERE page_slug = ?");
    $stmt->bind_param("s", $page_slug);
    return $stmt->execute();
}

/**
 * Get all SEO records with pagination
 * 
 * @param int $limit Number of records to return
 * @param int $offset Offset for pagination
 * @param string $page_type Optional filter by page type
 * @return array Array of SEO records
 */
function getAllSEOData($limit = 50, $offset = 0, $page_type = null) {
    $db = getDB();
    
    if ($page_type) {
        $stmt = $db->prepare("SELECT * FROM seo_data WHERE page_type = ? ORDER BY page_slug LIMIT ? OFFSET ?");
        $stmt->bind_param("sii", $page_type, $limit, $offset);
    } else {
        $stmt = $db->prepare("SELECT * FROM seo_data ORDER BY page_slug LIMIT ? OFFSET ?");
        $stmt->bind_param("ii", $limit, $offset);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $records = [];
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
    
    return $records;
}

/**
 * Count total SEO records
 * 
 * @param string $page_type Optional filter by page type
 * @return int Total count
 */
function countSEOData($page_type = null) {
    $db = getDB();

    if ($page_type) {
        // Use prepared statement when filtering by page_type
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM seo_data WHERE page_type = ?");
        $stmt->bind_param("s", $page_type);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        // No filter: simple direct query returns mysqli_result
        $result = $db->query("SELECT COUNT(*) as total FROM seo_data");
    }

    if (!$result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return $row['total'] ?? 0;
}

/**
 * Search SEO records by page_slug or meta fields
 * 
 * @param string $search Search term
 * @return array Matching records
 */
function searchSEOData($search) {
    $db = getDB();
    $search = "%{$search}%";
    
    $stmt = $db->prepare("
        SELECT * FROM seo_data 
        WHERE page_slug LIKE ? 
           OR page_title LIKE ? 
           OR meta_description LIKE ? 
           OR meta_keywords LIKE ?
        ORDER BY page_slug
        LIMIT 50
    ");
    $stmt->bind_param("ssss", $search, $search, $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $records = [];
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
    
    return $records;
}

/**
 * Get SEO data for sitemap generation
 * 
 * @param string $page_type Optional filter by page type
 * @param bool $active_only Only return active records
 * @return array Records suitable for sitemap
 */
function getSEOForSitemap($page_type = null, $active_only = true) {
    $db = getDB();
    
    $sql = "SELECT page_slug, updated_at, changefreq, priority FROM seo_data WHERE 1=1";
    
    if ($active_only) {
        $sql .= " AND is_active = 1";
    }
    
    if ($page_type) {
        $sql .= " AND page_type = '" . $db->real_escape_string($page_type) . "'";
    }
    
    $sql .= " ORDER BY page_slug";
    
    $result = $db->query($sql);
    
    $records = [];
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
    
    return $records;
}

/**
 * Toggle SEO record active status
 * 
 * @param string $page_slug The page slug
 * @param bool $is_active Active status to set
 * @return bool Success status
 */
function toggleSEOActive($page_slug, $is_active = true) {
    $db = getDB();
    $page_slug = trim($page_slug, '/');
    
    $stmt = $db->prepare("UPDATE seo_data SET is_active = ? WHERE page_slug = ?");
    $stmt->bind_param("is", $is_active, $page_slug);
    return $stmt->execute();
}

/**
 * Bulk update SEO records
 * 
 * @param array $records Array of records with page_slug and fields to update
 * @return int Number of records updated
 */
function bulkUpdateSEO($records) {
    $updated = 0;
    
    foreach ($records as $record) {
        if (isset($record['page_slug'])) {
            $page_slug = $record['page_slug'];
            unset($record['page_slug']);
            
            if (!empty($record) && saveSEOData($page_slug, $record)) {
                $updated++;
            }
        }
    }
    
    return $updated;
}

/**
 * Get SEO suggestions based on entity title
 * 
 * @param string $title Entity title
 * @param string $description Entity description
 * @return array Suggested SEO values
 */
function getSEOSuggestions($title, $description = '') {
    $suggestions = [
        'page_title' => $title . ' | ' . getSetting('site_title'),
        'meta_description' => substr($description, 0, 160),
        'og_title' => $title,
        'og_description' => substr($description, 0, 200),
        'h1_tag' => $title,
        'breadcrumb_title' => $title
    ];
    
    // Generate keywords from title (simple implementation)
    $words = explode(' ', strtolower($title));
    $words = array_filter($words, function($word) {
        return strlen($word) > 3;
    });
    $suggestions['meta_keywords'] = implode(', ', $words);
    
    return $suggestions;
}
