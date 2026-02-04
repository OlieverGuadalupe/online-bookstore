<?php
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../models/Book.php';
require_once '../../config/helpers.php'; // For isLoggedIn()

$database = new Database();
$db = $database->getConnection();
$bookModel = new Book($db);

// Capture the keyword from the GET request
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

// Pagination settings (NFR-01)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = defined('ITEMS_PER_PAGE') ? ITEMS_PER_PAGE : 12;
$offset = ($page - 1) * $limit;

if (!empty($keyword)) {
    // FR-04: Search Books using FULLTEXT
    $books = $bookModel->searchBooks($keyword, $limit, $offset);
    $total_results = $bookModel->countSearchResults($keyword);
} else {
    header("Location: browse.php");
    exit;
}

$page_title = "Search Results for '" . htmlspecialchars($keyword) . "'";
include '../layouts/header.php';
?>

<main class="container my-5">
    <h3>Results for "<?php echo htmlspecialchars($keyword); ?>"</h3>
    <hr>

    <?php if (!empty($books)): ?>
        <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4">
            <?php foreach ($books as $book): ?>
                <div class="col">
                    <div class="card h-100 shadow-sm border-0">
                        <img src="<?php echo APP_URL; ?>/public/uploads/<?php echo $book['cover_image']; ?>" 
                             class="card-img-top" alt="Book Cover" 
                             onerror="this.src='<?php echo APP_URL; ?>/public/images/no-cover.png'">
                        <div class="card-body text-center">
                            <h6 class="fw-bold"><?php echo htmlspecialchars($book['title']); ?></h6>
                            <p class="text-muted small">By <?php echo htmlspecialchars($book['author']); ?></p>
                            <p class="text-primary fw-bold">$<?php echo number_format($book['price'], 2); ?></p>
                            <a href="details.php?id=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-primary">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No books found matching your search.</div>
    <?php endif; ?>
</main>

<?php include '../layouts/footer.php'; ?>