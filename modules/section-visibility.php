<?php
require_once __DIR__ . '/../app/config.php';

/**
 * Get all service page sections with their visibility status
 */
function getServicePageSections() {
    $default_sections = [
        'hero' => 'Hero Section',
        'grid_items' => 'Grid Items Section',
        'features' => 'Key Features Section',
        'benefits' => 'Benefits Section',
        'process' => 'Process Section',
        'more_services' => 'More Services Section',
        'service_hero' => 'Service Hero Section',
        'service_details' => 'Service Details Section',
        'faqs' => 'FAQs Section',
        'testimonials' => 'Testimonials Section',
        'cta' => 'Call to Action Section'
    ];
    
    $sections = [];
    foreach ($default_sections as $key => $label) {
        $sections[$key] = [
            'key' => $key,
            'label' => $label,
            'enabled' => getSectionVisibility($key)
        ];
    }
    
    return $sections;
}

/**
 * Get section visibility status
 */
function getSectionVisibility($section_key) {
    $db = getDB();
    $key = 'section_' . $section_key . '_visible';
    
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row['setting_value'] === '1';
    }
    
    // Default to visible if not set
    return true;
}

/**
 * Set section visibility
 */
function setSectionVisibility($section_key, $visible) {
    $db = getDB();
    $key = 'section_' . $section_key . '_visible';
    $value = $visible ? '1' : '0';
    
    // Check if exists
    $stmt = $db->prepare("SELECT id FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->bind_param("ss", $value, $key);
    } else {
        $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, setting_group) VALUES (?, ?, 'sections')");
        $stmt->bind_param("ss", $key, $value);
    }
    
    return $stmt->execute();
}

/**
 * Initialize default section visibility
 * Only creates settings if none exist in database
 */
function initSectionVisibility() {
    $db = getDB();
    
    // Check if any section settings exist
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM settings WHERE setting_key LIKE 'section_%_visible'");
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    // Only initialize if no settings exist
    if ($row['count'] == 0) {
        $default_sections = [
            'hero' => true,
            'grid_items' => true,
            'features' => true,
            'benefits' => true,
            'process' => true,
            'more_services' => true,
            'service_hero' => true,
            'service_details' => true,
            'faqs' => true,
            'testimonials' => true,
            'cta' => true
        ];
        
        foreach ($default_sections as $key => $visible) {
            setSectionVisibility($key, $visible);
        }
    }
}

// Initialize defaults on first run only
initSectionVisibility();
