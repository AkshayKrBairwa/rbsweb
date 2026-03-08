<?php
require_once __DIR__ . '/../app/config.php';

/**
 * Validate FAQ data before create/update
 */
function validateFAQData($data, $is_update = false) {
    $errors = [];
    
    // Required fields validation
    if (empty(trim($data['question'] ?? ''))) {
        $errors['question'] = 'Question is required';
    }
    
    if (empty(trim($data['answer'] ?? ''))) {
        $errors['answer'] = 'Answer is required';
    }
    
    if (empty(trim($data['category'] ?? ''))) {
        $errors['category'] = 'Category is required';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

function getAllFAQs($active_only = true) {
    $db = getDB();
    $sql = "SELECT * FROM faqs";
    
    if ($active_only) {
        $sql .= " WHERE is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, created_at";
    
    $result = $db->query($sql);
    $faqs = [];
    
    while ($row = $result->fetch_assoc()) {
        $faqs[] = $row;
    }
    
    return $faqs;
}

function getFAQById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM faqs WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function createFAQ($data) {
    // Validate data first
    $validation = validateFAQData($data, false);
    if (!$validation['valid']) {
        error_log('FAQ validation failed: ' . print_r($validation['errors'], true));
        return false;
    }
    
    $db = getDB();
    
    $question = trim($data['question']) ?? '';
    $answer = trim($data['answer']) ?? '';
    $category = trim($data['category']) ?? 'general';
    $display_order = intval($data['display_order'] ?? 0);
    $is_active = isset($data['is_active']) ? 1 : 0;
    $seo_title = trim($data['seo_title'] ?? '');
    $seo_description = trim($data['seo_description'] ?? '');
    $focus_keywords = trim($data['focus_keywords'] ?? '');
    
    $stmt = $db->prepare("INSERT INTO faqs (question, answer, category, display_order, is_active, seo_title, seo_description, focus_keywords) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssissss", 
        $question,
        $answer,
        $category,
        $display_order,
        $is_active,
        $seo_title,
        $seo_description,
        $focus_keywords
    );
    
    $result = $stmt->execute();
    $stmt->close();
    
    if ($result) {
        return $db->insert_id;
    }
    
    return false;
}

function updateFAQ($id, $data) {
    // Validate data first
    $validation = validateFAQData($data, true);
    if (!$validation['valid']) {
        error_log('FAQ validation failed: ' . print_r($validation['errors'], true));
        return false;
    }
    
    $db = getDB();
    
    // Check if FAQ exists
    $existing = getFAQById($id);
    if (!$existing) {
        error_log("FAQ with id=$id not found for update");
        return false;
    }
    
    $question = trim($data['question']) ?? '';
    $answer = trim($data['answer']) ?? '';
    $category = trim($data['category']) ?? 'general';
    $display_order = intval($data['display_order'] ?? 0);
    $is_active = isset($data['is_active']) ? 1 : 0;
    $seo_title = trim($data['seo_title'] ?? '');
    $seo_description = trim($data['seo_description'] ?? '');
    $focus_keywords = trim($data['focus_keywords'] ?? '');
    
    $stmt = $db->prepare("UPDATE faqs SET 
                         question = ?, 
                         answer = ?, 
                         category = ?, 
                         display_order = ?, 
                         is_active = ?,
                         seo_title = ?,
                         seo_description = ?,
                         focus_keywords = ?
                         WHERE id = ?");
    $stmt->bind_param("sssissssi", 
        $question,
        $answer,
        $category,
        $display_order,
        $is_active,
        $seo_title,
        $seo_description,
        $focus_keywords,
        $id
    );
    
    $success = $stmt->execute();
    $stmt->close();
    
    return $success;
}

function deleteFAQ($id) {
    $db = getDB();
    
    // First check if FAQ exists
    $existing = getFAQById($id);
    if (!$existing) {
        error_log("FAQ with id=$id not found for deletion");
        return false;
    }
    
    $stmt = $db->prepare("DELETE FROM faqs WHERE id = ?");
    $stmt->bind_param("i", $id);
    $success = $stmt->execute();
    $stmt->close();
    
    return $success;
}

function getFAQCategories() {
    $db = getDB();
    $result = $db->query("SELECT DISTINCT category FROM faqs WHERE category IS NOT NULL AND category != '' ORDER BY category");
    $categories = [];
    
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row['category'];
    }
    
    return $categories;
}

/**
 * Clean up FAQs with empty required fields (orphaned records)
 */
function cleanupOrphanFAQs() {
    $db = getDB();
    
    // Find FAQs missing required fields
    $stmt = $db->prepare("SELECT id FROM faqs WHERE question = '' OR answer = '' OR category = ''");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $deleted_count = 0;
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        
        $delete_stmt = $db->prepare("DELETE FROM faqs WHERE id = ?");
        $delete_stmt->bind_param("i", $id);
        $success = $delete_stmt->execute();
        $delete_stmt->close();
        
        if ($success) {
            $deleted_count++;
        }
    }
    $stmt->close();
    
    return $deleted_count;
}
?>
