<?php
require_once 'config.php';

// Admin login function
function adminLogin($username, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, password, role, status FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Check if user is active
        if ($row['status'] != 1) {
            $_SESSION['login_error'] = 'Your account is inactive. Please contact the administrator.';
            return false;
        }
        
        // Verify password
        if (password_verify($password, $row['password'])) {
            $_SESSION['admin_id'] = $row['id'];
            $_SESSION['admin_username'] = $row['username'];
            $_SESSION['admin_role'] = $row['role'];
            
            // Update last login
            $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $updateStmt->bind_param("i", $row['id']);
            $updateStmt->execute();
            
            return true;
        }
    }
    
    return false;
}

// Admin logout function
function adminLogout() {
    session_destroy();
    redirect(BASE_URL . '/admin/login.php');
}

// Check admin access
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        redirect(ADMIN_URL . '/login.php');
    }
}

// Check if user is logged in - only declare if not already declared
if (!function_exists('isAdminLoggedIn')) {
    function isAdminLoggedIn() {
        return isset($_SESSION['admin_id']) && isset($_SESSION['admin_username']);
    }
}

// Get current admin user
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, email, full_name, role, last_login, created_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['admin_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// Check if current user is superadmin
function isSuperAdmin() {
    return isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin';
}

// Check if current user is admin or superadmin
function isAdmin() {
    return isset($_SESSION['admin_role']) && in_array($_SESSION['admin_role'], ['superadmin', 'admin']);
}

// Check if user has specific role
function hasRole($role) {
    return isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === $role;
}

// Require superadmin access
function requireSuperAdmin() {
    if (!isAdminLoggedIn()) {
        redirect(ADMIN_URL . '/login.php');
    }
    if (!isSuperAdmin()) {
        // Show access denied
        $_SESSION['error'] = 'Access denied. Superadmin privileges required.';
        redirect(ADMIN_URL . '/dashboard.php');
    }
}

// Require specific role access
function requireRole($requiredRole) {
    if (!isAdminLoggedIn()) {
        redirect(ADMIN_URL . '/login.php');
    }
    if (!hasRole($requiredRole)) {
        // Show access denied
        $_SESSION['error'] = 'Access denied. You do not have permission to access this resource.';
        redirect(ADMIN_URL . '/dashboard.php');
    }
}

// Get all admin users
function getAllAdminUsers() {
    $db = getDB();
    $result = $db->query("SELECT id, username, email, full_name, role, status, last_login, created_at FROM users ORDER BY id DESC");
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Get user by ID
function getUserById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, email, full_name, role, status, last_login, created_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Create new user
function createUser($data) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO users (username, password, email, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)");
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    $status = isset($data['status']) ? 1 : 0;
    $stmt->bind_param("sssssi", $data['username'], $hashedPassword, $data['email'], $data['full_name'], $data['role'], $status);
    return $stmt->execute();
}

// Update user
function updateUser($id, $data) {
    $db = getDB();
    
    if (!empty($data['password'])) {
        $stmt = $db->prepare("UPDATE users SET username = ?, password = ?, email = ?, full_name = ?, role = ?, status = ? WHERE id = ?");
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $status = isset($data['status']) && $data['status'] == 1 ? 1 : 0;
        $stmt->bind_param("sssssii", $data['username'], $hashedPassword, $data['email'], $data['full_name'], $data['role'], $status, $id);
    } else {
        $stmt = $db->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, role = ?, status = ? WHERE id = ?");
        $status = isset($data['status']) && $data['status'] == 1 ? 1 : 0;
        $stmt->bind_param("ssssii", $data['username'], $data['email'], $data['full_name'], $data['role'], $status, $id);
    }
    
    return $stmt->execute();
}

// Delete user
function deleteUser($id) {
    // Prevent deleting yourself
    if ($_SESSION['admin_id'] == $id) {
        return false;
    }
    
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role != 'superadmin'");
    $stmt->bind_param("i", $id);
    return $stmt->execute();
}
?>
