<?php
/**
 * Global Configuration File
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Base URL
define('BASE_URL', 'http://localhost/ModernPortFolio/');
define('ADMIN_URL', BASE_URL . 'admin/');
define('API_URL', BASE_URL . 'api/');

// Paths
define('ROOT_PATH', dirname(__DIR__) . '/');
define('UPLOAD_PATH', ROOT_PATH . 'uploads/');
define('ASSETS_PATH', ROOT_PATH . 'assets/');

// Upload directories
define('PROFILE_UPLOAD', UPLOAD_PATH . 'profile/');
define('RESUME_UPLOAD', UPLOAD_PATH . 'resume/');
define('CERTIFICATE_UPLOAD', UPLOAD_PATH . 'certificates/');
define('PROJECT_UPLOAD', UPLOAD_PATH . 'projects/');
define('SERVICE_UPLOAD', UPLOAD_PATH . 'services/');

// Security
define('CSRF_TOKEN_NAME', 'csrf_token');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 minutes

// Email Configuration (SMTP)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', ''); // Set in admin settings
define('SMTP_PASSWORD', ''); // Set in admin settings
define('SMTP_FROM_EMAIL', '');
define('SMTP_FROM_NAME', 'Portfolio System');

// AI Configuration
define('AI_API_KEY', ''); // Set in admin settings
define('AI_API_URL', ''); // Set in admin settings

// GitHub Configuration
define('GITHUB_TOKEN', ''); // Set in admin settings
define('GITHUB_USERNAME', ''); // Set in admin settings

// Pagination
define('ITEMS_PER_PAGE', 10);

// File upload limits
define('MAX_FILE_SIZE', 10485760); // 10MB
define('MAX_IMAGE_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_DOC_TYPES', ['application/pdf']);
define('ALLOWED_ZIP_TYPES', ['application/zip', 'application/x-zip-compressed']);

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database
require_once ROOT_PATH . 'config/database.php';

// Helper functions
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function generateCSRFToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

function isLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_email']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . ADMIN_URL . 'login.php');
        exit();
    }
}

function redirect($url) {
    header('Location: ' . $url);
    exit();
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}
