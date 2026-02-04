<?php
/**
 * Database Schema Installation Script
 */
ob_start(); // Start output buffering to allow header redirects later

require_once 'database.php';

$database = new Database();
$conn = $database->getConnection();
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    // 1. Create Tables (Ordered by Foreign Key dependencies)
    // ------------------------------------------------------
    
    // Users (Primary table)
    $conn->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        role ENUM('customer', 'admin') DEFAULT 'customer',
        status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Categories (Self-referencing)
    $conn->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        slug VARCHAR(100) UNIQUE NOT NULL,
        parent_id INT NULL,
        FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Books
    $conn->exec("CREATE TABLE IF NOT EXISTS books (
        id INT AUTO_INCREMENT PRIMARY KEY,
        isbn VARCHAR(13) UNIQUE NOT NULL,
        title VARCHAR(255) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        stock_quantity INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. Insert Default Admin
    // ------------------------------------------------------
    $adminPassword = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $conn->prepare("INSERT INTO users (email, password, first_name, last_name, role, status) 
                            VALUES ('admin@bookstore.com', ?, 'Admin', 'User', 'admin', 'active')
                            ON DUPLICATE KEY UPDATE id=id");
    $stmt->execute([$adminPassword]);

    // 3. Insert Default Categories
    // ------------------------------------------------------
    $categories = [
        ['Fiction', 'fiction', NULL],
        ['Non-Fiction', 'non-fiction', NULL],
        ['Science', 'science', NULL]
    ];
    $stmt = $conn->prepare("INSERT INTO categories (name, slug, parent_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id=id");
    foreach ($categories as $cat) {
        $stmt->execute($cat);
    }

    // 4. Finalize and Redirect
    // ------------------------------------------------------
    ob_end_clean(); // Clear all "echo" progress messages
    header("Location: login.php?install=success"); // Change 'login.php' to your actual login filename
    exit();

} catch(PDOException $e) {
    ob_end_flush(); // If an error happens, show all the progress messages plus the error
    echo "<div style='color: red; padding: 20px; border: 1px solid red;'>";
    echo "<h2>❌ Installation Failed</h2>";
    echo "<strong>Error Details:</strong> " . $e->getMessage();
    echo "</div>";
    exit;
}