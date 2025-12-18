<?php
/**
 * Main Configuration File
 * Marketplace - Kijiji-style Classifieds Platform
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Site Configuration
define('SITE_NAME', 'Marketplace');
define('SITE_URL', 'http://localhost/Marketplace');
define('SITE_EMAIL', 'noreply@marketplace.local');

// Base path for URLs (set to '/Marketplace' if in subdirectory, or '' if at root)
define('BASE_PATH', '/Marketplace');

// Environment
define('ENVIRONMENT', 'development'); // 'development' or 'production'

// Error Reporting
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Directory Paths
define('ROOT_PATH', dirname(__DIR__, 2));
define('BACKEND_PATH', dirname(__DIR__));
define('FRONTEND_PATH', ROOT_PATH . '/Frontend');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');

// Upload Settings
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('MAX_IMAGES_PER_LISTING', 10);

// Pagination
define('LISTINGS_PER_PAGE', 20);

// Security
define('HASH_COST', 12); // bcrypt cost factor
define('TOKEN_EXPIRY', 24 * 60 * 60); // 24 hours in seconds

// Email Configuration
define('SMTP_HOST', 'smtp.example.com');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_FROM', SITE_EMAIL);
define('SMTP_FROM_NAME', SITE_NAME);

// Include database configuration
require_once __DIR__ . '/database.php';

// Autoload classes
spl_autoload_register(function ($class) {
    $paths = [
        BACKEND_PATH . '/classes/',
        BACKEND_PATH . '/models/',
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

