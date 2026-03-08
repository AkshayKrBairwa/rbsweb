<?php
require_once __DIR__ . '/../app/config.php';

// Get all vacancies
function getAllVacancies($active_only = true) {
    $db = getDB();
    $sql = "SELECT * FROM vacancies";
    
    if ($active_only) {
        $sql .= " WHERE is_active = 1";
    }
    
    $sql .= " ORDER BY display_order, created_at DESC";
    
    $result = $db->query($sql);
    $vacancies = [];
    
    while ($row = $result->fetch_assoc()) {
        $vacancies[] = $row;
    }
    
    return $vacancies;
}

// Get vacancy by ID
function getVacancyById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM vacancies WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// Get vacancy by slug
function getVacancyBySlug($slug) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM vacancies WHERE slug = ? AND is_active = 1");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// Create vacancy
function createVacancy($data) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO vacancies (title, slug, department, location, employment_type, description, requirements, responsibilities, salary_range, benefits, how_to_apply, display_order, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
    $is_active = isset($data['is_active']) ? 1 : 0;
    $display_order = intval($data['display_order'] ?? 0);
    
    $stmt->bind_param("sssssssssiii", 
        $data['title'],
        $data['slug'],
        $data['department'],
        $data['location'],
        $data['employment_type'],
        $data['description'],
        $data['requirements'],
        $data['responsibilities'],
        $data['salary_range'],
        $data['benefits'],
        $data['how_to_apply'],
        $display_order,
        $is_active
    );
    
    return $stmt->execute();
}

// Update vacancy
function updateVacancy($id, $data) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE vacancies SET title = ?, slug = ?, department = ?, location = ?, employment_type = ?, description = ?, requirements = ?, responsibilities = ?, salary_range = ?, benefits = ?, how_to_apply = ?, display_order = ?, is_active = ? WHERE id = ?");
    
    $is_active = isset($data['is_active']) ? 1 : 0;
    $display_order = intval($data['display_order'] ?? 0);
    
    $stmt->bind_param("sssssssssssiii", 
        $data['title'],
        $data['slug'],
        $data['department'],
        $data['location'],
        $data['employment_type'],
        $data['description'],
        $data['requirements'],
        $data['responsibilities'],
        $data['salary_range'],
        $data['benefits'],
        $data['how_to_apply'],
        $display_order,
        $is_active,
        $id
    );
    
    return $stmt->execute();
}

// Delete vacancy
function deleteVacancy($id) {
    $db = getDB();
    
    // Get slug before deleting
    $stmt = $db->prepare("SELECT slug FROM vacancies WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $slug = '';
    if ($row = $result->fetch_assoc()) {
        $slug = $row['slug'];
    }
    $stmt->close();
    
    // Delete SEO data for this vacancy
    if (!empty($slug)) {
        $page_slug = 'careers/' . $slug;
        $seo_stmt = $db->prepare("DELETE FROM seo_data WHERE page_slug = ?");
        $seo_stmt->bind_param("s", $page_slug);
        $seo_stmt->execute();
        $seo_stmt->close();
    }
    
    $stmt = $db->prepare("DELETE FROM vacancies WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    return $stmt->execute();
}

// Get all resumes/applications
function getAllResumes($vacancy_id = null, $status = null) {
    $db = getDB();
    $sql = "SELECT r.*, v.title as vacancy_title FROM resumes r LEFT JOIN vacancies v ON r.vacancy_id = v.id WHERE 1=1";
    
    $params = [];
    $types = "";
    
    if ($vacancy_id) {
        $sql .= " AND r.vacancy_id = ?";
        $params[] = $vacancy_id;
        $types .= "i";
    }
    
    if ($status) {
        $sql .= " AND r.status = ?";
        $params[] = $status;
        $types .= "s";
    }
    
    $sql .= " ORDER BY r.created_at DESC";
    
    if (!empty($params)) {
        $stmt = $db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $db->query($sql);
    }
    
    $resumes = [];
    while ($row = $result->fetch_assoc()) {
        $resumes[] = $row;
    }
    
    return $resumes;
}

// Get resume by ID
function getResumeById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT r.*, v.title as vacancy_title FROM resumes r LEFT JOIN vacancies v ON r.vacancy_id = v.id WHERE r.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// Update resume status
function updateResumeStatus($id, $status) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE resumes SET status = ?, reviewed_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    
    return $stmt->execute();
}

// Delete resume
function deleteResume($id) {
    $db = getDB();
    
    // Get resume to delete file
    $resume = getResumeById($id);
    if ($resume && !empty($resume['resume_file'])) {
        $file_path = __DIR__ . '/../assets/uploads/resumes/' . $resume['resume_file'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    $stmt = $db->prepare("DELETE FROM resumes WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    return $stmt->execute();
}

// Submit job application
function submitApplication($data, $file) {
    $db = getDB();
    
    // Handle file upload
    $resume_file = '';
    if (!empty($file['name'])) {
        $upload_dir = __DIR__ . '/../assets/uploads/resumes/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['pdf', 'doc', 'docx'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = 'resume_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                $resume_file = $new_filename;
            }
        }
    }
    
    $stmt = $db->prepare("INSERT INTO resumes (vacancy_id, full_name, email, phone, linkedin_url, portfolio_url, cover_letter, resume_file, ip_address, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', NOW())");
    
    $vacancy_id = intval($data['vacancy_id']);
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    
    $stmt->bind_param("issssssss", 
        $vacancy_id,
        $data['full_name'],
        $data['email'],
        $data['phone'],
        $data['linkedin_url'],
        $data['portfolio_url'],
        $data['cover_letter'],
        $resume_file,
        $ip_address
    );
    
    return $stmt->execute();
}

// Get resume count by status
function getResumeCountByStatus($status) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM resumes WHERE status = ?");
    $stmt->bind_param("s", $status);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc()['count'];
}

// Get total resume count
function getTotalResumeCount() {
    $db = getDB();
    $result = $db->query("SELECT COUNT(*) as count FROM resumes");
    
    return $result->fetch_assoc()['count'];
}
