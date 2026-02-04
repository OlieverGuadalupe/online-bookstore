<?php
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../models/Book.php';
require_once '../../config/helpers.php';

$database = new Database();
$db = $database->getConnection();
$bookModel = new Book($db);

// Get Book ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch book details using your Model's method (FR-05)
$book = $bookModel->getBookById($id);

// If book doesn't exist, redirect to browse
if (!$book) {
    header("Location: browse.php");
    exit;
}

$page_title = $book['title'];
include '../layouts/header.php';
?>

<div class="container my-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo APP_URL; ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="browse.php">Books</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($book['title']); ?></li>
        </ol>
    </nav>

    <div class="row g-5">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <img src="<?php echo APP_URL; ?>/public/uploads/<?php echo $book['cover_image']; ?>" 
                     class="img-fluid rounded" alt="Book Cover"
                     onerror="this.src='<?php echo APP_URL; ?>/public/images/no-cover.png'">
            </div>
        </div>

        <div class="col-md-7">
            <h1 class="display-5 fw-bold"><?php echo htmlspecialchars($book['title']); ?></h1>
            <p class="fs-4 text-muted">by <?php echo htmlspecialchars($book['author']); ?></p>
            
            <div class="mb-4">
                <span class="badge bg-info text-dark"><?php echo htmlspecialchars($book['categories']); ?></span>
                <span class="text-muted ms-2">| ISBN: <?php echo htmlspecialchars($book['isbn']); ?></span>
            </div>

            <h3 class="text-primary mb-4">$<?php echo number_format($book['price'], 2); ?></h3>

            <div class="card bg-light mb-4">
                <div class="card-body">
                    <h5 class="card-title">Description</h5>
                    <p class="card-text"><?php echo nl2br(htmlspecialchars($book['description'])); ?></p>
                </div>
            </div>

            <div class="row text-muted mb-4">
                <div class="col-6"><strong>Language:</strong> <?php echo htmlspecialchars($book['language']); ?></div>
                <div class="col-6"><strong>Pages:</strong> <?php echo $book['pages']; ?></div>
                <div class="col-6"><strong>Publisher:</strong> <?php echo htmlspecialchars($book['publisher']); ?></div>
                <div class="col-6"><strong>Year:</strong> <?php echo $book['publication_year']; ?></div>
            </div>

            <form action="../cart/add.php" method="POST" class="d-flex align-items-center gap-3">
                <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                
                <?php if ($book['stock_quantity'] > 0): ?>
                    <div class="input-group" style="width: 130px;">
                        <span class="input-group-text">Qty</span>
                        <input type="number" name="quantity" class="form-control" value="1" min="1" max="<?php echo $book['stock_quantity']; ?>">
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg flex-grow-1">
                        <i class="fas fa-cart-plus me-2"></i> Add to Cart
                    </button>
                <?php else: ?>
                    <button class="btn btn-secondary btn-lg w-100" disabled>Out of Stock</button>
                <?php endif; ?>
            </form>
            
            <p class="small text-muted mt-2">
                <i class="fas fa-layer-group"></i> <?php echo $book['stock_quantity']; ?> copies available
            </p>
        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>