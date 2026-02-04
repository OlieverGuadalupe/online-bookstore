<?php
require_once 'database.php';

$query = $pdo->query("SELECT COUNT(*) as count FROM books");
$row = $query->fetch();

echo "<h1>Database Test</h1>";
echo "Total books in database: " . $row['count'] . "<br>";

if ($row['count'] == 0) {
    echo "<b style='color:red;'>Warning: No books found. Please run the SQL inserts above.</b>";
} else {
    echo "<b style='color:green;'>Success: Database has data.</b>";
}
?>