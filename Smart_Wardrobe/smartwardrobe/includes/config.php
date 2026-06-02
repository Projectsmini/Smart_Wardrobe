<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ob_start();
/**
 * SmartWardrobe AI - Configuration File
 * Main application configuration settings
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

// Prevent direct access
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

// =====================================================
// Load Environment Variables from .env file
// =====================================================
function loadEnv($filePath) {
    if (!file_exists($filePath)) {
        throw new Exception(".env file not found at: {$filePath}");
    }
    
    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue; // Skip comments
        }
        
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remove quotes if present
            if ((strpos($value, '"') === 0 && strrpos($value, '"') === strlen($value) - 1) ||
                (strpos($value, "'") === 0 && strrpos($value, "'") === strlen($value) - 1)) {
                $value = substr($value, 1, -1);
            }
            
            $_ENV[$key] = $value;
        }
    }
}

// Load .env file
loadEnv(APP_ROOT . '/.env');

// =====================================================
// Application Settings
// =====================================================
define('APP_NAME', $_ENV['APP_NAME'] ?? 'SmartWardrobe AI');
define('APP_VERSION', $_ENV['APP_VERSION'] ?? '1.0.0');
define('APP_URL', $_ENV['APP_URL'] ?? 'http://localhost/smartwardrobe');
define('APP_DEBUG', $_ENV['APP_DEBUG'] === 'true' ? true : false);

// =====================================================
// Database Configuration
// =====================================================
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'smartwardrobe');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_CHARSET', $_ENV['DB_CHARSET'] ?? 'utf8mb4');
define('DB_PORT', $_ENV['DB_PORT'] ?? 3306);

// =====================================================
// Security Settings
// =====================================================
define('HASH_ALGO', PASSWORD_BCRYPT);
define('HASH_COST', 12);
define('SESSION_NAME', 'smartwardrobe_session');
define('SESSION_LIFETIME', 86400); // 24 hours
define('CSRF_TOKEN_NAME', 'csrf_token');

// =====================================================
// File Upload Settings
// =====================================================
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('UPLOAD_PATH', APP_ROOT . '/assets/uploads/');
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('MAX_IMAGE_WIDTH', 1200);
define('MAX_IMAGE_HEIGHT', 1200);

// =====================================================
// AI Recommendation Settings
// =====================================================
define('AI_CONFIDENCE_THRESHOLD', 70);
define('RECENT_WORN_DAYS', 7);
define('UNDERUSED_THRESHOLD_DAYS', 30);
define('MAX_REPETITION_WARNING_DAYS', 3);

// =====================================================
// Color Matching Rules
// =====================================================
define('NEUTRAL_COLORS', ['black', 'white', 'gray', 'grey', 'navy', 'beige', 'brown', 'charcoal']);
define('COMPATIBLE_COLORS', [
    'black' => ['white', 'gray', 'red', 'blue', 'green', 'yellow', 'pink', 'beige'],
    'white' => ['black', 'navy', 'blue', 'red', 'green', 'pink', 'yellow', 'beige'],
    'navy' => ['white', 'beige', 'gray', 'red', 'yellow', 'pink'],
    'gray' => ['black', 'white', 'navy', 'blue', 'pink', 'yellow'],
    'blue' => ['white', 'navy', 'gray', 'beige', 'yellow'],
    'beige' => ['black', 'navy', 'white', 'brown', 'blue'],
]);

// =====================================================
// Error Reporting (Development)
// =====================================================
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    ini_set('error_log', APP_ROOT . '/logs/error.log');
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// =====================================================
// Timezone Setting
// =====================================================
date_default_timezone_set('Asia/Kolkata');

// =====================================================
// Autoloader
// =====================================================
spl_autoload_register(function ($class) {
    $file = APP_ROOT . '/includes/classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// =====================================================
// Helper Functions
// =====================================================

/**
 * Sanitize input data
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate random token
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * JSON response helper
 */
function jsonResponse($success, $message, $data = null, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    ob_clean(); // Clear any PHP warnings/HTML from the output buffer so they don't break the JSON
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'M d, Y') {
    if (empty($date) || $date == '0000-00-00') return 'Never';
    return date($format, strtotime($date));
}

/**
 * Get days since date
 */
function daysSince($date) {
    if (empty($date) || $date == '0000-00-00') return null;
    $diff = time() - strtotime($date);
    return floor($diff / (60 * 60 * 24));
}

/**
 * Get repetition status text
 */
function getRepetitionStatus($daysSince) {
    if ($daysSince === null) return ['status' => 'new', 'text' => 'Never worn', 'class' => 'text-green-400'];
    if ($daysSince == 0) return ['status' => 'today', 'text' => 'Worn today', 'class' => 'text-red-400'];
    if ($daysSince <= 3) return ['status' => 'recent', 'text' => 'Recently worn', 'class' => 'text-orange-400'];
    if ($daysSince <= 7) return ['status' => 'this_week', 'text' => 'Worn this week', 'class' => 'text-yellow-400'];
    return ['status' => 'safe', 'text' => 'Ready to wear', 'class' => 'text-green-400'];
}

/**
 * Upload image with validation
 */
function uploadImage($file, $folder = 'clothes') {
    $uploadDir = UPLOAD_PATH . $folder . '/';
    
    // Create directory if not exists
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Validate file
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'error' => 'No file uploaded'];
    }
    
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return ['success' => false, 'error' => 'File too large (max 5MB)'];
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'error' => 'Invalid file type'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_') . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return [
            'success' => true,
            'filename' => $filename,
            'path' => 'assets/uploads/' . $folder . '/' . $filename,
            'url' => APP_URL . '/assets/uploads/' . $folder . '/' . $filename
        ];
    }
    
    return ['success' => false, 'error' => 'Failed to upload file'];
}

/**
 * Log activity
 */
function logActivity($userId, $activityType, $details = []) {
    // This will be implemented with the Database class
    // Used for tracking user actions
}

// =====================================================
// Start Session
// =====================================================
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// =====================================================
// CSRF Protection
// =====================================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = generateToken();
}

/**
 * Verify CSRF token
 */
function verifyCsrf() {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        jsonResponse(false, 'Invalid security token', null, 403);
    }
}