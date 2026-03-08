<?php
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/seo_helper.php';

// Clear OPcache for development
if (function_exists('opcache_reset')) {
    opcache_reset();
}

function getAllBlogs($published_only = true, $limit = null, $search_query = null) {
    $db = getDB();
    $sql = "SELECT * FROM blogs";
    $params = [];
    $types = '';

    $where_clauses = [];
    if ($published_only) {
        $where_clauses[] = "is_published = 1";
    }

    if ($search_query) {
        $where_clauses[] = "(title LIKE ? OR content LIKE ? OR category LIKE ?)";
        $search_param = "%" . $search_query . "%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= 'sss';
    }

    if (!empty($where_clauses)) {
        $sql .= " WHERE " . implode(' AND ', $where_clauses);
    }
    
      $sql .= " ORDER BY published_at DESC, created_at DESC";
    //  $sql .=" ORDER BY id ASC";
    
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }

    $stmt = $db->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $blogs = [];
    
    while ($row = $result->fetch_assoc()) {
        $blogs[] = $row;
    }
    
    return $blogs;
}

function getBlogBySlug($slug) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM blogs WHERE slug = ?");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function getBlogById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM blogs WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function createBlog($data) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO blogs (title, slug, excerpt, content, featured_image, category, tags, author, read_time, is_published, published_at) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        error_log("Prepare error: " . $db->error);
        return false;
    }
    
    $stmt->bind_param("ssssssssssi", 
        $data['title'],
        $data['slug'],
        $data['excerpt'],
        $data['content'],
        $data['featured_image'],
        $data['category'],
        $data['tags'],
        $data['author'],
        $data['read_time'],
        $data['is_published'],
        $data['published_at']
    );
    
    if (!$stmt->execute()) {
        error_log("Execute error: " . $stmt->error);
        return false;
    }
    
    return true;
}

function updateBlog($id, $data) {
    $db = getDB();
    
    // Get existing featured_image for potential deletion
    $old_featured_image = null;
    if (isset($data['featured_image']) && !empty($data['featured_image'])) {
        $stmt = $db->prepare("SELECT featured_image FROM blogs WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $old_featured_image = $row['featured_image'] ?? null;
    }
    
    $stmt = $db->prepare("UPDATE blogs SET 
                         title = ?, 
                         slug = ?, 
                         excerpt = ?, 
                         content = ?, 
                         featured_image = ?, 
                         category = ?, 
                         tags = ?, 
                         author = ?, 
                         read_time = ?, 
                         is_published = ?, 
                         published_at = ? 
                         WHERE id = ?");
    
    if (!$stmt) {
        error_log("Prepare error: " . $db->error);
        return false;
    }
    
    $stmt->bind_param("sssssssssssi", 
        $data['title'],
        $data['slug'],
        $data['excerpt'],
        $data['content'],
        $data['featured_image'],
        $data['category'],
        $data['tags'],
        $data['author'],
        $data['read_time'],
        $data['is_published'],
        $data['published_at'],
        $id
    );
    
    if (!$stmt->execute()) {
        error_log("Execute error: " . $stmt->error);
        return false;
    }
    
    // Delete old featured image if new image is uploaded and old image exists
    if (!empty($data['featured_image']) && !empty($old_featured_image) && $old_featured_image !== $data['featured_image']) {
        deleteBlogFeaturedImage($old_featured_image);
    }
    
    return true;
}

function deleteBlog($id) {
    $db = getDB();
    
    // Get featured_image before deleting (for file deletion)
    $stmt = $db->prepare("SELECT featured_image FROM blogs WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $featured_image = '';
    if ($row = $result->fetch_assoc()) {
        $featured_image = $row['featured_image'];
    }
    $stmt->close();
    
    // Note: SEO data is now managed independently - it is NOT deleted when blog is deleted
    // SEO data should be managed separately through the SEO management section
    
    // Delete from DB
    $stmt = $db->prepare("DELETE FROM blogs WHERE id = ?");
    $stmt->bind_param("i", $id);
    $success = $stmt->execute();
    $stmt->close();
    
    // Delete featured image file if exists
    if ($success && !empty($featured_image)) {
        deleteBlogFeaturedImage($featured_image);
    }
    
    return $success;
}

/**
 * Delete blog featured image file from directory
 */
function deleteBlogFeaturedImage($image) {
    if (empty($image)) {
        return false;
    }
    
    $path = UPLOAD_PATH . 'blogs/' . ltrim($image, '/');
    if (file_exists($path)) {
        @unlink($path);
        return true;
    }
    
    return false;
}

/**
 * Get blog featured image URL
 */
function getBlogFeaturedImageUrl($image) {
    if (empty($image)) {
        return null;
    }
    
    if (filter_var($image, FILTER_VALIDATE_URL)) {
        return $image;
    }
    
    $blogPath = UPLOAD_PATH . 'blogs/' . ltrim($image, '/');
    if (file_exists($blogPath)) {
        return UPLOAD_URL . 'blogs/' . ltrim($image, '/');
    }
    
    return null;
}

function getBlogCategories() {
    $db = getDB();
    $result = $db->query("SELECT DISTINCT category FROM blogs WHERE category IS NOT NULL AND category != '' ORDER BY category");
    $categories = [];
    
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row['category'];
    }
    
    return $categories;
}

/**
 * Get SEO data for a blog from centralized seo_data table
 * Uses the new seo_helper functions
 */
function getBlogSEO($blog_id) {
    $blog = getBlogById($blog_id);
    if (!$blog) return null;
    return getSEOByEntity('blog', $blog_id, $blog['slug']);
}

/**
 * Get blog SEO data by slug from seo_data table
 */
function getBlogSEOBySlug($slug) {
    return getSEODataBySlug('blog/' . $slug);
}

function getRelatedBlogs($current_blog_id, $category, $limit = 3) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM blogs WHERE id != ? AND category = ? AND is_published = 1 ORDER BY published_at DESC LIMIT ?");
    $stmt->bind_param("isi", $current_blog_id, $category, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $blogs = [];
    while ($row = $result->fetch_assoc()) {
        $blogs[] = $row;
    }
    
    return $blogs;
}

function incrementBlogViews($id) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE blogs SET views = views + 1 WHERE id = ?");
    $stmt->bind_param("i", $id);
    return $stmt->execute();
}
?>
