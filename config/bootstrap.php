<?php
/**
 * Bootstrap File
 * Initializes the application, loads configuration, and starts session
 */

// Load configuration
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/database.php';

// Start session with secure settings (NFR-03, NFR-05)
session_start([
    'cookie_lifetime' => SESSION_LIFETIME,
    'cookie_httponly' => true,
    'cookie_secure' => HTTPS_REQUIRED,
    'use_strict_mode' => true
]);

// Autoload models
spl_autoload_register(function ($class) {
    $file = ROOT_PATH . '/models/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Create database connection
$database = new Database();
$db = $database->getConnection();

// Set default timezone
date_default_timezone_set('Asia/Manila');

// Error handling for production
if (!ini_get('display_errors')) {
    set_error_handler(function($errno, $errstr, $errfile, $errline) {
        error_log("Error [$errno]: $errstr in $errfile on line $errline");
        if (ini_get('display_errors')) {
            echo "An error occurred. Please try again later.";
        }
        return true;
    });
}
