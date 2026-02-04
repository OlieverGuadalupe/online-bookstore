<?php
/**
 * Application Configuration
 */

// Application settings
define('APP_NAME', 'Online Bookstore');
define('APP_URL', 'http://localhost/online-bookstore');
define('SITE_KEY', 'your-site-key-here'); // For CSRF protection

// Path settings
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');
define('LOG_PATH', ROOT_PATH . '/logs');

// Security settings (NFR-03, NFR-05)
define('PASSWORD_COST', 12); // bcrypt cost factor
define('SESSION_LIFETIME', 3600); // 1 hour
define('HTTPS_REQUIRED', false); // Set to true in production

// Stripe settings (NFR-04)
define('STRIPE_PUBLIC_KEY', 'pk_test_YOUR_KEY');
define('STRIPE_SECRET_KEY', 'sk_test_YOUR_KEY');

// Email settings (FR-09)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-password');
define('FROM_EMAIL', 'noreply@bookstore.com');
define('FROM_NAME', 'Online Bookstore');

// Pagination
define('ITEMS_PER_PAGE', 12);

// Tax rate (FR-07)
define('TAX_RATE', 0.08); // 8%

// Performance settings (NFR-01, NFR-02)
define('CACHE_ENABLED', true);
define('CACHE_LIFETIME', 300); // 5 minutes

// Image upload settings
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg', 'image/webp']);

// Error reporting - disable in production
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', LOG_PATH . '/error.log');

// Timezone
date_default_timezone_set('Asia/Manila');
