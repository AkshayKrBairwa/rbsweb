<?php
/**
 * Application Configuration
 * Supports both local development and production environments
 * 
 * Usage:
 * - Local: Access via http://localhost/resmgmt/
 * - Production: Access via https://rajoriya.in or https://www.rajoriya.in
 */

// Enable error reporting based on environment
if (isLocalhost()) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

session_start();
date_default_timezone_set('Asia/Kolkata');

/**
 * Check if running on localhost
 */
function isLocalhost() {
    $allowedHosts = ['localhost', '127.0.0.1', '::1'];
    return in_array($_SERVER['HTTP_HOST'] ?? '', $allowedHosts);
}

/**
 * Get the base path of the application
 */
function getBasePath() {
    $scriptName = $_SERVER['SCRIPT_NAME'];
    $scriptDir = dirname($scriptName);
    
    // If running in subdirectory, return the subdirectory path
    if (strpos($scriptDir, '/resmgmt') !== false) {
        return '/resmgmt';
    }
    
    return $scriptDir === '/' ? '' : $scriptDir;
}

/**
 * Load environment variables from .env file
 */
function loadEnvFile() {
    $envFile = dirname(__DIR__) . '/.env';
    $envFileExample = dirname(__DIR__) . '/.env.example';
    
    // If .env doesn't exist, create it from .env.example
    if (!file_exists($envFile) && file_exists($envFileExample)) {
        copy($envFileExample, $envFile);
    }
    
    if (!file_exists($envFile)) {
        return [];
    }
    
    $envVars = [];
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            
            // Remove quotes if present
            if (preg_match('/^"(.*)"$/', $value, $matches) || preg_match("/^'(.*)'$/", $value, $matches)) {
                $value = $matches[1];
            }
            
            $envVars[$name] = $value;
        }
    }
    
    return $envVars;
}

// Load environment variables
$env = loadEnvFile();

/**
 * Get environment variable with default value
 */
function env($key, $default = '') {
    global $env;
    return $env[$key] ?? $default;
}

/**
 * Detect environment
 */
$isLocalhost = isLocalhost();
$appEnv = env('APP_ENV', $isLocalhost ? 'development' : 'production');
$appDebug = env('APP_DEBUG', $isLocalhost ? 'true' : 'false');

/**
 * Application URLs
 */
if ($isLocalhost) {
    // Local development
    define('APP_ENV', 'development');
    define('APP_DEBUG', true);
    // Detect protocol dynamically to avoid CORS/mixed content issues
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    define('BASE_URL', env('BASE_URL', $protocol . 'localhost/resmgmt'));
} else {
    // Production
    define('APP_ENV', 'production');
    define('APP_DEBUG', false);
    
    // Force HTTPS and handle www redirect
    if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
        $protocol = 'https://';
        $host = $_SERVER['HTTP_HOST'];
        
        // Redirect www to non-www
        if (strpos($host, 'www.') === 0) {
            $host = substr($host, 4);
        }
        
        header('Location: ' . $protocol . $host . $_SERVER['REQUEST_URI'], true, 301);
        exit();
    }
    
    // Redirect www to non-www for canonical URL
    if (strpos($_SERVER['HTTP_HOST'], 'www.') === 0) {
        header('Location: https://' . substr($_SERVER['HTTP_HOST'], 4) . $_SERVER['REQUEST_URI'], true, 301);
        exit();
    }
    
    define('BASE_URL', env('BASE_URL', 'https://rajoriya.in'));
}

define('ADMIN_URL', BASE_URL . '/admin');
define('BASE_PATH', getBasePath());

/**
 * Database Configuration
 */
if ($isLocalhost) {
    // Local development settings
    define('DB_HOST', env('DB_HOST', 'localhost'));
    define('DB_USER', env('DB_USERNAME', 'root'));
    define('DB_PASS', env('DB_PASSWORD', ''));
    // define('DB_NAME', env('DB_DATABASE', 'akresdb'));
     define('DB_NAME', env('DB_DATABASE', 'rbs_db'));
} else {
    // Production settings
    define('DB_HOST', env('DB_HOST', 'localhost'));
    define('DB_USER', env('DB_USERNAME', 'rajoriya_admin'));
    define('DB_PASS', env('DB_PASSWORD', 'YourSecurePassword123!'));
    define('DB_NAME', env('DB_DATABASE', 'rajoriya_resmgmt'));
}

/**
 * File upload paths
 */
define('UPLOAD_PATH', dirname(__DIR__) . '/assets/uploads/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/');

/**
 * Cache settings in memory for performance
 */
$settings_cache = [];

/**
 * Create database connection
 */
function getDB() {
    static $conn = null;
    
    $needs_new_connection = false;
    
    if ($conn === null) {
        $needs_new_connection = true;
    } else {
        // Check if connection is still alive using ping
        if (!$conn->ping()) {
            $needs_new_connection = true;
        } else {
            // Additional check - try a simple query
            try {
                $result = $conn->query("SELECT 1");
                if (!$result) {
                    $needs_new_connection = true;
                }
            } catch (Exception $e) {
                $needs_new_connection = true;
            }
        }
    }
    
    if ($needs_new_connection) {
        // Close existing connection if any
        if ($conn !== null) {
            $conn->close();
        }
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            if (APP_DEBUG) {
                die("Connection failed: " . $conn->connect_error);
            } else {
                die("Database connection error");
            }
        }
        
        $conn->set_charset("utf8mb4");
        $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
    }
    
    return $conn;
}

/**
 * Clean input data
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Redirect function
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Check if user is logged in (for admin)
 */
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_username']);
}

/**
 * Get setting value - with caching to prevent multiple queries
 */
if (!function_exists('getSetting')) {
    function getSetting($key) {
        global $settings_cache;
        
        // Return from cache if available
        if (isset($settings_cache[$key])) {
            return $settings_cache[$key];
        }
        
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
            if (!$stmt) {
                $settings_cache[$key] = '';
                return '';
            }
            $stmt->bind_param("s", $key);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $settings_cache[$key] = $row['setting_value'];
                return $row['setting_value'];
            }
            
            $settings_cache[$key] = '';
            return '';
        } catch (Exception $e) {
            // Return empty if database error
            $settings_cache[$key] = '';
            return '';
        }
    }
}

/**
 * Batch load all settings at once for better performance
 */
function loadAllSettings() {
    global $settings_cache;
    
    if (!empty($settings_cache)) {
        return $settings_cache;
    }
    
    $db = getDB();
    $result = $db->query("SELECT setting_key, setting_value FROM settings");
    
    while ($row = $result->fetch_assoc()) {
        $settings_cache[$row['setting_key']] = $row['setting_value'];
    }
    
    return $settings_cache;
}

/**
 * Update setting value
 */
function updateSetting($key, $value, $group = 'general') {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?) 
                         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)");
    $stmt->bind_param("sss", $key, $value, $group);
    return $stmt->execute();
}

/**
 * Save SEO setting (with seo group)
 */
function updateSeoSetting($key, $value) {
    return updateSetting($key, $value, 'seo');
}

// Pre-load settings for better performance (only if DB connection works)
if (!headers_sent()) {
    try {
        loadAllSettings();
    } catch (Exception $e) {
        // Settings will be loaded on demand
    }
}
