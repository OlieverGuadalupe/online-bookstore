<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
/**
 * Complete Database Installation Script
 * Creates all required tables for Online Bookstore System
 * 
 * Tables Created:
 * 1. users - User accounts
 * 2. categories - Hierarchical book categories
 * 3. books - Book catalog
 * 4. book_categories - Many-to-many book-category mapping
 * 5. cart - Shopping cart items
 * 6. orders - Order headers
 * 7. order_items - Order line items
 * 8. transaction_logs - Payment audit trail
 * 9. admin_logs - Admin action tracking
 */

//ob_start();
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$errors = [];
$success = [];

try {
    // ========================================
    // 1. USERS TABLE
    // ========================================
    $conn->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        first_name VARCHAR(100) NOT NULL, -- Added to fix User.php error
        last_name VARCHAR(100) NOT NULL,  -- Added to fix User.php error
        full_name VARCHAR(200) NULL,      -- Kept for compatibility
        phone VARCHAR(20) NULL,
        address TEXT NULL,
        city VARCHAR(100) NULL,           -- Added for registration fix
        state VARCHAR(100) NULL,          -- Added for registration fix
        zip_code VARCHAR(20) NULL,        -- Added for registration fix
        country VARCHAR(100) NULL,        -- Added for registration fix
        role ENUM('customer', 'admin', 'staff') DEFAULT 'customer',
        status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
        last_login TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_role (role),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $success[] = "✓ Users table created";

    // ========================================
    // 2. CATEGORIES TABLE
    // ========================================
    $conn->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        slug VARCHAR(100) NOT NULL UNIQUE,
        description TEXT NULL,
        image VARCHAR(255) NULL,
        parent_id INT NULL,
        status ENUM('active', 'inactive') DEFAULT 'active',
        display_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
        INDEX idx_slug (slug),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $success[] = "✓ Categories table created";

    // ========================================
    // 3. BOOKS TABLE
    // ========================================
    $conn->exec("CREATE TABLE IF NOT EXISTS books (
        id INT AUTO_INCREMENT PRIMARY KEY,
        isbn VARCHAR(20) UNIQUE NULL,
        title VARCHAR(255) NOT NULL,
        slug VARCHAR(255) NOT NULL UNIQUE,
        author VARCHAR(100) NOT NULL,
        description TEXT NULL,
        price DECIMAL(10,2) NOT NULL,
        discount_price DECIMAL(10,2) NULL,
        stock_quantity INT DEFAULT 0,
        cover_image VARCHAR(255) NULL,
        status ENUM('active', 'inactive', 'draft') DEFAULT 'active',
        featured TINYINT(1) DEFAULT 0,
        is_new TINYINT(1) DEFAULT 0,
        views INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_slug (slug),
        INDEX idx_status (status),
        INDEX idx_featured (featured)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $success[] = "✓ Books table created";

    // ========================================
    // 4. BOOK_CATEGORIES (Pivot Table)
    // ========================================
    $conn->exec("CREATE TABLE IF NOT EXISTS book_categories (
        book_id INT NOT NULL,
        category_id INT NOT NULL,
        PRIMARY KEY (book_id, category_id),
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $success[] = "✓ Book-Category relationships table created";

    // ========================================
    // 5. CART TABLE
    // ========================================
    $conn->exec("CREATE TABLE IF NOT EXISTS cart (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        book_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_book (user_id, book_id),
        INDEX idx_user (user_id),
        INDEX idx_book (book_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $success[] = "✓ Cart table created";

    // ========================================
    // 6. ORDERS TABLE
    // ========================================
    $conn->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_number VARCHAR(50) UNIQUE NOT NULL,
        user_id INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        tax_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        shipping_address TEXT NOT NULL,
        shipping_city VARCHAR(100) NOT NULL,
        shipping_state VARCHAR(100) NOT NULL,
        shipping_zip VARCHAR(20) NOT NULL,
        shipping_country VARCHAR(100) DEFAULT 'USA',
        payment_method VARCHAR(50) DEFAULT 'stripe',
        payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
        order_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
        tracking_number VARCHAR(100) NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user (user_id),
        INDEX idx_order_number (order_number),
        INDEX idx_order_status (order_status),
        INDEX idx_payment_status (payment_status),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $success[] = "✓ Orders table created";

    // ========================================
    // 7. ORDER_ITEMS TABLE
    // ========================================
    $conn->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        book_id INT NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE RESTRICT,
        INDEX idx_order (order_id),
        INDEX idx_book (book_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $success[] = "✓ Order_items table created";

    // ========================================
    // 8. TRANSACTION_LOGS TABLE
    // ========================================
    $conn->exec("CREATE TABLE IF NOT EXISTS transaction_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NULL,
        user_id INT NOT NULL,
        transaction_type ENUM('purchase', 'refund', 'failed') NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_method VARCHAR(50) NOT NULL,
        payment_intent_id VARCHAR(255) NULL,
        status ENUM('pending', 'success', 'failed') NOT NULL,
        response_data TEXT NULL,
        error_message TEXT NULL,
        ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_order (order_id),
        INDEX idx_user (user_id),
        INDEX idx_status (status),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $success[] = "✓ Transaction_logs table created";

    // ========================================
    // 9. ADMIN_LOGS TABLE
    // ========================================
    $conn->exec("CREATE TABLE IF NOT EXISTS admin_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        entity_type VARCHAR(50) NOT NULL,
        entity_id INT NULL,
        old_value TEXT NULL,
        new_value TEXT NULL,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_admin (admin_id),
        INDEX idx_action (action),
        INDEX idx_entity (entity_type, entity_id),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $success[] = "✓ Admin_logs table created";

    // ========================================
    // INSERT DEFAULT DATA
    // ========================================

    // Default Admin User
    $adminPassword = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $conn->prepare("INSERT INTO users (email, password, full_name, role, status) 
                            VALUES (?, ?, ?, 'admin', 'active')
                            ON DUPLICATE KEY UPDATE id=id");
    $stmt->execute(['admin@bookstore.com', $adminPassword, 'Admin User']);
    $success[] = "✓ Admin user created (admin@bookstore.com / admin123)";

    // Default Categories
    $categories = [
        ['Fiction', 'fiction', 'Fictional literature and novels', NULL],
        ['Non-Fiction', 'non-fiction', 'Educational and factual books', NULL],
        ['Science', 'science', 'Scientific literature and research', NULL],
        ['Technology', 'technology', 'Technology and computing books', NULL],
        ['Business', 'business', 'Business and economics', NULL],
        ['Self-Help', 'self-help', 'Personal development', NULL],
        ['History', 'history', 'Historical books and biographies', NULL],
        ['Children', 'children', 'Books for children', NULL],
    ];
    
    $stmt = $conn->prepare("INSERT INTO categories (name, slug, description, parent_id) 
                            VALUES (?, ?, ?, ?) 
                            ON DUPLICATE KEY UPDATE id=categories.id");
    foreach ($categories as $cat) {
        $stmt->execute($cat);
    }
    $success[] = "✓ " . count($categories) . " default categories created";

    // Sample Books
    $books = [
        ['978-0-061-96436-7', 'To Kill a Mockingbird', 'Harper Lee', 'A classic of modern American literature that has won the Pulitzer Prize.', 12.99, 50, 'default-book.jpg', 'HarperCollins', 1960],
        ['978-0-743-27356-5', '1984', 'George Orwell', 'A dystopian social science fiction novel and cautionary tale.', 14.99, 75, 'default-book.jpg', 'Signet Classic', 1949],
        ['978-0-316-76948-0', 'The Catcher in the Rye', 'J.D. Salinger', 'A story about teenage rebellion and alienation.', 11.99, 60, 'default-book.jpg', 'Little, Brown and Company', 1951],
        ['978-0-141-43951-8', 'Pride and Prejudice', 'Jane Austen', 'A romantic novel of manners.', 9.99, 40, 'default-book.jpg', 'Penguin Classics', 1813],
        ['978-0-452-28423-4', 'The Great Gatsby', 'F. Scott Fitzgerald', 'A portrait of the Jazz Age in all of its decadence.', 13.99, 55, 'default-book.jpg', 'Scribner', 1925],
    ];

    $stmt = $conn->prepare("INSERT INTO books (isbn, title, author, description, price, stock_quantity, cover_image, publisher, publication_year) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE id=id");
    foreach ($books as $book) {
        $stmt->execute($book);
    }
    $success[] = "✓ " . count($books) . " sample books created";

    // Assign books to Fiction category
    $stmt = $conn->prepare("INSERT INTO book_categories (book_id, category_id) 
                            SELECT b.id, c.id FROM books b, categories c 
                            WHERE c.slug = 'fiction' AND b.id <= 5
                            ON DUPLICATE KEY UPDATE book_categories.id=book_categories.id");
    $stmt->execute();
    $success[] = "✓ Books assigned to categories";

    // ========================================
    // SUCCESS - REDIRECT
    // ========================================
    //ob_end_clean();
    
    // Display success page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Installation Successful</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
            .success-card { margin-top: 50px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card success-card">
                        <div class="card-body p-5 text-center">
                            <div class="mb-4">
                                <svg width="80" height="80" fill="currentColor" class="text-success">
                                    <circle cx="40" cy="40" r="35" fill="none" stroke="currentColor" stroke-width="4"/>
                                    <polyline points="20,40 35,55 60,25" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <h1 class="text-success mb-4">Installation Successful!</h1>
                            <p class="lead mb-4">Your Online Bookstore database has been set up successfully.</p>
                            
                            <div class="alert alert-info text-start mb-4">
                                <h5>✓ Installation Complete:</h5>
                                <ul class="mb-0">
                                    <?php foreach ($success as $msg): ?>
                                        <li><?php echo $msg; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            
                            <div class="alert alert-warning text-start mb-4">
                                <h5><i class="fas fa-key"></i> Default Admin Credentials:</h5>
                                <p class="mb-2"><strong>Email:</strong> admin@bookstore.com</p>
                                <p class="mb-0"><strong>Password:</strong> admin123</p>
                                <small class="text-danger">⚠️ Please change this password immediately after logging in!</small>
                            </div>
                            
                            <div class="alert alert-danger text-start mb-4">
                                <h5><i class="fas fa-exclamation-triangle"></i> Security Notice:</h5>
                                <p class="mb-0">For security, please delete or rename <code>install.php</code> after installation.</p>
                            </div>
                            
                            <div class="d-grid gap-3">
                                <a href="index.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-home"></i> Go to Homepage
                                </a>
                                <a href="views/auth/login.php" class="btn btn-success btn-lg">
                                    <i class="fas fa-sign-in-alt"></i> Login as Admin
                                </a>
                                <a href="views/admin/dashboard.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-tachometer-alt"></i> Admin Dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <p class="text-white">
                            <small>Online Bookstore System v1.0 | Built with PHP, MySQL, Bootstrap 5</small>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php

} catch(PDOException $e) {
    //ob_end_flush();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Installation Failed</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); min-height: 100vh; }
            .error-card { margin-top: 50px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card error-card">
                        <div class="card-body p-5">
                            <div class="text-center mb-4">
                                <svg width="80" height="80" fill="currentColor" class="text-danger">
                                    <circle cx="40" cy="40" r="35" fill="none" stroke="currentColor" stroke-width="4"/>
                                    <line x1="25" y1="25" x2="55" y2="55" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                                    <line x1="55" y1="25" x2="25" y2="55" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                                </svg>
                            </div>
                            
                            <h1 class="text-danger text-center mb-4">Installation Failed</h1>
                            
                            <div class="alert alert-danger">
                                <h5>Error Details:</h5>
                                <p class="mb-0"><code><?php echo htmlspecialchars($e->getMessage()); ?></code></p>
                            </div>
                            
                            <?php if (!empty($success)): ?>
                            <div class="alert alert-success">
                                <h5>Completed Before Error:</h5>
                                <ul class="mb-0">
                                    <?php foreach ($success as $msg): ?>
                                        <li><?php echo $msg; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                            
                            <div class="alert alert-info">
                                <h5>Troubleshooting Steps:</h5>
                                <ol class="mb-0">
                                    <li>Verify database credentials in <code>config/database.php</code></li>
                                    <li>Ensure MySQL server is running</li>
                                    <li>Check that database exists and user has permissions</li>
                                    <li>Review error message above for specific issues</li>
                                    <li>Check MySQL error logs for more details</li>
                                </ol>
                            </div>
                            
                            <div class="text-center mt-4">
                                <a href="install.php" class="btn btn-primary">
                                    <i class="fas fa-redo"></i> Try Again
                                </a>
                                <a href="test_db.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-database"></i> Test Database Connection
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
    exit;
}
?>
