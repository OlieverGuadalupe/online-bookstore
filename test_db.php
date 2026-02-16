<?php
require_once 'config/database.php';
try {
    $db = new Database();
    $conn = $db->getConnection();
    if($conn) {
        echo "✅ Connection Successful!<br>";
        $stmt = $conn->query("SELECT COUNT(*) as count FROM books");
        $row = $stmt->fetch();
        echo "📚 Books in database: " . $row['count'];
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}